<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\RentalAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function __construct(
        protected RentalAvailabilityService $availabilityService
    ) {}

    public function index(Request $request)
    {
        if ($request->user()?->role === 'crew') {
            return redirect()->route('crew.dashboard');
        }

        DB::statement('CALL sp_release_expired_online_holds()');
        DB::statement('CALL sp_release_no_show_bookings()');
        $parentCategories = Category::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        // Filter Jadwal Ketersediaan (default: besok jam 10:00 WIB, durasi 1 Hari)
        $startDate = $request->input('start_date', now()->addDay()->toDateString());
        $startTime = $request->input('start_time', '10:00');
        $rateCode = $request->input('duration_type', $request->input('rate_code', '1_day'));
        $daysCount = max(1, (int) $request->input('days_count', $request->input('days', 1)));

        try {
            $startAt = Carbon::parse("{$startDate} {$startTime}", 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $startAt = now()->addDay()->setTime(10, 0);
        }

        $dueAt = ($rateCode === '8_hours')
            ? $startAt->copy()->addHours(8)
            : $startAt->copy()->addHours(24 * $daysCount);

        $query = Product::with(['category.parent', 'rates', 'inclusions', 'units'])
            ->where('is_active', true);

        // Filter Kategori (Parent atau Sub-Kategori)
        $selectedCategory = null;
        if ($request->filled('category')) {
            $selectedCategory = Category::where('slug', $request->input('category'))->first();
            if ($selectedCategory) {
                if ($selectedCategory->parent_id === null) {
                    $childIds = $selectedCategory->children()->pluck('id')->push($selectedCategory->id);
                    $query->whereIn('category_id', $childIds);
                } else {
                    $query->where('category_id', $selectedCategory->id);
                }
            }
        }

        // Filter Merek (Brand)
        if ($request->filled('brand')) {
            $brands = (array) $request->input('brand');
            $query->where(function ($sub) use ($brands) {
                foreach ($brands as $b) {
                    $sub->orWhere('brand', 'ILIKE', "%{$b}%");
                }
            });
        }

        // Filter Pencarian Nama / Brand / Deskripsi
        if ($request->filled('q')) {
            $search = trim($request->input('q'));
            $normalizedSearch = preg_replace('/\bA([0-9]+)/i', 'Alpha $1', $search);
            $query->where(function ($sub) use ($search, $normalizedSearch) {
                $sub->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('name', 'ILIKE', "%{$normalizedSearch}%")
                    ->orWhere('brand', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%");
            });
        }

        $products = $query->get();

        // Sorting (Urutkan Berdasarkan Pilihan)
        $sort = $request->input('sort', 'recommended');
        if ($sort === 'price_asc') {
            $products = $products->sortBy(fn ($p) => $p->rates->min('price') ?? 0)->values();
        } elseif ($sort === 'price_desc') {
            $products = $products->sortByDesc(fn ($p) => $p->rates->min('price') ?? 0)->values();
        } else {
            $products = $products->sortBy('name')->values();
        }

        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $products = new LengthAwarePaginator(
            $products->forPage($currentPage, $perPage)->values(),
            $products->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
        $products->withQueryString()->fragment('katalog');

        // Hitung stok unit tersedia secara real-time (Optimasi Poin 4: Set-Based Batch Query tanpa N+1)
        $availabilityMap = $this->availabilityService->getBatchAvailableStockCounts(
            $products->getCollection(),
            $startAt,
            $dueAt
        );

        return view('catalog.index', [
            'parentCategories' => $parentCategories,
            'selectedCategory' => $selectedCategory,
            'products' => $products,
            'availabilityMap' => $availabilityMap,
            'filter' => [
                'q' => $request->input('q', ''),
                'category' => $request->input('category', ''),
                'brand' => (array) $request->input('brand', []),
                'sort' => $sort,
                'start_date' => $startAt->toDateString(),
                'start_time' => $startAt->format('H:i'),
                'duration_type' => $rateCode,
                'rate_code' => $rateCode,
                'days_count' => $daysCount,
                'days' => $daysCount,
                'start_at' => $startAt,
                'due_at' => $dueAt,
            ],
        ]);
    }

    public function show(Request $request, string $slug)
    {
        if ($request->user()?->role === 'crew') {
            return redirect()->route('crew.dashboard');
        }

        $product = Product::with([
            'category.parent',
            'rates',
            'inclusions.includedProduct.rates',
            'packageComponents.componentProduct',
            'units',
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $startDate = $request->input('start_date', now()->addDay()->toDateString());
        $startTime = $request->input('start_time', '10:00');
        $rateCode = $request->input('rate_code', $product->rates->first()?->rate_code ?? '1_day');
        $daysCount = max(1, (int) $request->input('days', 1));

        try {
            $startAt = Carbon::parse("{$startDate} {$startTime}", 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $startAt = now()->addDay()->setTime(10, 0);
        }

        if ($rateCode === '8_hours') {
            $dueAt = $startAt->copy()->addHours(8 * $daysCount);
        } elseif ($rateCode === '7_days') {
            $dueAt = $startAt->copy()->addHours(168);
        } else {
            $dueAt = $startAt->copy()->addHours(24 * $daysCount);
        }

        $availableUnits = $this->availabilityService->getAvailableUnits($product, $startAt, $dueAt);
        $availableStockCount = $this->availabilityService->getAvailableStockCount($product, $startAt, $dueAt);

        return view('catalog.show', [
            'product' => $product,
            'availableUnits' => $availableUnits,
            'availableStockCount' => $availableStockCount,
            'schedule' => [
                'start_date' => $startAt->toDateString(),
                'start_time' => $startAt->format('H:i'),
                'rate_code' => $rateCode,
                'days' => $daysCount,
                'start_at' => $startAt,
                'due_at' => $dueAt,
            ],
        ]);
    }

    public function checkAvailability(Request $request, string $slug)
    {
        if ($request->user()?->role === 'crew') {
            return $request->expectsJson()
                ? response()->json(['message' => 'Akses katalog tidak tersedia untuk akun Crew.'], 403)
                : redirect()->route('crew.dashboard');
        }

        $product = Product::with(['packageComponents.componentProduct', 'units'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $startDate = $request->input('start_date', now()->addDay()->toDateString());
        $startTime = $request->input('start_time', '10:00');
        $rateCode = $request->input('rate_code', '1_day');
        $daysCount = max(1, (int) $request->input('days', 1));

        try {
            $startAt = Carbon::parse("{$startDate} {$startTime}", 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $startAt = now()->addDay()->setTime(10, 0);
        }

        if ($rateCode === '8_hours') {
            $dueAt = $startAt->copy()->addHours(8 * $daysCount);
        } elseif ($rateCode === '7_days') {
            $dueAt = $startAt->copy()->addHours(168);
        } else {
            $dueAt = $startAt->copy()->addHours(24 * $daysCount);
        }

        $availableCount = $this->availabilityService->getAvailableStockCount($product, $startAt, $dueAt);

        return response()->json([
            'available_count' => $availableCount,
            'is_ready' => $availableCount > 0,
        ]);
    }
}
