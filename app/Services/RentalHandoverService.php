<?php

namespace App\Services;

use App\Models\DamageClaim;
use App\Models\DamageClaimItem;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalCollateral;
use App\Models\RentalCrewAssignment;
use App\Models\RentalOrder;
use App\Models\UnitHandoverChecklist;
use Exception;
use Illuminate\Support\Facades\DB;

class RentalHandoverService
{
    /**
     * Memproses serah-terima alat ke penyewa (Pickup / Barang Keluar).
     * Diperiksa oleh Admin / Store Crew dan dijaga oleh Trigger trg_validate_subrental_pickup.
     */
    public function processPickup(
        int $rentalId,
        int $actorUserId,
        array $checklistInput = [],
        ?string $pickupPhotoPath = null
    ): Rental {
        return DB::transaction(function () use ($rentalId, $actorUserId, $checklistInput, $pickupPhotoPath) {
            $actorIdInt = (int) $actorUserId;
            if ($actorIdInt > 0) {
                DB::statement("SET LOCAL app.current_user_id = '{$actorIdInt}'");
            }

            $rental = Rental::with([
                'rentalOrder.collaterals',
                'items.allocations.productUnit.product.inclusions',
                'crewAssignments',
            ])->lockForUpdate()->findOrFail($rentalId);

            $order = $rental->rentalOrder;

            // 1. Simpan foto jika baru diunggah
            if ($pickupPhotoPath) {
                $order->update(['pickup_photo_path' => $pickupPhotoPath]);
            }

            // 2. Validasi Gerbang S&K Pasal 2.3: Pembayaran Wajib Lunas
            if (! in_array($order->payment_status, ['paid', 'fully_paid'], true)) {
                throw new Exception('Pengambilan alat ditolak: Tagihan pembayaran belum lunas (Pasal 2.3).');
            }

            // 3. Validasi Gerbang S&K Pasal 1.2: Foto Penyewa Wajib Ada
            if (empty($order->pickup_photo_path)) {
                throw new Exception('Pengambilan alat ditolak: Foto penyewa saat pengambilan alat wajib diunggah (Pasal 1.2).');
            }

            // 4. Validasi Gerbang S&K Pasal 1.1: 4 Dokumen Jaminan Asli (1 Nama Identitas)
            $this->validateCollaterals($order);

            // 5. Catat Checklist Serah Terima Fisik (Pickup) oleh Store Crew / Admin
            foreach ($rental->items as $item) {
                foreach ($item->allocations as $allocation) {
                    $itemsToCheck = $checklistInput[$allocation->id] ?? null;

                    if ($itemsToCheck) {
                        foreach ($itemsToCheck as $check) {
                            UnitHandoverChecklist::create([
                                'rental_unit_allocation_id' => $allocation->id,
                                'phase' => 'pickup',
                                'inclusion_name' => $check['name'],
                                'expected_qty' => $check['expected'],
                                'actual_qty' => $check['actual'],
                                'is_ok' => (bool) $check['is_ok'],
                                'condition_note' => $check['notes'] ?? null,
                                'checked_by_admin_id' => $actorUserId,
                                'checked_at' => now(),
                            ]);
                        }
                    } else {
                        foreach ($allocation->productUnit->product->inclusions as $inc) {
                            UnitHandoverChecklist::create([
                                'rental_unit_allocation_id' => $allocation->id,
                                'phase' => 'pickup',
                                'inclusion_name' => $inc->item_name,
                                'expected_qty' => $inc->quantity,
                                'actual_qty' => $inc->quantity,
                                'is_ok' => true,
                                'condition_note' => 'Lengkap dan normal saat diambil (QC Store Crew).',
                                'checked_by_admin_id' => $actorUserId,
                                'checked_at' => now(),
                            ]);
                        }
                    }

                    // Ubah status alokasi unit fisik ke 'picked_up'
                    $allocation->update(['allocation_status' => 'picked_up']);
                }
            }

            // 6. Ubah status Sub-Rental menjadi aktif disewa (Trigger DB juga memvalidasi & mengaktifkan Crew)
            $rental->update([
                'status' => 'active_rented',
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => now(),
            ]);

            return $rental->fresh(['items.allocations.handoverChecklists', 'crewAssignments.crew']);
        });
    }

    /**
     * Memproses pengembalian alat (Return / Barang Masuk).
     * Memanggil Stored Function PostgreSQL fn_calculate_late_fee() untuk kalkulasi denda.
     */
    public function processReturn(
        int $rentalId,
        int $actorUserId,
        array $checklistReturn = []
    ): array {
        return DB::transaction(function () use ($rentalId, $actorUserId, $checklistReturn) {
            $actorIdInt = (int) $actorUserId;
            if ($actorIdInt > 0) {
                DB::statement("SET LOCAL app.current_user_id = '{$actorIdInt}'");
            }

            $rental = Rental::with(['rentalOrder.collaterals', 'items.allocations.productUnit', 'crewAssignments'])
                ->lockForUpdate()
                ->findOrFail($rentalId);

            if (! in_array($rental->status, ['active_rented', 'partial_return'])) {
                throw new Exception('Hanya pesanan yang sedang aktif/berjalan yang dapat diproses pengembaliannya.');
            }

            $now = now();
            $claimsCreated = 0;
            $hasIssueOnThisSubRental = false;

            // 1. Panggil Stored Function PostgreSQL fn_calculate_late_fee() (Poin 3 Rubrik)
            $lateFeeResult = DB::selectOne(
                'SELECT * FROM fn_calculate_late_fee(?, ?::timestamptz)',
                [$rental->id, $now->toIso8601String()]
            );

            $lateFeeAmount = (float) ($lateFeeResult->late_fee_amount ?? 0);

            if ($lateFeeAmount > 0) {
                $prevLateFee = (float) $rental->late_fee_amount;
                $lateFeeDelta = $lateFeeAmount - $prevLateFee;

                $rental->update([
                    'late_fee_amount' => $lateFeeAmount,
                    'total_amount' => (float) $rental->subtotal + $lateFeeAmount + (float) $rental->damage_fee_amount,
                ]);

                // Sinkronkan total_amount & balance_due pada Master Order berdasarkan delta denda (anti double-count)
                $order = $rental->rentalOrder;
                if (abs($lateFeeDelta) > 0.001) {
                    $order->update([
                        'total_amount' => max(0, (float) $order->total_amount + $lateFeeDelta),
                        'balance_due' => max(0, (float) $order->balance_due + $lateFeeDelta),
                    ]);
                }

                // Catat pembayaran denda keterlambatan agar otomatis masuk ke Buku Kas & menurunkan balance_due via Trigger
                Payment::create([
                    'rental_order_id' => $order->id,
                    'rental_id' => $rental->id,
                    'payment_type' => 'late_fee_payment',
                    'method' => 'cash',
                    'amount' => $lateFeeAmount,
                    'status' => 'verified',
                    'verified_by_admin_id' => $actorUserId,
                    'paid_at' => $now,
                    'notes' => sprintf(
                        'Pelunasan denda keterlambatan Sub-Rental %s (%d jam x %s%%).',
                        $rental->sub_booking_code,
                        (int) ($lateFeeResult->hours_late ?? 0),
                        $lateFeeResult->hourly_rate_pct ?? 10
                    ),
                ]);
            }

            // 2. Evaluasi Kondisi Fisik & Checklist Tiap Unit oleh Store Crew / Admin
            foreach ($rental->items as $item) {
                foreach ($item->allocations as $allocation) {
                    $allocData = $checklistReturn[$allocation->id] ?? null;

                    if (! empty($allocData['inclusions'])) {
                        foreach ($allocData['inclusions'] as $incCheck) {
                            UnitHandoverChecklist::create([
                                'rental_unit_allocation_id' => $allocation->id,
                                'phase' => 'return',
                                'inclusion_name' => $incCheck['name'],
                                'expected_qty' => $incCheck['expected'],
                                'actual_qty' => $incCheck['actual'],
                                'is_ok' => (bool) $incCheck['is_ok'],
                                'condition_note' => $incCheck['notes'] ?? null,
                                'checked_by_admin_id' => $actorUserId,
                                'checked_at' => $now,
                            ]);
                        }
                    }

                    // Cek jika ada kerusakan / komponen hilang (Pasal 4)
                    if (! empty($allocData['has_damage'])) {
                        $hasIssueOnThisSubRental = true;
                        $incidentType = $allocData['incident_type'] ?? 'minor_damage';
                        $damageNote = $allocData['damage_note'] ?? 'Ditemukan kendala fisik saat pengembalian.';
                        $chargeAmount = (float) ($allocData['damage_fee'] ?? 0);

                        $newUnitStatus = ($incidentType === 'lost_item') ? 'damaged' : 'maintenance';
                        $allocation->productUnit->update(['condition_status' => $newUnitStatus]);

                        $claim = DamageClaim::create([
                            'rental_id' => $rental->id,
                            'rental_unit_allocation_id' => $allocation->id,
                            'claim_code' => sprintf('CLM-%s-%s', date('Ymd'), strtoupper(substr(uniqid(), -4))),
                            'incident_type' => $incidentType,
                            'missing_component_deadline' => ($incidentType === 'missing_component') ? now()->addWeekdays(3)->toDateString() : null,
                            'payment_due_date' => now()->addWeekdays(3)->toDateString(),
                            'total_claim_amount' => $chargeAmount,
                            'status' => 'open',
                            'notes' => $damageNote,
                            'created_by_admin_id' => $actorUserId,
                        ]);

                        if ($chargeAmount > 0) {
                            DamageClaimItem::create([
                                'damage_claim_id' => $claim->id,
                                'charge_type' => ($incidentType === 'minor_damage') ? 'penalty_fee' : 'service_fee',
                                'description' => $damageNote,
                                'amount' => $chargeAmount,
                                'created_at' => $now,
                            ]);
                        }

                        // Jika melewati weekend, panggil Stored Procedure sp_add_weekend_compensation_to_claim
                        if (! empty($allocData['add_weekend_compensation'])) {
                            DB::statement(
                                'CALL sp_add_weekend_compensation_to_claim(?, ?::date, ?::date)',
                                [
                                    $claim->id,
                                    now()->next('Friday')->toDateString(),
                                    now()->next('Sunday')->toDateString(),
                                ]
                            );
                        }

                        $claimsCreated++;
                    } else {
                        $allocation->productUnit->update(['condition_status' => 'available']);
                    }

                    $allocation->update(['allocation_status' => 'returned']);
                }
            }

            // 3. Selesaikan penugasan SDM Crew pada sub-rental ini & tandai honor siap dicairkan Owner
            RentalCrewAssignment::where('rental_id', $rental->id)
                ->whereIn('assignment_status', ['assigned', 'on_duty'])
                ->update([
                    'assignment_status' => 'completed',
                    'payout_status' => 'ready_to_pay',
                    'updated_at' => $now,
                ]);

            // 4. Update status Sub-Rental
            $finalSubStatus = $hasIssueOnThisSubRental ? 'partial_return' : 'completed';
            $rental->update([
                'status' => $finalSubStatus,
                'returned_at' => $now,
            ]);

            // 5. Periksa Pelepasan 4 Dokumen Jaminan (Pasal 4.5 — Dijaga juga oleh Trigger trg_validate_collateral_release)
            $order = $rental->rentalOrder;
            $collateralsReleased = $this->tryReleaseCollateralsIfAllCompleted($order);

            return [
                'rental' => $rental->fresh(['crewAssignments.crew']),
                'late_fee' => $lateFeeAmount,
                'claims_created' => $claimsCreated,
                'collaterals_released' => $collateralsReleased,
            ];
        });
    }

    /**
     * Memeriksa apakah seluruh sub-rental dalam order telah selesai
     * dan tidak ada sengketa klaim, untuk mengembalikan 4 jaminan fisik.
     */
    protected function tryReleaseCollateralsIfAllCompleted(RentalOrder $order): bool
    {
        $activeRentalsCount = Rental::where('rental_order_id', $order->id)
            ->whereIn('status', ['pending_payment', 'confirmed', 'active_rented', 'partial_return'])
            ->count();

        $unsettledClaimsCount = DamageClaim::whereHas('rental', function ($q) use ($order) {
            $q->where('rental_order_id', $order->id);
        })->where('status', '!=', 'settled')->count();

        if ($activeRentalsCount === 0 && $unsettledClaimsCount === 0) {
            RentalCollateral::where('rental_order_id', $order->id)
                ->where('status', 'held_at_store')
                ->update([
                    'status' => 'returned',
                    'returned_at' => now(),
                ]);

            return true;
        }

        if ($unsettledClaimsCount > 0) {
            RentalCollateral::where('rental_order_id', $order->id)
                ->where('status', 'held_at_store')
                ->update(['status' => 'retained_dispute']);
        }

        return false;
    }

    /**
     * Memvalidasi keberadaan minimal 4 dokumen asli atas 1 nama identitas (Pasal 1.1).
     */
    protected function validateCollaterals(RentalOrder $order): void
    {
        $collaterals = $order->collaterals()->where('status', 'held_at_store')->get();

        if ($collaterals->count() < 4) {
            throw new Exception(sprintf(
                'Pengambilan alat ditolak: Wajib meninggalkan minimal 4 dokumen asli fisik sebagai jaminan (Tercatat: %d dokumen) (Pasal 1.1).',
                $collaterals->count()
            ));
        }

        $names = $collaterals->map(fn ($c) => strtoupper(trim($c->holder_name)))->unique();

        if ($names->count() > 1) {
            throw new Exception(sprintf(
                'Pengambilan alat ditolak: Seluruh dokumen jaminan wajib atas 1 nama identitas yang sama (Ditemukan nama berbeda: %s) (Pasal 1.1).',
                $names->join(', ')
            ));
        }
    }
}
