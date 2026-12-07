<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hardening PostgreSQL Concurrency (FOR UPDATE), Business-Rule Triggers,
     * Targeted Indexes, and Row-Level Security (RLS) Policies.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // =====================================================================
        // 2.1. CONCURRENCY LOCKS (FOR UPDATE) & BUG FIXES
        // =====================================================================
        DB::unprepared(<<<'SQL'
-- 1. fn_sync_order_payment_stages(): Kunci baris induk rental_orders (FOR UPDATE)
CREATE OR REPLACE FUNCTION public.fn_sync_order_payment_stages()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_total_paid     NUMERIC(12, 2);
    v_order_total    NUMERIC(12, 2);
    v_required_dp    NUMERIC(12, 2);
    v_new_status     VARCHAR(20);
BEGIN
    -- Abaikan pembayaran non-pokok sewa (denda terlambat, klaim kerusakan, refund)
    IF NEW.payment_type NOT IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment') THEN
        RETURN NEW;
    END IF;

    SELECT total_amount, dp_amount_required
    INTO v_order_total, v_required_dp
    FROM public.rental_orders
    WHERE id = NEW.rental_order_id
    FOR UPDATE;

    -- Hitung total pembayaran pokok sewa berstatus verified untuk order ini
    SELECT COALESCE(SUM(amount), 0) INTO v_total_paid
    FROM public.payments
    WHERE rental_order_id = NEW.rental_order_id
      AND status = 'verified'
      AND payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment');

    IF v_total_paid >= v_order_total AND v_order_total > 0 THEN
        v_new_status := 'fully_paid';
    ELSIF v_total_paid >= v_required_dp AND v_required_dp > 0 THEN
        v_new_status := 'dp_paid';
    ELSE
        v_new_status := 'unpaid';
    END IF;

    UPDATE public.rental_orders
    SET dp_paid_amount = LEAST(v_total_paid, CASE WHEN v_required_dp > 0 THEN v_required_dp ELSE v_order_total END),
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

-- 2. sp_apply_daily_overdue_penalties(): FOR UPDATE OF r SKIP LOCKED, parent lock, & damage_fee_amount fix
CREATE OR REPLACE PROCEDURE public.sp_apply_daily_overdue_penalties(IN p_admin_id bigint DEFAULT 1)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    r_rental RECORD;
    v_calc RECORD;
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
            -- Update late fee di tabel rentals (sertakan damage_fee_amount agar tidak tertimpa)
            UPDATE public.rentals
            SET late_fee_amount = v_calc.late_fee_amount,
                total_amount    = subtotal + v_calc.late_fee_amount + damage_fee_amount,
                updated_at      = NOW()
            WHERE id = r_rental.id;

            -- Sinkronisasi balance_due di rental_orders
            UPDATE public.rental_orders
            SET balance_due = balance_due + (v_calc.late_fee_amount - r_rental.late_fee_amount),
                updated_at  = NOW()
            WHERE id = r_rental.rental_order_id;

            v_updated_count := v_updated_count + 1;
        END IF;
    END LOOP;

    RAISE NOTICE 'Selesai: % sub-rental terlambat berhasil diakumulasikan dendanya.', v_updated_count;
END;
$procedure$;

-- 3. sp_payout_crew_honorarium(): FOR UPDATE OF a cegah double payout
CREATE OR REPLACE PROCEDURE public.sp_payout_crew_honorarium(
    IN p_assignment_id bigint,
    IN p_owner_id bigint,
    IN p_payment_method character varying DEFAULT 'transfer'::character varying
)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_owner_role VARCHAR(20);
    v_amount NUMERIC(12, 2);
    v_crew_name VARCHAR(150);
    v_rental_id BIGINT;
    v_status VARCHAR(20);
    v_tx_id BIGINT;
BEGIN
    -- 1. Validasi Ketat: Hanya Role Owner yang Berhak Mencairkan Dana
    SELECT role INTO v_owner_role FROM public.users WHERE id = p_owner_id;
    IF v_owner_role IS NULL OR v_owner_role <> 'owner' THEN
        RAISE EXCEPTION 'Akses Ditolak: User ID % bukan Owner. Hanya Owner yang memiliki hak otorisasi pengeluaran kas kru.', p_owner_id;
    END IF;

    -- 2. Ambil & kunci baris penugasan kru (FOR UPDATE OF a)
    SELECT a.agreed_crew_honorarium, u.name, a.rental_id, a.payout_status
    INTO v_amount, v_crew_name, v_rental_id, v_status
    FROM public.rental_crew_assignments a
    JOIN public.users u ON u.id = a.crew_user_id
    WHERE a.id = p_assignment_id
    FOR UPDATE OF a;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Data penugasan kru ID #% tidak ditemukan.', p_assignment_id;
    END IF;

    IF v_status = 'paid' THEN
        RAISE EXCEPTION 'Honorarium untuk kru % pada penugasan ini sudah dibayarkan (lunas).', v_crew_name;
    END IF;

    IF v_amount <= 0 THEN
        RAISE EXCEPTION 'Nominal honorarium masih Rp 0. Owner harus menyepakati nominal honor terlebih dahulu sebelum pencairan.';
    END IF;

    -- 3. Catat transaksi pengeluaran (expense) secara atomik di buku kas utama
    INSERT INTO public.financial_transactions (
        type,
        category,
        reference_type,
        reference_id,
        amount,
        description,
        transaction_date,
        recorded_by_user_id
    ) VALUES (
        'expense',
        'crew_honorarium',
        'rental_crew_assignments',
        p_assignment_id,
        v_amount,
        'Pencairan honorarium kru freelance (' || v_crew_name || ') untuk rental ID #' || v_rental_id || ' via ' || UPPER(p_payment_method),
        NOW(),
        p_owner_id
    ) RETURNING id INTO v_tx_id;

    -- 4. Mutasi status di rental_crew_assignments
    UPDATE public.rental_crew_assignments
    SET payout_status = 'paid',
        payout_approved_by_owner_id = p_owner_id,
        payout_date = NOW(),
        payout_financial_tx_id = v_tx_id,
        updated_at = NOW()
    WHERE id = p_assignment_id;
END;
$procedure$;

-- 4. sp_cancel_rental_order(): FOR UPDATE saat membaca order_code
CREATE OR REPLACE PROCEDURE public.sp_cancel_rental_order(
    IN p_rental_order_id bigint,
    IN p_actor_user_id bigint,
    IN p_cancellation_type character varying DEFAULT 'customer_cancel'::character varying,
    IN p_reason text DEFAULT 'Dibatalkan oleh pelanggan'::text
)
 LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_is_internal BOOLEAN := FALSE;
    v_calc RECORD;
    v_active_count INT;
    v_paid_total NUMERIC(12, 2);
    v_order_code VARCHAR(40);
BEGIN
    -- 1. Validasi keberadaan & kunci baris order
    SELECT order_code INTO v_order_code
    FROM public.rental_orders
    WHERE id = p_rental_order_id
    FOR UPDATE;

    IF v_order_code IS NULL THEN
        RAISE EXCEPTION 'Order rental dengan ID % tidak ditemukan.', p_rental_order_id;
    END IF;

    -- 2. Validasi apakah order sudah serah terima / aktif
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

    -- 3. Kalkulasi denda dan refund menggunakan function stabil
    SELECT * INTO v_calc FROM public.fn_calculate_cancellation_fee(p_rental_order_id, NOW(), v_is_internal);

    -- 4. Catat riwayat pembatalan di rental_cancellations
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

    -- 5. Bebaskan unit fisik yang di-hold / confirmed
    UPDATE public.rental_unit_allocations rua
    SET allocation_status = 'released', updated_at = NOW()
    FROM public.rental_items ri
    JOIN public.rentals r ON r.id = ri.rental_id
    WHERE rua.rental_item_id = ri.id
      AND r.rental_order_id = p_rental_order_id
      AND rua.allocation_status IN ('held', 'confirmed');

    -- 6. Bebaskan tugas kru/operator
    UPDATE public.rental_crew_assignments rca
    SET assignment_status = 'released', updated_at = NOW()
    FROM public.rentals r
    WHERE rca.rental_id = r.id
      AND r.rental_order_id = p_rental_order_id
      AND rca.assignment_status IN ('assigned', 'on_duty');

    -- 7. Update status rentals menjadi cancelled
    UPDATE public.rentals
    SET status = 'cancelled', updated_at = NOW()
    WHERE rental_order_id = p_rental_order_id
      AND status IN ('pending_payment', 'confirmed');

    -- 8. Jika ada hak pengembalian dana (refund_amount > 0), catat di payments refund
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
        SET payment_status = 'refunded', updated_at = NOW()
        WHERE id = p_rental_order_id;
    ELSE
        UPDATE public.rental_orders
        SET payment_status = 'unpaid', updated_at = NOW()
        WHERE id = p_rental_order_id;
    END IF;

    -- 9. Catat ke audit trail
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
SQL);

        // =====================================================================
        // 2.2. MISSING BUSINESS-RULE FUNCTION & TRIGGERS
        // =====================================================================
        DB::unprepared(<<<'SQL'
-- 1. Function fn_is_customer_blacklisted()
CREATE OR REPLACE FUNCTION public.fn_is_customer_blacklisted(
    p_profile_id bigint,
    p_nik character varying,
    p_phone character varying,
    p_instagram character varying
)
 RETURNS boolean
 LANGUAGE plpgsql
 STABLE
 SECURITY DEFINER
 SET search_path = public
AS $function$
DECLARE
    v_clean_nik   VARCHAR(32)  := NULLIF(TRIM(p_nik), '');
    v_clean_phone VARCHAR(30)  := NULLIF(TRIM(p_phone), '');
    v_clean_ig    VARCHAR(100) := NULLIF(LOWER(LTRIM(TRIM(p_instagram), '@')), '');
BEGIN
    IF p_profile_id IS NOT NULL AND EXISTS (
        SELECT 1
        FROM public.customer_profiles cp
        WHERE cp.id = p_profile_id
          AND cp.is_blacklisted = TRUE
    ) THEN
        RETURN TRUE;
    END IF;

    RETURN EXISTS (
        SELECT 1
        FROM public.customer_blacklists cb
        WHERE cb.status = 'approved'
          AND cb.resolved_at IS NULL
          AND (
              (p_profile_id IS NOT NULL AND cb.customer_profile_id = p_profile_id)
              OR (v_clean_nik IS NOT NULL AND TRIM(cb.identifier_nik) = v_clean_nik)
              OR (v_clean_phone IS NOT NULL AND TRIM(cb.identifier_phone) = v_clean_phone)
              OR (v_clean_ig IS NOT NULL AND LOWER(LTRIM(TRIM(cb.identifier_instagram), '@')) = v_clean_ig)
          )
    );
END;
$function$;

-- 2. Trigger trg_block_blacklisted_order (BEFORE INSERT ON public.rental_orders)
CREATE OR REPLACE FUNCTION public.fn_block_blacklisted_order()
 RETURNS trigger
 LANGUAGE plpgsql
 SECURITY DEFINER
 SET search_path = public
AS $function$
DECLARE
    v_profile_nik   VARCHAR(32);
    v_profile_phone VARCHAR(30);
    v_profile_ig    VARCHAR(100);
BEGIN
    IF NEW.customer_profile_id IS NOT NULL THEN
        SELECT nik, phone_whatsapp, instagram_handle
        INTO v_profile_nik, v_profile_phone, v_profile_ig
        FROM public.customer_profiles
        WHERE id = NEW.customer_profile_id;
    END IF;

    IF public.fn_is_customer_blacklisted(
        NEW.customer_profile_id,
        v_profile_nik,
        v_profile_phone,
        v_profile_ig
    ) OR (
        (NEW.walkin_customer_phone IS NOT NULL OR NEW.walkin_instagram IS NOT NULL)
        AND public.fn_is_customer_blacklisted(
            NULL,
            NULL,
            NEW.walkin_customer_phone,
            NEW.walkin_instagram
        )
    ) THEN
        RAISE EXCEPTION 'Pesanan ditolak: Pelanggan terdaftar dalam daftar hitam (Blacklist) aktif.';
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS trg_block_blacklisted_order ON public.rental_orders;
CREATE TRIGGER trg_block_blacklisted_order
    BEFORE INSERT ON public.rental_orders
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_block_blacklisted_order();

-- 3. Trigger trg_prevent_financial_tx_mutation (BEFORE UPDATE OR DELETE ON public.financial_transactions)
CREATE OR REPLACE FUNCTION public.fn_prevent_financial_tx_mutation()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
BEGIN
    RAISE EXCEPTION 'Integritas Kas Ditolak: Catatan transaksi keuangan bersifat immutable (tidak dapat diubah/dihapus). Gunakan transaksi penyesuaian/jurnal balik.';
END;
$function$;

DROP TRIGGER IF EXISTS trg_prevent_financial_tx_mutation ON public.financial_transactions;
CREATE TRIGGER trg_prevent_financial_tx_mutation
    BEFORE UPDATE OR DELETE ON public.financial_transactions
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_prevent_financial_tx_mutation();
SQL);

        // =====================================================================
        // 2.3. ADDITIONAL INDEXES
        // =====================================================================
        DB::unprepared(<<<'SQL'
CREATE INDEX IF NOT EXISTS idx_rental_orders_hold_expires
    ON public.rental_orders (hold_expires_at)
    WHERE channel = 'online' AND payment_status = 'unpaid' AND hold_expires_at IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_rental_orders_customer_profile_id
    ON public.rental_orders (customer_profile_id);

CREATE INDEX IF NOT EXISTS idx_payments_rental_id
    ON public.payments (rental_id)
    WHERE rental_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_payments_damage_claim_id
    ON public.payments (damage_claim_id)
    WHERE damage_claim_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_customer_blacklists_profile_id
    ON public.customer_blacklists (customer_profile_id);
SQL);

        // =====================================================================
        // 2.4. EXPAND ROW-LEVEL SECURITY (RLS)
        // =====================================================================
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_owner') THEN
        CREATE ROLE role_rev_owner NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
        CREATE ROLE role_rev_admin NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_customer') THEN
        CREATE ROLE role_rev_customer NOLOGIN;
    END IF;
END
$$;

ALTER TABLE public.customer_profiles ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_profiles_customer_isolation ON public.customer_profiles;
CREATE POLICY p_profiles_customer_isolation ON public.customer_profiles
    FOR SELECT TO role_rev_customer
    USING (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_profiles_staff_full_access ON public.customer_profiles;
CREATE POLICY p_profiles_staff_full_access ON public.customer_profiles
    TO role_rev_owner, role_rev_admin
    USING (true) WITH CHECK (true);

ALTER TABLE public.payments ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_payments_customer_isolation ON public.payments;
CREATE POLICY p_payments_customer_isolation ON public.payments
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = payments.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

DROP POLICY IF EXISTS p_payments_staff_full_access ON public.payments;
CREATE POLICY p_payments_staff_full_access ON public.payments
    TO role_rev_owner, role_rev_admin
    USING (true) WITH CHECK (true);
SQL);
    }

    /**
     * Rollback hardening policies, indexes, triggers, and functions cleanly.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. Rollback RLS Policies on payments & customer_profiles
DROP POLICY IF EXISTS p_payments_staff_full_access ON public.payments;
DROP POLICY IF EXISTS p_payments_customer_isolation ON public.payments;
ALTER TABLE public.payments DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_profiles_staff_full_access ON public.customer_profiles;
DROP POLICY IF EXISTS p_profiles_customer_isolation ON public.customer_profiles;
ALTER TABLE public.customer_profiles DISABLE ROW LEVEL SECURITY;

-- 2. Drop Additional Indexes
DROP INDEX IF EXISTS public.idx_customer_blacklists_profile_id;
DROP INDEX IF EXISTS public.idx_payments_damage_claim_id;
DROP INDEX IF EXISTS public.idx_payments_rental_id;
DROP INDEX IF EXISTS public.idx_rental_orders_customer_profile_id;
DROP INDEX IF EXISTS public.idx_rental_orders_hold_expires;

-- 3. Drop New Triggers & Functions
DROP TRIGGER IF EXISTS trg_prevent_financial_tx_mutation ON public.financial_transactions;
DROP FUNCTION IF EXISTS public.fn_prevent_financial_tx_mutation();

DROP TRIGGER IF EXISTS trg_block_blacklisted_order ON public.rental_orders;
DROP FUNCTION IF EXISTS public.fn_block_blacklisted_order();
DROP FUNCTION IF EXISTS public.fn_is_customer_blacklisted(bigint, character varying, character varying, character varying);
SQL);
    }
};
