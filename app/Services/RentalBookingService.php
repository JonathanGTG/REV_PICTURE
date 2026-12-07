<?php

namespace App\Services;

use App\Models\CustomerBlacklist;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductRate;
use App\Models\Rental;
use App\Models\RentalCrewAssignment;
use App\Models\RentalItem;
use App\Models\RentalOrder;
use App\Models\RentalUnitAllocation;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RentalBookingService
{
    public function __construct(
        protected RentalAvailabilityService $availabilityService
    ) {}

    /**
     * Membuat pesanan sewa terpadu (Online / Offline Kasir).
     * Menerapkan Order Splitting otomatis jika ada perbedaan jadwal kembali,
     * mengunci unit fisik komponen paket, dan menugaskan SDM Crew (anti-bentrok GiST).
     */
    public function createBooking(
        array $customerData,
        array $cartItems,
        string $channel = 'online',
        ?int $adminUserId = null
    ): RentalOrder {
        if (empty($cartItems)) {
            throw new Exception('Keranjang sewa tidak boleh kosong.');
        }

        // 1. Validasi Blacklist
        $this->validateCustomerNotBlacklisted($customerData);

        // 2. Normalisasi & Validasi Jam Operasional (09.00 - 23.00 WIB)
        $normalizedItems = $this->normalizeAndValidateItems($cartItems);

        // 3. Eksekusi Transaksi Database Atomik (dengan penanganan SQLSTATE 23P01 & P0001)
        try {
            return DB::transaction(function () use ($customerData, $normalizedItems, $channel, $adminUserId) {
                $actorId = (int) ($adminUserId ?? ($customerData['user_id'] ?? 0));
                if ($actorId > 0) {
                    DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                }

                $orderCode = $this->generateOrderCode();
                $holdExpiresAt = ($channel === 'online') ? now()->addMinutes(15) : null;

                // Buat Data Induk (Master Order)
                $order = RentalOrder::create([
                    'order_code' => $orderCode,
                    'channel' => $channel,
                    'customer_id' => $customerData['user_id'] ?? null,
                    'customer_profile_id' => $customerData['customer_profile_id'] ?? null,
                    'walkin_customer_name' => $customerData['name'] ?? null,
                    'walkin_customer_phone' => $customerData['phone'] ?? null,
                    'walkin_instagram' => $customerData['instagram'] ?? null,
                    'created_by_admin_id' => $adminUserId,
                    'hold_expires_at' => $holdExpiresAt,
                    'payment_status' => 'unpaid',
                    'subtotal' => 0,
                    'total_amount' => 0,
                    'terms_accepted_at' => now(),
                    'notes' => $customerData['notes'] ?? null,
                ]);

                $orderSubtotal = 0;
                $subRentalGroups = $this->groupItemsBySchedule($normalizedItems);
                $subSuffix = 'A';

                foreach ($subRentalGroups as $scheduleKey => $itemsInGroup) {
                    $firstItem = $itemsInGroup[0];
                    $startAt = $firstItem['start_at'];
                    $dueAt = $firstItem['due_at'];
                    $durationType = $firstItem['duration_type'];
                    $rentalDaysCount = $firstItem['rental_days_count'];

                    // Buat Sub-Rental (Anak Transaksi per Jadwal Kembali)
                    $subBookingCode = sprintf('%s-%s', $orderCode, $subSuffix++);
                    $subRental = Rental::create([
                        'rental_order_id' => $order->id,
                        'sub_booking_code' => $subBookingCode,
                        'duration_type' => $durationType,
                        'rental_days_count' => $rentalDaysCount,
                        'start_at' => $startAt,
                        'due_at' => $dueAt,
                        'status' => 'pending_payment',
                        'late_fee_hourly_rate_pct' => 10.00,
                        'subtotal' => 0,
                        'total_amount' => 0,
                    ]);

                    $subRentalTotal = 0;
                    $totalCrewNeededForSubRental = 0;
                    $crewRoleTitles = [];
                    $crewDailyFees = [];

                    foreach ($itemsInGroup as $itemData) {
                        $product = Product::with('packageComponents.componentProduct')->findOrFail($itemData['product_id']);
                        $rate = ProductRate::where('product_id', $product->id)
                            ->where('rate_code', $itemData['rate_code'])
                            ->where('is_active', true)
                            ->firstOrFail();

                        $buffer = $itemData['custom_buffer_minutes'] ?? 60;

                        // Hitung tarif sewa + biaya wajib pengawal (jika ada crew_daily_fee > 0)
                        $multiplier = ($itemData['rate_code'] === '7_days') ? 1 : $rentalDaysCount;
                        $baseUnitPrice = (float) $rate->price * $multiplier;
                        $reqCrewPerQty = (int) ($product->required_crew_count ?? 0);
                        $crewDailyFee = (float) ($product->crew_daily_fee ?? 0);

                        $daysForCrewFee = ($itemData['rate_code'] === '7_days') ? 7 : $rentalDaysCount;
                        $extraCrewFeePerItem = ($reqCrewPerQty > 0 && $crewDailyFee > 0)
                            ? ($reqCrewPerQty * $crewDailyFee * $daysForCrewFee)
                            : 0;

                        $unitPrice = $baseUnitPrice + $extraCrewFeePerItem;
                        $lineTotal = $unitPrice * $itemData['quantity'];

                        // Ambil unit fisik yang harus dikunci (jika Paket: ambil unit dari seluruh komponennya)
                        $unitsToAllocate = $this->availabilityService->getUnitsToLockForBooking(
                            $product,
                            $startAt,
                            $dueAt,
                            $itemData['quantity'],
                            $buffer
                        );

                        if ($unitsToAllocate->isEmpty()) {
                            throw new Exception(sprintf(
                                "Stok unit fisik untuk '%s' (atau komponen paketnya) tidak mencukupi pada jadwal %s s/d %s.",
                                $product->name,
                                $startAt->format('d/m/Y H:i'),
                                $dueAt->format('d/m/Y H:i')
                            ));
                        }

                        // Label snapshot yang informatif
                        $labelSnapshot = $rate->rate_label;
                        if ($itemData['rate_code'] === '8_hours' && $multiplier > 1) {
                            $labelSnapshot .= " ({$multiplier}x 8 Jam)";
                        } elseif ($itemData['rate_code'] === '1_day' && $multiplier > 1) {
                            $labelSnapshot .= " ({$multiplier} Hari)";
                        }
                        if ($reqCrewPerQty > 0) {
                            $labelSnapshot .= $crewDailyFee > 0
                                ? " + Wajib {$reqCrewPerQty} Pengawal"
                                : " (Include {$reqCrewPerQty} Crew)";
                        }

                        // Buat snapshot item sewa
                        $rentalItem = RentalItem::create([
                            'rental_id' => $subRental->id,
                            'product_id' => $product->id,
                            'product_rate_id' => $rate->id,
                            'rate_label_snapshot' => Str::limit($labelSnapshot, 60, ''),
                            'unit_price_snapshot' => $unitPrice,
                            'quantity' => $itemData['quantity'],
                            'line_total' => $lineTotal,
                            'created_at' => now(),
                        ]);

                        // Kunci seluruh unit fisik di rental_unit_allocations (dijaga EXCLUDE USING gist)
                        $effectiveEnd = $dueAt->copy()->addMinutes($buffer);
                        $startIso = $startAt->toIso8601String();
                        $endIso = $effectiveEnd->toIso8601String();

                        foreach ($unitsToAllocate as $unit) {
                            RentalUnitAllocation::create([
                                'rental_item_id' => $rentalItem->id,
                                'product_unit_id' => $unit->id,
                                'custom_buffer_minutes' => $buffer,
                                'rental_period' => DB::raw("tstzrange('{$startIso}'::timestamptz, '{$endIso}'::timestamptz, '[)')"),
                                'allocation_status' => 'held',
                            ]);
                        }

                        // Akumulasi kebutuhan SDM Crew untuk sub-rental ini
                        if ($reqCrewPerQty > 0) {
                            $neededCrews = $reqCrewPerQty * $itemData['quantity'];
                            $totalCrewNeededForSubRental += $neededCrews;
                            for ($c = 0; $c < $neededCrews; $c++) {
                                $crewRoleTitles[] = $crewDailyFee > 0
                                    ? "Pengawal Alat ({$product->name})"
                                    : "Crew Operator ({$product->name})";
                                $crewDailyFees[] = [
                                    'daily' => $crewDailyFee,
                                    'total' => $crewDailyFee * $daysForCrewFee,
                                ];
                            }
                        }

                        $subRentalTotal += $lineTotal;
                    }

                    // Alokasikan SDM Crew di tabel rental_crew_assignments (Anti-Bentrok GiST)
                    if ($totalCrewNeededForSubRental > 0) {
                        $availableCrews = $this->availabilityService->getAvailableCrews($startAt, $dueAt, 60);
                        if ($availableCrews->count() < $totalCrewNeededForSubRental) {
                            throw new Exception(sprintf(
                                'Jumlah SDM Crew/Operator yang tersedia pada jadwal %s s/d %s tidak mencukupi (Dibutuhkan: %d orang, Tersedia: %d orang).',
                                $startAt->format('d/m/Y H:i'),
                                $dueAt->format('d/m/Y H:i'),
                                $totalCrewNeededForSubRental,
                                $availableCrews->count()
                            ));
                        }

                        $effectiveEndIso = $dueAt->copy()->addMinutes(60)->toIso8601String();
                        $startIso = $startAt->toIso8601String();

                        $ownerId = DB::table('users')->where('role', 'owner')->value('id');

                        foreach ($availableCrews->take($totalCrewNeededForSubRental)->values() as $idx => $crewRow) {
                            RentalCrewAssignment::create([
                                'rental_id' => $subRental->id,
                                'crew_user_id' => $crewRow->crew_id,
                                'crew_role_title' => Str::limit($crewRoleTitles[$idx] ?? 'Field Crew / Operator', 80, ''),
                                'job_tier' => 'Operator',
                                'billing_type' => 'bundled_in_package',
                                'customer_fee_charged' => $crewDailyFees[$idx]['total'] ?? 0,
                                'agreed_crew_honorarium' => ($crewDailyFees[$idx]['total'] ?? 0) > 0 ? $crewDailyFees[$idx]['total'] : 350000.00,
                                'assignment_period' => DB::raw("tstzrange('{$startIso}'::timestamptz, '{$effectiveEndIso}'::timestamptz, '[)')"),
                                'assignment_status' => 'assigned',
                                'confirmation_status' => 'pending',
                                'payout_status' => 'unpaid',
                                'assigned_by_owner_id' => $ownerId,
                                'daily_fee_snapshot' => $crewDailyFees[$idx]['daily'] ?? 0,
                                'total_fee_charged' => $crewDailyFees[$idx]['total'] ?? 0,
                                'notes' => 'Alokasi paket katalog dari Owner. Menunggu konfirmasi kesiapan tugas dari kru.',
                            ]);
                        }
                    }

                    $subRental->update([
                        'subtotal' => $subRentalTotal,
                        'total_amount' => $subRentalTotal,
                    ]);

                    $orderSubtotal += $subRentalTotal;
                }

                // Perbarui total Master Order & Hitung Kewajiban DP 60%
                $dpRequired = round($orderSubtotal * 0.6, 2);
                $order->update([
                    'subtotal' => $orderSubtotal,
                    'total_amount' => $orderSubtotal,
                    'dp_amount_required' => $dpRequired,
                    'balance_due' => $orderSubtotal,
                ]);

                // Jika offline kasir dan langsung dibayar (Opsi DP 60% atau Lunas)
                if ($channel === 'offline' && ! empty($customerData['is_paid_immediately'])) {
                    $method = $customerData['payment_method'] ?? 'cash';
                    $payType = $customerData['payment_stage'] ?? 'full_payment';
                    $payAmount = ($payType === 'down_payment_60') ? $dpRequired : $orderSubtotal;

                    Payment::create([
                        'rental_order_id' => $order->id,
                        'payment_type' => $payType,
                        'method' => $method,
                        'amount' => $payAmount,
                        'status' => 'verified',
                        'verified_by_admin_id' => $adminUserId,
                        'paid_at' => now(),
                        'notes' => ($payType === 'down_payment_60')
                            ? 'Pembayaran Booking Fee (DP 60%) langsung di kasir toko.'
                            : 'Pembayaran lunas langsung di kasir toko.',
                    ]);
                }

                return $order->load(['rentals.items.allocations.productUnit', 'rentals.crewAssignments.crew', 'payments']);
            });
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();

            if ($sqlState === '23P01') {
                $message = str_contains($e->getMessage(), 'no_overlapping_crew_assignments')
                    ? 'Maaf, jadwal kru/operator yang dipilih baru saja terisi oleh pesanan lain. Silakan pilih waktu sewa lain.'
                    : 'Maaf, unit fisik pada jadwal yang Anda pilih baru saja dikunci oleh pelanggan lain (bentrok jadwal sewa). Silakan pilih jam atau tanggal lain.';

                throw ValidationException::withMessages(['checkout' => $message]);
            }

            if ($sqlState === 'P0001') {
                $cleanMessage = $e->errorInfo[2] ?? 'Permintaan ditolak oleh aturan integritas sistem.';
                if (preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/s', $cleanMessage, $matches)) {
                    $cleanMessage = trim($matches[1]);
                }

                throw ValidationException::withMessages(['checkout' => $cleanMessage]);
            }

            throw $e;
        }
    }

    /**
     * Membatalkan pesanan online yang melewati batas hold (15 menit)
     * menggunakan Stored Procedure PostgreSQL sp_release_expired_online_holds().
     */
    public function cancelExpiredHoldBookings(): int
    {
        $expiredCount = RentalOrder::where('channel', 'online')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now())
            ->whereHas('rentals', fn ($q) => $q->where('status', 'pending_payment'))
            ->count();

        if ($expiredCount > 0) {
            DB::statement('CALL sp_release_expired_online_holds()');
        }

        // Sekaligus lepas stok & hanguskan DP untuk pesanan yang melewati hari pengambilan tanpa diambil (No-Show)
        DB::statement('CALL sp_release_no_show_bookings()');

        return $expiredCount;
    }

    /**
     * Validasi apakah pelanggan terdaftar di daftar hitam.
     */
    protected function validateCustomerNotBlacklisted(array $customerData): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $row = DB::selectOne(
                'SELECT public.fn_is_customer_blacklisted(?, ?, ?, ?) AS is_blacklisted',
                [
                    $customerData['customer_profile_id'] ?? null,
                    ! empty($customerData['nik']) ? trim($customerData['nik']) : null,
                    ! empty($customerData['phone']) ? trim($customerData['phone']) : null,
                    ! empty($customerData['instagram']) ? ltrim(trim($customerData['instagram']), '@') : null,
                ]
            );

            if ($row && $row->is_blacklisted) {
                throw new Exception('Pemesanan Ditolak: Data penyewa terdaftar dalam daftar hitam (Blacklist) aktif REV PICTURE.');
            }

            return;
        }

        $query = CustomerBlacklist::where('status', 'approved')
            ->whereNull('resolved_at');

        $query->where(function ($sub) use ($customerData) {
            $hasCondition = false;

            if (! empty($customerData['nik'])) {
                $sub->orWhere('identifier_nik', trim($customerData['nik']));
                $hasCondition = true;
            }
            if (! empty($customerData['phone'])) {
                $sub->orWhere('identifier_phone', trim($customerData['phone']));
                $hasCondition = true;
            }
            if (! empty($customerData['instagram'])) {
                $handle = ltrim(trim($customerData['instagram']), '@');
                $sub->orWhere('identifier_instagram', 'ILIKE', "%{$handle}%");
                $hasCondition = true;
            }

            if (! $hasCondition) {
                $sub->whereRaw('1 = 0');
            }
        });

        $blacklisted = $query->first();

        if ($blacklisted) {
            throw new Exception(sprintf(
                'Pemesanan Ditolak: Data penyewa terdaftar dalam Blacklist REV PICTURE (Alasan: %s - %s).',
                $blacklisted->reason_category,
                $blacklisted->description
            ));
        }
    }

    /**
     * Normalisasi tanggal, durasi (8_hours, 1_day, 7_days), dan validasi jam buka toko.
     */
    protected function normalizeAndValidateItems(array $cartItems): array
    {
        $normalized = [];

        foreach ($cartItems as $item) {
            $startAt = ($item['start_at'] instanceof Carbon)
                ? $item['start_at']->copy()
                : Carbon::parse($item['start_at'], 'Asia/Jakarta');

            // Validasi Jam Operasional Store 09:00 - 23:00 WIB
            $hour = (int) $startAt->format('H');
            $minute = (int) $startAt->format('i');
            $timeVal = $hour * 60 + $minute;

            if ($timeVal < (9 * 60) || $timeVal > (23 * 60)) {
                throw new Exception(sprintf(
                    'Jam pengambilan alat (%s) di luar jam operasional toko (09:00 - 23:00 WIB).',
                    $startAt->format('H:i')
                ));
            }

            $rateCode = $item['rate_code'];
            $rentalDaysCount = max(1, (int) ($item['rental_days_count'] ?? 1));

            if ($rateCode === '8_hours') {
                $dueAt = $startAt->copy()->addHours(8 * $rentalDaysCount);
                $durationType = '8_hours';
            } elseif ($rateCode === '7_days') {
                $dueAt = $startAt->copy()->addHours(168);
                $durationType = '7_days';
                $rentalDaysCount = 7;
            } else {
                $dueAt = $startAt->copy()->addHours(24 * $rentalDaysCount);
                $durationType = ($rentalDaysCount > 1) ? 'multi_days' : '1_day';
            }

            $normalized[] = [
                'product_id' => (int) $item['product_id'],
                'rate_code' => $rateCode,
                'duration_type' => $durationType,
                'rental_days_count' => $rentalDaysCount,
                'start_at' => $startAt,
                'due_at' => $dueAt,
                'quantity' => max(1, (int) $item['quantity']),
                'custom_buffer_minutes' => $item['custom_buffer_minutes'] ?? 60,
            ];
        }

        return $normalized;
    }

    /**
     * Mengelompokkan item berdasarkan jam jatuh tempo pengembalian (Order Splitting).
     */
    protected function groupItemsBySchedule(array $normalizedItems): array
    {
        $groups = [];

        foreach ($normalizedItems as $item) {
            $key = sprintf(
                '%s|%s|%s',
                $item['start_at']->toIso8601String(),
                $item['due_at']->toIso8601String(),
                $item['duration_type']
            );

            $groups[$key][] = $item;
        }

        return $groups;
    }

    /**
     * Menghasilkan kode pesanan unik (misal: REV-20261117-A1B2)
     */
    protected function generateOrderCode(): string
    {
        do {
            $code = sprintf('REV-%s-%s', date('Ymd'), strtoupper(Str::random(4)));
        } while (RentalOrder::where('order_code', $code)->exists());

        return $code;
    }
}
