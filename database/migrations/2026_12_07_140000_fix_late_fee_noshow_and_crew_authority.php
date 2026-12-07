<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hardening P0 & P1:
     * 1. Samakan kontrak akuntansi denda terlambat (late_fee_payment) di fn_sync_order_payment_stages & sp_apply_daily_overdue_penalties + sinkronisasi data historis.
     * 2. Sertakan 'down_payment_60' dan kunci baris FOR UPDATE pada sp_mark_rental_no_show.
     * 3. Tutup celah NULL & payout_status pada fn_validate_crew_owner_authority dan trigger-nya.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 1. fn_sync_order_payment_stages(): hitung late_fee_payment ke balance_due & payment_status
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_sync_order_payment_stages()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_principal_paid NUMERIC(12, 2);
    v_total_paid     NUMERIC(12, 2);
    v_order_total    NUMERIC(12, 2);
    v_required_dp    NUMERIC(12, 2);
    v_new_status     VARCHAR(20);
BEGIN
    -- Hanya proses pembayaran pokok sewa dan pelunasan denda keterlambatan
    -- (Klaim kerusakan dikelola terpisah di damage_claims; refund dikelola oleh sp_cancel_rental_order)
    IF NEW.payment_type NOT IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment', 'late_fee_payment') THEN
        RETURN NEW;
    END IF;

    SELECT total_amount, dp_amount_required
    INTO v_order_total, v_required_dp
    FROM public.rental_orders
    WHERE id = NEW.rental_order_id
    FOR UPDATE;

    -- Total pembayaran pokok sewa (menentukan status DP 60%)
    SELECT COALESCE(SUM(amount), 0) INTO v_principal_paid
    FROM public.payments
    WHERE rental_order_id = NEW.rental_order_id
      AND status = 'verified'
      AND payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment');

    -- Total pembayaran pokok + denda keterlambatan (menentukan pelunasan total & balance_due)
    SELECT COALESCE(SUM(amount), 0) INTO v_total_paid
    FROM public.payments
    WHERE rental_order_id = NEW.rental_order_id
      AND status = 'verified'
      AND payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment', 'late_fee_payment');

    IF v_total_paid >= v_order_total AND v_order_total > 0 THEN
        v_new_status := 'fully_paid';
    ELSIF v_principal_paid >= v_required_dp AND v_required_dp > 0 THEN
        v_new_status := 'dp_paid';
    ELSE
        v_new_status := 'unpaid';
    END IF;

    UPDATE public.rental_orders
    SET dp_paid_amount = LEAST(v_principal_paid, CASE WHEN v_required_dp > 0 THEN v_required_dp ELSE v_order_total END),
        balance_due    = GREATEST(v_order_total - v_total_paid, 0),
        payment_status = v_new_status,
        updated_at     = NOW()
    WHERE id = NEW.rental_order_id;

    -- Jika status berubah menjadi dp_paid atau fully_paid, otomatis confirm unit & sub-rentals
    IF v_new_status IN ('dp_paid', 'fully_paid') THEN
        UPDATE public.rentals
        SET status = 'confirmed', updated_at = NOW()
        WHERE rental_order_id = NEW.rental_order_id AND status = 'pending_payment';

        UPDATE public.rental_unit_allocations rua
        SET allocation_status = 'confirmed', updated_at = NOW()
        FROM public.rental_items ri
        JOIN public.rentals r ON r.id = ri.rental_id
        WHERE rua.rental_item_id = ri.id
          AND r.rental_order_id = NEW.rental_order_id
          AND rua.allocation_status = 'held';
    END IF;

    RETURN NEW;
END;
$function$;
SQL);

        // 2. sp_apply_daily_overdue_penalties(): sinkronkan total_amount DAN balance_due di rental_orders
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE PROCEDURE public.sp_apply_daily_overdue_penalties(IN p_admin_id bigint DEFAULT 1)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    r_rental RECORD;
    v_calc RECORD;
    v_delta NUMERIC(12, 2);
    v_updated_count INT := 0;
BEGIN
    FOR r_rental IN
        SELECT r.id, r.rental_order_id, r.sub_booking_code, r.subtotal, r.late_fee_amount, r.damage_fee_amount, r.due_at
        FROM public.rentals r
        WHERE r.status = 'active_rented'
          AND r.due_at < NOW()
        FOR UPDATE OF r SKIP LOCKED
    LOOP
        PERFORM 1 FROM public.rental_orders WHERE id = r_rental.rental_order_id FOR UPDATE;

        SELECT * INTO v_calc FROM public.fn_calculate_late_fee(r_rental.id, NOW());

        IF v_calc.late_fee_amount > r_rental.late_fee_amount THEN
            v_delta := v_calc.late_fee_amount - r_rental.late_fee_amount;

            -- Update late fee & total_amount di tabel rentals
            UPDATE public.rentals
            SET late_fee_amount = v_calc.late_fee_amount,
                total_amount    = subtotal + v_calc.late_fee_amount + damage_fee_amount,
                updated_at      = NOW()
            WHERE id = r_rental.id;

            -- Sinkronkan total_amount DAN balance_due di rental_orders agar konsisten dengan late_fee_payment
            UPDATE public.rental_orders
            SET total_amount = total_amount + v_delta,
                balance_due  = balance_due + v_delta,
                updated_at   = NOW()
            WHERE id = r_rental.rental_order_id;

            v_updated_count := v_updated_count + 1;
        END IF;
    END LOOP;

    RAISE NOTICE 'Selesai: % sub-rental terlambat berhasil diakumulasikan dendanya.', v_updated_count;
END;
$procedure$;
SQL);

        // 3. Sinkronisasi data historis rentals.total_amount & rental_orders.total_amount/balance_due (termasuk Order #3 REV-20261130-HYLS)
        DB::unprepared(<<<'SQL'
UPDATE public.rentals
SET total_amount = subtotal + late_fee_amount + damage_fee_amount,
    updated_at   = NOW()
WHERE total_amount <> (subtotal + late_fee_amount + damage_fee_amount);

UPDATE public.rental_orders ro
SET total_amount = ro.subtotal + COALESCE((
        SELECT SUM(r.late_fee_amount)
        FROM public.rentals r
        WHERE r.rental_order_id = ro.id
    ), 0),
    balance_due = CASE
        WHEN ro.payment_status IN ('refunded', 'forfeited') THEN 0
        ELSE GREATEST(
            (ro.subtotal + COALESCE((
                SELECT SUM(r.late_fee_amount)
                FROM public.rentals r
                WHERE r.rental_order_id = ro.id
            ), 0)) - COALESCE((
                SELECT SUM(p.amount)
                FROM public.payments p
                WHERE p.rental_order_id = ro.id
                  AND p.status = 'verified'
                  AND p.payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment', 'late_fee_payment')
            ), 0),
            0
        )
    END,
    updated_at = NOW()
WHERE EXISTS (
    SELECT 1 FROM public.rentals r
    WHERE r.rental_order_id = ro.id AND r.late_fee_amount > 0
);
SQL);

        // 4. sp_mark_rental_no_show(): tambahkan 'down_payment_60' dan FOR UPDATE lock
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE PROCEDURE public.sp_mark_rental_no_show(
    IN p_rental_order_id BIGINT,
    IN p_actor_user_id BIGINT DEFAULT NULL,
    IN p_reason TEXT DEFAULT 'Pelanggan tidak datang mengambil barang pada hari yang dipesan (No-Show). DP hangus dan stok dilepaskan.'
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_order_code      VARCHAR(40);
    v_active_count    INT;
    v_confirmed_count INT;
    v_paid_total      NUMERIC(12, 2);
    v_earliest_start  TIMESTAMPTZ;
    v_days_before     INT;
BEGIN
    -- 1. Validasi keberadaan & kunci baris order (FOR UPDATE)
    SELECT order_code INTO v_order_code
    FROM public.rental_orders
    WHERE id = p_rental_order_id
    FOR UPDATE;

    IF v_order_code IS NULL THEN
        RAISE EXCEPTION 'Order rental dengan ID % tidak ditemukan.', p_rental_order_id;
    END IF;

    -- 2. Validasi apakah sudah serah terima / selesai / dibatalkan
    SELECT COUNT(*) INTO v_active_count
    FROM public.rentals
    WHERE rental_order_id = p_rental_order_id
      AND status IN ('active_rented', 'partial_return', 'completed', 'cancelled', 'expired', 'no_show');

    IF v_active_count > 0 THEN
        RAISE EXCEPTION 'Tidak dapat menandai No-Show: Pesanan sudah diambil, selesai, dibatalkan, atau sudah berstatus No-Show.';
    END IF;

    -- 3. Pastikan minimal ada sub-rental yang sudah confirmed (sudah bayar DP / lunas)
    SELECT COUNT(*), MIN(start_at)
    INTO v_confirmed_count, v_earliest_start
    FROM public.rentals
    WHERE rental_order_id = p_rental_order_id
      AND status = 'confirmed';

    IF v_confirmed_count = 0 THEN
        RAISE EXCEPTION 'Tidak dapat menandai No-Show: Pesanan belum berstatus confirmed (belum bayar DP).';
    END IF;

    -- 4. Hitung total pembayaran yang sudah masuk (DP 60% / DP 50% / pelunasan) yang akan hangus
    SELECT COALESCE(SUM(p.amount), 0)
    INTO v_paid_total
    FROM public.payments p
    WHERE p.rental_order_id = p_rental_order_id
      AND p.status = 'verified'
      AND p.payment_type IN ('full_payment', 'down_payment_60', 'down_payment_50', 'final_settlement');

    v_days_before := COALESCE(
        (v_earliest_start AT TIME ZONE 'Asia/Jakarta')::date - (NOW() AT TIME ZONE 'Asia/Jakarta')::date,
        0
    );

    -- 5. Catat riwayat No-Show pada rental_cancellations (100% dana dibayar hangus, refund = 0)
    INSERT INTO public.rental_cancellations (
        rental_order_id, cancellation_type, cancelled_at,
        days_before_start, fee_percentage, fee_amount, refund_amount,
        reason, processed_by_admin_id
    ) VALUES (
        p_rental_order_id, 'no_show', NOW(),
        v_days_before,
        100,
        v_paid_total,
        0,
        COALESCE(NULLIF(TRIM(p_reason), ''), 'Pelanggan tidak datang mengambil barang pada hari yang dipesan (No-Show). DP hangus dan stok dilepaskan.'),
        p_actor_user_id
    )
    ON CONFLICT (rental_order_id) DO NOTHING;

    -- 6. Bebaskan seluruh unit fisik yang sebelumnya dikunci agar kembali tersedia di katalog
    UPDATE public.rental_unit_allocations rua
    SET allocation_status = 'released', updated_at = NOW()
    FROM public.rental_items ri
    JOIN public.rentals r ON r.id = ri.rental_id
    WHERE rua.rental_item_id = ri.id
      AND r.rental_order_id = p_rental_order_id
      AND rua.allocation_status IN ('held', 'confirmed');

    -- 7. Bebaskan tugas kru/operator jika ada
    UPDATE public.rental_crew_assignments rca
    SET assignment_status = 'released', updated_at = NOW()
    FROM public.rentals r
    WHERE rca.rental_id = r.id
      AND r.rental_order_id = p_rental_order_id
      AND rca.assignment_status IN ('assigned', 'on_duty');

    -- 8. Ubah status seluruh sub-rental menjadi 'no_show'
    UPDATE public.rentals
    SET status = 'no_show', updated_at = NOW()
    WHERE rental_order_id = p_rental_order_id
      AND status IN ('pending_payment', 'confirmed');

    -- 9. Ubah payment_status menjadi 'forfeited' (DP Hangus) & balance_due menjadi 0
    UPDATE public.rental_orders
    SET payment_status = 'forfeited',
        balance_due = 0,
        updated_at = NOW()
    WHERE id = p_rental_order_id;
END;
$$;
SQL);

        // 5. fn_validate_crew_owner_authority(): tutup celah NULL pada assigned_by_owner_id & payout_approved_by_owner_id
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_validate_crew_owner_authority()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_role VARCHAR(20);
BEGIN
    -- 1. Wajib ada assigned_by_owner_id dan harus ber-role 'owner' (tidak boleh NULL)
    IF NEW.assigned_by_owner_id IS NULL THEN
        RAISE EXCEPTION 'Akses Ditolak: Penugasan kru wajib mencantumkan ID pengguna dengan role "owner" (assigned_by_owner_id tidak boleh NULL).';
    END IF;

    SELECT role INTO v_role FROM public.users WHERE id = NEW.assigned_by_owner_id;
    IF v_role IS NULL OR v_role <> 'owner' THEN
        RAISE EXCEPTION 'Akses Ditolak: Hanya pengguna dengan role "owner" yang berhak menugaskan kru dan menentukan rate honorarium.';
    END IF;

    -- 2. Jika payout_status = 'paid' atau payout_approved_by_owner_id diisi, wajib validasi role 'owner'
    IF NEW.payout_status = 'paid' OR NEW.payout_approved_by_owner_id IS NOT NULL THEN
        IF NEW.payout_approved_by_owner_id IS NULL THEN
            RAISE EXCEPTION 'Akses Ditolak: Pencairan honorarium (paid) wajib disetujui oleh pengguna dengan role "owner" (payout_approved_by_owner_id tidak boleh NULL).';
        END IF;

        SELECT role INTO v_role FROM public.users WHERE id = NEW.payout_approved_by_owner_id;
        IF v_role IS NULL OR v_role <> 'owner' THEN
            RAISE EXCEPTION 'Akses Ditolak: Hanya pengguna dengan role "owner" yang berhak menyetujui dan memverifikasi pencairan honorarium kru.';
        END IF;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS trg_validate_crew_owner_authority ON public.rental_crew_assignments;
CREATE TRIGGER trg_validate_crew_owner_authority
    BEFORE INSERT OR UPDATE OF assigned_by_owner_id, payout_approved_by_owner_id, payout_status, agreed_crew_honorarium
    ON public.rental_crew_assignments
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_validate_crew_owner_authority();
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Kembalikan trigger ke cakupan kolom sebelumnya
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS trg_validate_crew_owner_authority ON public.rental_crew_assignments;
CREATE TRIGGER trg_validate_crew_owner_authority
    BEFORE INSERT OR UPDATE OF assigned_by_owner_id, payout_approved_by_owner_id
    ON public.rental_crew_assignments
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_validate_crew_owner_authority();
SQL);
    }
};
