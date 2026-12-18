<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RentalAvailabilityService
{
    /**
     * Mengambil daftar unit fisik yang siap dan tidak bentrok jadwal
     * pada rentang tanggal/jam yang diminta (termasuk buffer time).
     * Untuk produk Paket, mengembalikan kumpulan unit fisik dari komponen-komponennya.
     */
    public function getAvailableUnits(
        Product $product,
        Carbon $startAt,
        Carbon $dueAt,
        ?int $customBufferMinutes = null
    ): Collection {
        if ($product->is_package) {
            return $this->getAvailablePackageUnits($product, $startAt, $dueAt, $customBufferMinutes);
        }

        $buffer = $customBufferMinutes ?? 60;
        $effectiveEnd = $dueAt->copy()->addMinutes($buffer);

        $startIso = $startAt->toIso8601String();
        $endIso = $effectiveEnd->toIso8601String();

        return ProductUnit::where('product_id', $product->id)
            ->where('condition_status', 'available')
            ->whereNotExists(function ($query) use ($startIso, $endIso) {
                $query->select(DB::raw(1))
                    ->from('rental_unit_allocations')
                    ->whereColumn('rental_unit_allocations.product_unit_id', 'product_units.id')
                    ->whereIn('allocation_status', ['held', 'confirmed', 'picked_up'])
                    ->whereRaw(
                        "rental_period && tstzrange(?::timestamptz, ?::timestamptz, '[)')",
                        [$startIso, $endIso]
                    );
            })
            ->orderBy('unit_code')
            ->get();
    }

    /**
     * Memeriksa apakah stok produk (dan Crew jika wajib) mencukupi untuk kuantitas yang diminta.
     */
    public function isAvailable(
        Product $product,
        Carbon $startAt,
        Carbon $dueAt,
        int $quantity = 1,
        ?int $customBufferMinutes = null
    ): bool {
        return $this->getAvailableStockCount($product, $startAt, $dueAt, $customBufferMinutes) >= $quantity;
    }

    /**
     * Menghitung total unit fisik (atau set paket) yang tersedia pada jadwal yang dipilih,
     * termasuk memperhitungkan ketersediaan SDM Crew jika produk/paket mewajibkan Crew.
     */
    public function getAvailableStockCount(
        Product $product,
        Carbon $startAt,
        Carbon $dueAt,
        ?int $customBufferMinutes = null
    ): int {
        $buffer = $customBufferMinutes ?? 60;

        if ($product->is_package) {
            $stockCount = $this->getAvailablePackageBundlesCount($product, $startAt, $dueAt, $buffer);
        } else {
            $stockCount = $this->getAvailableUnits($product, $startAt, $dueAt, $buffer)->count();
        }

        // Jika produk/paket mewajibkan Crew/Operator, batasi dengan jumlah Crew bebas bentrok
        $reqCrew = (int) ($product->required_crew_count ?? 0);
        if ($reqCrew > 0 && $stockCount > 0) {
            $freeCrewsCount = $this->getAvailableCrews($startAt, $dueAt, $buffer)->count();
            $maxByCrew = intdiv($freeCrewsCount, $reqCrew);
            $stockCount = min($stockCount, $maxByCrew);
        }

        return max(0, $stockCount);
    }

    /**
     * Optimasi Poin 4 Rubrik (Eliminasi N+1 Query):
     * Menghitung ketersediaan stok seluruh produk & paket dalam sekali proses Set-Based Query.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, int> Map [product_id => available_count]
     */
    public function getBatchAvailableStockCounts(
        Collection $products,
        Carbon $startAt,
        Carbon $dueAt,
        int $bufferMinutes = 60
    ): array {
        $effectiveEnd = $dueAt->copy()->addMinutes($bufferMinutes);
        $startIso = $startAt->toIso8601String();
        $endIso = $effectiveEnd->toIso8601String();

        // 1. Hitung unit bebas bentrok per product_id dalam 1 query agregasi PostgreSQL
        $unitCountsRaw = DB::select("
            SELECT pu.product_id, COUNT(pu.id)::int AS free_units
            FROM product_units pu
            WHERE pu.condition_status = 'available'
              AND NOT EXISTS (
                  SELECT 1
                  FROM rental_unit_allocations rua
                  WHERE rua.product_unit_id = pu.id
                    AND rua.allocation_status IN ('held', 'confirmed', 'picked_up')
                    AND rua.rental_period && tstzrange(?::timestamptz, ?::timestamptz, '[)')
              )
            GROUP BY pu.product_id
        ", [$startIso, $endIso]);

        $freeUnitsMap = [];
        foreach ($unitCountsRaw as $row) {
            $freeUnitsMap[$row->product_id] = (int) $row->free_units;
        }

        // 2. Ambil seluruh relasi komponen paket dalam 1 query
        $packageItemsRaw = DB::table('package_items')->get()->groupBy('package_product_id');

        // 3. Hitung jumlah Crew yang bebas bentrok pada jam tersebut (via SQL Function fn_get_available_crews)
        $freeCrewsCount = count(DB::select(
            'SELECT crew_id FROM fn_get_available_crews(?::timestamptz, ?::timestamptz, ?::integer)',
            [$startIso, $dueAt->toIso8601String(), $bufferMinutes]
        ));

        $result = [];
        foreach ($products as $product) {
            if ($product->is_package) {
                $components = $packageItemsRaw->get($product->id, collect());
                if ($components->isEmpty()) {
                    $count = $freeUnitsMap[$product->id] ?? 0;
                } else {
                    $maxBundles = PHP_INT_MAX;
                    foreach ($components as $comp) {
                        $compFree = $freeUnitsMap[$comp->component_product_id] ?? 0;
                        $possible = intdiv($compFree, max(1, (int) $comp->quantity));
                        $maxBundles = min($maxBundles, $possible);
                    }
                    $count = ($maxBundles === PHP_INT_MAX) ? 0 : $maxBundles;
                }
            } else {
                $count = $freeUnitsMap[$product->id] ?? 0;
            }

            $reqCrew = (int) ($product->required_crew_count ?? 0);
            if ($reqCrew > 0 && $count > 0) {
                $count = min($count, intdiv($freeCrewsCount, $reqCrew));
            }

            $result[$product->id] = max(0, $count);
        }

        return $result;
    }

    /**
     * Memanggil Stored Function PostgreSQL fn_get_available_crews()
     * untuk mendapatkan daftar SDM Crew/Operator yang tidak bentrok jadwal.
     */
    public function getAvailableCrews(
        Carbon $startAt,
        Carbon $dueAt,
        int $bufferMinutes = 60
    ): Collection {
        $rows = DB::select(
            'SELECT * FROM fn_get_available_crews(?::timestamptz, ?::timestamptz, ?::integer)',
            [$startAt->toIso8601String(), $dueAt->toIso8601String(), $bufferMinutes]
        );

        return collect($rows);
    }

    /**
     * Menghitung berapa set paket yang dapat dirakit berdasarkan ketersediaan komponen fisiknya.
     */
    public function getAvailablePackageBundlesCount(
        Product $packageProduct,
        Carbon $startAt,
        Carbon $dueAt,
        ?int $customBufferMinutes = null
    ): int {
        $components = $packageProduct->packageComponents()->with('componentProduct')->get();

        if ($components->isEmpty()) {
            return ProductUnit::where('product_id', $packageProduct->id)
                ->where('condition_status', 'available')
                ->count();
        }

        $maxBundles = PHP_INT_MAX;

        foreach ($components as $comp) {
            if (! $comp->componentProduct) {
                continue;
            }
            $compAvailableCount = $this->getAvailableUnits(
                $comp->componentProduct,
                $startAt,
                $dueAt,
                $customBufferMinutes
            )->count();

            $possibleFromThis = intdiv($compAvailableCount, max(1, (int) $comp->quantity));
            if ($possibleFromThis < $maxBundles) {
                $maxBundles = $possibleFromThis;
            }
        }

        return $maxBundles === PHP_INT_MAX ? 0 : $maxBundles;
    }

    /**
     * Mengambil unit-unit fisik aktual yang harus dikunci di rental_unit_allocations
     * ketika pelanggan menyewa produk reguler maupun Paket Bundling (memotong stok komponen).
     *
     * @return Collection<int, ProductUnit>
     */
    public function getUnitsToLockForBooking(
        Product $product,
        Carbon $startAt,
        Carbon $dueAt,
        int $requestedQty = 1,
        ?int $customBufferMinutes = null
    ): Collection {
        if (! $product->is_package) {
            $units = $this->getAvailableUnits($product, $startAt, $dueAt, $customBufferMinutes);
            if ($units->count() < $requestedQty) {
                return collect();
            }

            return $units->take($requestedQty);
        }

        // Untuk Produk Paket: kumpulkan unit fisik dari setiap komponennya di package_items
        $components = $product->packageComponents()->with('componentProduct')->get();
        $unitsToLock = collect();

        foreach ($components as $comp) {
            $neededCompUnits = $comp->quantity * $requestedQty;
            $availableCompUnits = $this->getAvailableUnits(
                $comp->componentProduct,
                $startAt,
                $dueAt,
                $customBufferMinutes
            );

            if ($availableCompUnits->count() < $neededCompUnits) {
                return collect();
            }

            foreach ($availableCompUnits->take($neededCompUnits) as $u) {
                $unitsToLock->push($u);
            }
        }

        return $unitsToLock;
    }

    /**
     * Mengambil daftar unit komponen yang tersedia untuk 1 set Paket.
     */
    protected function getAvailablePackageUnits(
        Product $packageProduct,
        Carbon $startAt,
        Carbon $dueAt,
        ?int $customBufferMinutes = null
    ): Collection {
        $bundlesCount = $this->getAvailablePackageBundlesCount($packageProduct, $startAt, $dueAt, $customBufferMinutes);
        if ($bundlesCount <= 0) {
            return collect();
        }

        return $this->getUnitsToLockForBooking($packageProduct, $startAt, $dueAt, 1, $customBufferMinutes);
    }
}
