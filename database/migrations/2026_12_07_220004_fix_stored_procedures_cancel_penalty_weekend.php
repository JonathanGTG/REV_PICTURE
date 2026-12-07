<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tahap 6: Perbaiki 3 stored procedure:
     * 1. sp_cancel_rental_order: reset balance_due = 0, status forfeited bila DP hangus, lepas rental_collaterals.
     * 2. sp_apply_daily_overdue_penalties: ikutkan partial_return & catat activity_logs dengan p_admin_id.
     * 3. sp_add_weekend_compensation_to_claim: hitung jumlah minggu dinamis + cegah double-call.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. sp_cancel_rental_order
CREATE OR REPLACE PROCEDURE public.sp_cancel_rental_order(
    IN p_rental_order_id bigint,
    IN p_actor_user_id bigint,
    IN p_cancellation_type character varying DEFAULT 'customer_cancel'::character varying,
    IN p_reason text DEFAULT 'Dibatalkan oleh pelanggan'::text
)
 LANGUAGE plpgsql
 SECURITY DEFINER
 SET search_path TO 'public'
AS $procedure$
DECLARE
    v_is_internal     BOOLEAN := FALSE;
    v_calc            RECORD;
    v_active_count    INT;
    v_order_code      VARCHAR(40);
    v_customer_id     BIGINT;
    v_actor_role      VARCHAR(20);
    v_session_uid     BIGINT;
BEGIN
    v_session_uid := NULLIF(current_setting('app.current_user_id', true), '')::bigint;

    -- 1. Validasi keberadaan & kunci baris order
    SELECT order_code, customer_id
    INTO v_order_code, v_customer_id
    FROM public.rental_orders
    WHERE id = p_rental_order_id
    FOR UPDATE;

    IF v_order_code IS NULL THEN
        RAISE EXCEPTION 'Order rental dengan ID % tidak ditemukan.', p_rental_order_id;
    END IF;

    -- 2. Validasi otorisasi pemanggil
    SELECT role INTO v_actor_role FROM public.users WHERE id = COALESCE(v_session_uid, p_actor_user_id);

    IF v_actor_role = 'customer' THEN
        IF v_customer_id IS DISTINCT FROM COALESCE(v_session_uid, p_actor_user_id) THEN
            RAISE EXCEPTION 'Akses Ditolak: Pelanggan hanya dapat membatalkan pesanan miliknya sendiri.';
        END IF;
        IF p_cancellation_type <> 'customer_cancel' THEN
            RAISE EXCEPTION 'Akses Ditolak: Pelanggan tidak berhak memilih tipe pembatalan %.', p_cancellation_type;
        END IF;
    ELSIF v_actor_role NOT IN ('admin', 'owner') THEN
        RAISE EXCEPTION 'Akses Ditolak: Role % tidak berhak membatalkan pesanan.', COALESCE(v_actor_role, 'unknown');
    END IF;

    -- 3. Validasi apakah order sudah serah terima / aktif
    SELECT COUNT(*) INTO v_active_count
    FROM public.rentals
    WHERE rental_order_id = p_rental_order_id
      AND status IN ('active_rented', 'partial_return', 'completed');

    IF v_active_count > 0 THEN
        RAISE EXCEPTION 'Pembatalan ditolak: Barang rental sudah diambil/berstatus aktif atau selesai.';
    END IF;

    IF p_cancellation_type = 'store_internal_incident' THEN
        v_is_internal := TRUE;
    END IF;

    -- 4. Kalkulasi denda dan refund menggunakan function stabil
    SELECT * INTO v_calc FROM public.fn_calculate_cancellation_fee(p_rental_order_id, NOW(), v_is_internal);

    -- 5. Catat riwayat pembatalan di rental_cancellations
    INSERT INTO public.rental_cancellations (
        rental_order_id, cancellation_type, cancelled_at,
        days_before_start, fee_percentage, fee_amount, refund_amount,
        reason, processed_by_admin_id
    ) VALUES (
        p_rental_order_id, p_cancellation_type, NOW(),
        COALESCE(v_calc.days_before, 0),
        COALESCE(v_calc.fee_percentage, 0),
        COALESCE(v_calc.fee_amount, 0),
        COALESCE(v_calc.refund_amount, 0),
        p_reason,
        p_actor_user_id
    );

    -- 6. Bebaskan unit fisik yang di-hold / confirmed
    UPDATE public.rental_unit_allocations rua
    SET allocation_status = 'released', updated_at = NOW()
    FROM public.rental_items ri
    JOIN public.rentals r ON r.id = ri.rental_id
    WHERE rua.rental_item_id = ri.id
      AND r.rental_order_id = p_rental_order_id
      AND rua.allocation_status IN ('held', 'confirmed');

    -- 7. Bebaskan tugas kru/operator
    UPDATE public.rental_crew_assignments rca
    SET assignment_status = 'released', updated_at = NOW()
    FROM public.rentals r
    WHERE rca.rental_id = r.id
      AND r.rental_order_id = p_rental_order_id
      AND rca.assignment_status IN ('assigned', 'on_duty');

    -- 8. Update status rentals menjadi cancelled
    UPDATE public.rentals
    SET status = 'cancelled', updated_at = NOW()
    WHERE rental_order_id = p_rental_order_id
      AND status IN ('pending_payment', 'confirmed');

    -- 9. Lepaskan dokumen jaminan jika sudah sempat dititipkan di toko (mis. walk-in sebelum pickup)
    UPDATE public.rental_collaterals
    SET status = 'returned',
        returned_at = NOW(),
        handled_by_admin_id = p_actor_user_id
    WHERE rental_order_id = p_rental_order_id
      AND status = 'held_at_store';

    -- 10. Perbarui status pembayaran & reset balance_due = 0
    IF COALESCE(v_calc.refund_amount, 0) > 0 THEN
        INSERT INTO public.payments (
            rental_order_id, payment_type, method, amount,
            status, verified_by_admin_id, paid_at, notes,
            created_at, updated_at
        ) VALUES (
            p_rental_order_id,
            CASE WHEN v_is_internal THEN 'incident_refund' ELSE 'cancellation_refund' END,
            'transfer',
            v_calc.refund_amount,
            'verified',
            p_actor_user_id,
            NOW(),
            CONCAT('Refund pembatalan Order ', v_order_code, ' (Denda: ', v_calc.fee_percentage, '%)'),
            NOW(),
            NOW()
        );

        UPDATE public.rental_orders
        SET payment_status = 'refunded',
            balance_due = 0,
            updated_at = NOW()
        WHERE id = p_rental_order_id;
    ELSIF COALESCE(v_calc.fee_amount, 0) > 0 THEN
        UPDATE public.rental_orders
        SET payment_status = 'forfeited',
            balance_due = 0,
            updated_at = NOW()
        WHERE id = p_rental_order_id;
    ELSE
        UPDATE public.rental_orders
        SET payment_status = 'unpaid',
            balance_due = 0,
            updated_at = NOW()
        WHERE id = p_rental_order_id;
    END IF;

    -- 11. Catat ke audit trail
    INSERT INTO public.activity_logs (
        table_name, record_id, action, new_data, description, performed_by_user_id, created_at
    ) VALUES (
        'rental_orders',
        p_rental_order_id,
        'UPDATE',
        jsonb_build_object(
            'event', 'cancellation',
            'fee_pct', v_calc.fee_percentage,
            'fee_amount', v_calc.fee_amount,
            'refund_amount', v_calc.refund_amount,
            'reason', p_reason
        ),
        CONCAT('Pembatalan Order ', v_order_code, ' berhasil diproses. Biaya batal: Rp ', TO_CHAR(v_calc.fee_amount, 'FM999,999,999'), ', Refund: Rp ', TO_CHAR(v_calc.refund_amount, 'FM999,999,999')),
        p_actor_user_id,
        NOW()
    );

    RAISE NOTICE 'Order % berhasil dibatalkan. Fee: %, Refund: %', v_order_code, v_calc.fee_amount, v_calc.refund_amount;
END;
$procedure$;

-- 2. sp_apply_daily_overdue_penalties: Ikutkan partial_return & catat audit trail dengan p_admin_id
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
        WHERE r.status IN ('active_rented', 'partial_return')
          AND r.due_at < NOW()
        FOR UPDATE OF r SKIP LOCKED
    LOOP
        PERFORM 1 FROM public.rental_orders WHERE id = r_rental.rental_order_id FOR UPDATE;

        SELECT * INTO v_calc FROM public.fn_calculate_late_fee(r_rental.id, NOW());

        IF v_calc.late_fee_amount > r_rental.late_fee_amount THEN
            v_delta := v_calc.late_fee_amount - r_rental.late_fee_amount;

            UPDATE public.rentals
            SET late_fee_amount = v_calc.late_fee_amount,
                total_amount    = subtotal + v_calc.late_fee_amount + damage_fee_amount,
                updated_at      = NOW()
            WHERE id = r_rental.id;

            UPDATE public.rental_orders
            SET total_amount = total_amount + v_delta,
                balance_due  = balance_due + v_delta,
                updated_at   = NOW()
            WHERE id = r_rental.rental_order_id;

            INSERT INTO public.activity_logs (
                table_name, record_id, action, old_data, new_data, description, performed_by_user_id, created_at
            ) VALUES (
                'rentals',
                r_rental.id,
                'UPDATE',
                jsonb_build_object('late_fee_amount', r_rental.late_fee_amount),
                jsonb_build_object('late_fee_amount', v_calc.late_fee_amount, 'delta', v_delta),
                CONCAT('Akumulasi denda keterlambatan otomatis pada Sub-Rental ', r_rental.sub_booking_code, ' (+Rp ', TO_CHAR(v_delta, 'FM999,999,999'), ').'),
                p_admin_id,
                NOW()
            );

            v_updated_count := v_updated_count + 1;
        END IF;
    END LOOP;

    RAISE NOTICE 'Selesai: % sub-rental terlambat berhasil diakumulasikan dendanya.', v_updated_count;
END;
$procedure$;

-- 3. sp_add_weekend_compensation_to_claim: Hitung jumlah minggu dinamis + cegah double-call
CREATE OR REPLACE PROCEDURE public.sp_add_weekend_compensation_to_claim(
    IN p_damage_claim_id bigint,
    IN p_weekend_start date,
    IN p_weekend_end date
)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_product_id       BIGINT;
    v_loan_provided    BOOLEAN;
    v_weeks_count      INT;
    v_comp_amount      NUMERIC(12, 2);
BEGIN
    IF p_weekend_end < p_weekend_start THEN
        RAISE EXCEPTION 'Tanggal akhir kompensasi weekend (%) tidak boleh lebih awal dari tanggal mulai (%).', p_weekend_end, p_weekend_start;
    END IF;

    SELECT pu.product_id, dc.replacement_loan_provided
    INTO v_product_id, v_loan_provided
    FROM public.damage_claims dc
    JOIN public.rental_unit_allocations rua ON rua.id = dc.rental_unit_allocation_id
    JOIN public.product_units pu ON pu.id = rua.product_unit_id
    WHERE dc.id = p_damage_claim_id
    FOR UPDATE OF dc;

    IF v_product_id IS NULL THEN
        RAISE EXCEPTION 'Klaim kerusakan ID % tidak ditemukan.', p_damage_claim_id;
    END IF;

    IF v_loan_provided THEN
        RAISE NOTICE 'Penyewa meminjamkan alat pengganti setara (Pasal 4.6d): Bebas biaya kompensasi weekend.';
        RETURN;
    END IF;

    -- Cegah tagihan ganda untuk periode weekend yang sama pada klaim ini
    IF EXISTS (
        SELECT 1
        FROM public.damage_claim_items
        WHERE damage_claim_id = p_damage_claim_id
          AND charge_type = 'weekend_compensation'
          AND weekend_period_start = p_weekend_start
          AND weekend_period_end = p_weekend_end
    ) THEN
        RAISE EXCEPTION 'Kompensasi weekend periode % s/d % sudah tercatat pada klaim ID %.', p_weekend_start, p_weekend_end, p_damage_claim_id;
    END IF;

    v_weeks_count := GREATEST(1, CEIL(((p_weekend_end - p_weekend_start) + 1)::numeric / 7.0)::int);
    v_comp_amount := public.fn_calculate_weekend_compensation(v_product_id, v_weeks_count);

    INSERT INTO public.damage_claim_items (
        damage_claim_id, charge_type, description,
        weekend_period_start, weekend_period_end, amount, created_at
    )
    VALUES (
        p_damage_claim_id,
        'weekend_compensation',
        CONCAT('Biaya Kompensasi Weekend (3x Tarif 1 Hari x ', v_weeks_count, ' minggu) periode ', p_weekend_start, ' s/d ', p_weekend_end),
        p_weekend_start,
        p_weekend_end,
        v_comp_amount,
        NOW()
    );

    UPDATE public.damage_claims
    SET total_claim_amount = total_claim_amount + v_comp_amount,
        updated_at = NOW()
    WHERE id = p_damage_claim_id;
END;
$procedure$;
SQL);
    }

    public function down(): void
    {
        // Tidak perlu mengembalikan versi procedure sebelum perbaikan
    }
};
