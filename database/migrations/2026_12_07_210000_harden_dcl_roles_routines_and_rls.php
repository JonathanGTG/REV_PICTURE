<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hardening PostgreSQL DCL, Routine EXECUTE Privileges, Column-Level Grants,
     * Expanded Row-Level Security (RLS), and Non-Superuser Runtime Account.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // =====================================================================
        // 1. ROLES & DEDICATED NON-SUPERUSER RUNTIME ACCOUNT (P0 #1, P0 #2)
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
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_crew') THEN
        CREATE ROLE role_rev_crew NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_customer') THEN
        CREATE ROLE role_rev_customer NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_guest') THEN
        CREATE ROLE role_rev_guest NOLOGIN;
    END IF;

    -- Akun runtime khusus aplikasi Laravel: non-superuser, NOINHERIT, NOBYPASSRLS
    -- Aplikasi akan melakukan SET ROLE role_rev_<role> sesuai sesi pengguna yang aktif.
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'app_rev_runtime') THEN
        CREATE ROLE app_rev_runtime
            LOGIN
            PASSWORD 'RevAppRuntime2026!'
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT
            NOBYPASSRLS;
    ELSE
        ALTER ROLE app_rev_runtime
            WITH LOGIN
            NOSUPERUSER
            NOCREATEDB
            NOCREATEROLE
            NOINHERIT
            NOBYPASSRLS;
    END IF;
END
$$;

GRANT role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest TO app_rev_runtime;
GRANT USAGE ON SCHEMA public TO app_rev_runtime, role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;

-- Izinkan app_rev_runtime membaca users saat Laravel SessionGuard menghidrasi Auth::user()
-- sebelum middleware mengubah role ke role_rev_<role>.
GRANT SELECT ON public.users TO app_rev_runtime;
SQL);

        // =====================================================================
        // 2. HARDENING ROUTINES (SECURITY DEFINER & AUTHORIZATION CHECKS)
        // =====================================================================
        DB::unprepared(<<<'SQL'
-- 2a. sp_cancel_rental_order: SECURITY DEFINER + validasi otoritas & kepemilikan customer
CREATE OR REPLACE PROCEDURE public.sp_cancel_rental_order(
    IN p_rental_order_id bigint,
    IN p_actor_user_id bigint,
    IN p_cancellation_type character varying DEFAULT 'customer_cancel'::character varying,
    IN p_reason text DEFAULT 'Dibatalkan oleh pelanggan'::text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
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

    -- 9. Jika ada hak pengembalian dana (refund_amount > 0), catat di payments refund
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

    -- 10. Catat ke audit trail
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

-- 2b. Jadikan housekeeping SP tanpa parameter & trigger sistem internal sebagai SECURITY DEFINER
-- agar tetap berjalan aman tanpa memperluas hak tabel langsung milik admin/crew/customer/guest.
DO $$
DECLARE
    v_stmt TEXT;
    v_stmts TEXT[] := ARRAY[
        'ALTER PROCEDURE public.sp_release_expired_online_holds() SECURITY DEFINER SET search_path = public',
        'ALTER PROCEDURE public.sp_release_no_show_bookings() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_get_available_crews(timestamp with time zone, timestamp with time zone, integer) SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_get_available_units(bigint, timestamp with time zone, timestamp with time zone, integer) SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_auto_post_verified_payment_to_ledger() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_sync_order_payment_stages() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_audit_customer_blacklist() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_audit_financial_transaction() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_audit_rental_status_change() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_audit_unit_condition() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_log_unit_inventory_change() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_validate_and_audit_crew_assignment() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_validate_crew_owner_authority() SECURITY DEFINER SET search_path = public',
        'ALTER FUNCTION public.fn_sync_customer_blacklist_flag() SECURITY DEFINER SET search_path = public'
    ];
BEGIN
    FOREACH v_stmt IN ARRAY v_stmts LOOP
        BEGIN
            EXECUTE v_stmt;
        EXCEPTION
            WHEN undefined_function THEN NULL;
        END;
    END LOOP;
END
$$;
SQL);

        // =====================================================================
        // 3. REVOKE PUBLIC EXECUTE & GRANT EKSPLISIT PER ROLE (P0 #3)
        // =====================================================================
        DB::unprepared(<<<'SQL'
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT p.oid, p.prokind, p.proname, pg_get_function_identity_arguments(p.oid) AS args
        FROM pg_proc p
        JOIN pg_namespace n ON n.oid = p.pronamespace
        WHERE n.nspname = 'public'
          AND (p.proname LIKE 'fn_%' OR p.proname LIKE 'sp_%')
    LOOP
        IF r.prokind = 'p' THEN
            EXECUTE format('REVOKE ALL ON PROCEDURE public.%I(%s) FROM PUBLIC, role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest', r.proname, r.args);
        ELSE
            EXECUTE format('REVOKE ALL ON FUNCTION public.%I(%s) FROM PUBLIC, role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest', r.proname, r.args);
        END IF;
    END LOOP;
END
$$;

DO $$
DECLARE
    v_grant TEXT;
    v_grants TEXT[] := ARRAY[
        'GRANT EXECUTE ON PROCEDURE public.sp_payout_crew_honorarium(bigint, bigint, character varying) TO role_rev_owner',
        'GRANT EXECUTE ON PROCEDURE public.sp_verify_customer_blacklist(bigint, bigint, character varying) TO role_rev_owner',
        'GRANT EXECUTE ON PROCEDURE public.sp_mark_rental_no_show(bigint, bigint, text) TO role_rev_owner, role_rev_admin',
        'GRANT EXECUTE ON PROCEDURE public.sp_add_weekend_compensation_to_claim(bigint, date, date) TO role_rev_owner, role_rev_admin',
        'GRANT EXECUTE ON PROCEDURE public.sp_apply_daily_overdue_penalties(bigint) TO role_rev_owner, role_rev_admin',
        'GRANT EXECUTE ON PROCEDURE public.sp_cancel_rental_order(bigint, bigint, character varying, text) TO role_rev_owner, role_rev_admin, role_rev_customer',
        'GRANT EXECUTE ON PROCEDURE public.sp_release_expired_online_holds() TO role_rev_owner, role_rev_admin, role_rev_customer, role_rev_guest',
        'GRANT EXECUTE ON PROCEDURE public.sp_release_no_show_bookings() TO role_rev_owner, role_rev_admin, role_rev_customer, role_rev_guest',
        'GRANT EXECUTE ON FUNCTION public.fn_calculate_late_fee(bigint, timestamp with time zone) TO role_rev_owner, role_rev_admin',
        'GRANT EXECUTE ON FUNCTION public.fn_calculate_weekend_compensation(bigint, integer) TO role_rev_owner, role_rev_admin',
        'GRANT EXECUTE ON FUNCTION public.fn_calculate_cancellation_fee(bigint, timestamp with time zone, boolean) TO role_rev_owner, role_rev_admin, role_rev_customer',
        'GRANT EXECUTE ON FUNCTION public.fn_is_customer_blacklisted(bigint, character varying, character varying, character varying) TO role_rev_owner, role_rev_admin, role_rev_customer',
        'GRANT EXECUTE ON FUNCTION public.fn_get_available_units(bigint, timestamp with time zone, timestamp with time zone, integer) TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest',
        'GRANT EXECUTE ON FUNCTION public.fn_get_available_crews(timestamp with time zone, timestamp with time zone, integer) TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest'
    ];
BEGIN
    FOREACH v_grant IN ARRAY v_grants LOOP
        BEGIN
            EXECUTE v_grant;
        EXCEPTION
            WHEN undefined_function THEN NULL;
        END;
    END LOOP;
END
$$;
SQL);

        // =====================================================================
        // 4. PERBAIKAN TABLE & COLUMN GRANTS PER ROLE (P0 #4, #5, #6, P1 #8)
        // =====================================================================
        DB::unprepared(<<<'SQL'
-- 4a. OWNER (P1 #8): Cabut TRUNCATE di semua tabel & DELETE di tabel audit/ledger immutable
REVOKE TRUNCATE ON ALL TABLES IN SCHEMA public FROM role_rev_owner;
REVOKE DELETE ON public.financial_transactions, public.activity_logs FROM role_rev_owner;
DO $$
BEGIN
    IF to_regclass('public.v_corporate_client_portfolio') IS NOT NULL THEN
        GRANT SELECT ON public.v_corporate_client_portfolio TO role_rev_owner;
    END IF;
    IF to_regclass('public.v_pending_settlement_rentals') IS NOT NULL THEN
        GRANT SELECT ON public.v_pending_settlement_rentals TO role_rev_owner, role_rev_admin;
    END IF;
    IF to_regclass('public.v_daily_operational_schedule') IS NOT NULL THEN
        GRANT SELECT ON public.v_daily_operational_schedule TO role_rev_crew;
    END IF;
    IF to_regclass('public.v_customer_rental_reputation') IS NOT NULL THEN
        GRANT SELECT ON public.v_customer_rental_reputation TO role_rev_customer;
    END IF;
    IF to_regclass('public.v_package_stock_availability') IS NOT NULL THEN
        GRANT SELECT ON public.v_package_stock_availability TO role_rev_customer, role_rev_guest;
    END IF;
    IF to_regclass('public.v_package_details_pricing') IS NOT NULL THEN
        GRANT SELECT ON public.v_package_details_pricing TO role_rev_guest;
    END IF;
END
$$;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_rev_owner;

-- 4b. ADMIN (P0 #4): Ganti SELECT tabel users menjadi column-level tanpa password & remember_token
REVOKE SELECT ON public.users FROM role_rev_admin;
GRANT SELECT (id, name, email, phone, role, is_active, created_at, updated_at)
    ON public.users TO role_rev_admin;
GRANT UPDATE (name, phone, password, updated_at)
    ON public.users TO role_rev_admin;

-- Lengkapi grant operasional Admin sesuai fitur AdminDashboardController
GRANT INSERT, UPDATE ON public.products, public.product_units, public.package_items, public.product_rates TO role_rev_admin;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_rev_admin;

-- 4c. CREW (P0 #5 & P0 #6): Akses baca order tertugas (via RLS), jadwal harian, dan UPDATE terbatas
GRANT SELECT (id, order_code, channel, customer_profile_id, walkin_customer_name, walkin_customer_phone, payment_status, notes, created_at, updated_at)
    ON public.rental_orders TO role_rev_crew;
GRANT UPDATE (confirmation_status, assignment_status, notes, updated_at)
    ON public.rental_crew_assignments TO role_rev_crew;
GRANT UPDATE (condition_status, notes, updated_at)
    ON public.product_units TO role_rev_crew;
GRANT SELECT (id, name, email, phone, role, is_active, created_at, updated_at)
    ON public.users TO role_rev_crew;
GRANT UPDATE (name, phone, password, updated_at)
    ON public.users TO role_rev_crew;

-- 4d. CUSTOMER: Lengkapi grant yang dibutuhkan checkout, bayar, dan profil (tetap dibatasi RLS)
GRANT SELECT ON public.product_units, public.rental_unit_allocations,
    public.damage_claims, public.damage_claim_items, public.receipts, public.rental_cancellations, public.rental_crew_assignments TO role_rev_customer;
GRANT INSERT ON public.rental_unit_allocations, public.rental_crew_assignments TO role_rev_customer;
GRANT UPDATE ON public.rental_orders, public.rentals TO role_rev_customer;
GRANT UPDATE (print_count) ON public.receipts TO role_rev_customer;
GRANT SELECT (id, name, email, phone, role, is_active, created_at, updated_at)
    ON public.users TO role_rev_customer;
GRANT UPDATE (name, phone, password, updated_at)
    ON public.users TO role_rev_customer;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_rev_customer;

-- 4e. GUEST (pengunjung belum login: katalog, login, registrasi)
GRANT SELECT ON public.categories, public.products, public.product_rates, public.product_inclusions,
    public.package_items, public.product_units, public.rental_unit_allocations TO role_rev_guest;
GRANT SELECT, INSERT ON public.users TO role_rev_guest;
GRANT SELECT, INSERT ON public.customer_profiles TO role_rev_guest;
GRANT USAGE, SELECT ON SEQUENCE public.users_id_seq, public.customer_profiles_id_seq TO role_rev_guest;

-- Pastikan tabel migrations tetap 0 grant untuk semua role runtime (P2 #11)
REVOKE ALL ON public.migrations FROM PUBLIC, app_rev_runtime, role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
SQL);

        // =====================================================================
        // 5. PERLUASAN ROW-LEVEL SECURITY / RLS (P1 #7, P1 #9, P0 #5, P0 #6)
        // =====================================================================
        DB::unprepared(<<<'SQL'
-- 5a. rental_orders: tambahkan policy INSERT/UPDATE customer & SELECT crew (hanya order yang ditugaskan)
DROP POLICY IF EXISTS p_orders_customer_insert ON public.rental_orders;
CREATE POLICY p_orders_customer_insert ON public.rental_orders
    FOR INSERT TO role_rev_customer
    WITH CHECK (customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_orders_customer_update ON public.rental_orders;
CREATE POLICY p_orders_customer_update ON public.rental_orders
    FOR UPDATE TO role_rev_customer
    USING (customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_orders_crew_assigned_select ON public.rental_orders;
CREATE POLICY p_orders_crew_assigned_select ON public.rental_orders
    FOR SELECT TO role_rev_crew
    USING (
        EXISTS (
            SELECT 1
            FROM public.rentals r
            JOIN public.rental_crew_assignments rca ON rca.rental_id = r.id
            WHERE r.rental_order_id = rental_orders.id
              AND rca.crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5b. payments: tambahkan policy INSERT customer (hanya untuk order miliknya)
DROP POLICY IF EXISTS p_payments_customer_insert ON public.payments;
CREATE POLICY p_payments_customer_insert ON public.payments
    FOR INSERT TO role_rev_customer
    WITH CHECK (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = payments.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5c. customer_profiles: tambahkan policy INSERT/UPDATE customer & akses guest saat registrasi
DROP POLICY IF EXISTS p_profiles_customer_insert ON public.customer_profiles;
CREATE POLICY p_profiles_customer_insert ON public.customer_profiles
    FOR INSERT TO role_rev_customer
    WITH CHECK (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_profiles_customer_update ON public.customer_profiles;
CREATE POLICY p_profiles_customer_update ON public.customer_profiles
    FOR UPDATE TO role_rev_customer
    USING (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_profiles_guest_register ON public.customer_profiles;
CREATE POLICY p_profiles_guest_register ON public.customer_profiles
    FOR ALL TO role_rev_guest
    USING (true) WITH CHECK (true);

-- 5d. rentals (P1 #7): Aktifkan RLS agar customer tidak bisa membaca data rental pelanggan lain
ALTER TABLE public.rentals ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rentals_staff_full_access ON public.rentals;
CREATE POLICY p_rentals_staff_full_access ON public.rentals
    TO role_rev_owner, role_rev_admin
    USING (true) WITH CHECK (true);

DROP POLICY IF EXISTS p_rentals_crew_select ON public.rentals;
CREATE POLICY p_rentals_crew_select ON public.rentals
    FOR SELECT TO role_rev_crew
    USING (true);

DROP POLICY IF EXISTS p_rentals_customer_select ON public.rentals;
CREATE POLICY p_rentals_customer_select ON public.rentals
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = rentals.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

DROP POLICY IF EXISTS p_rentals_customer_insert ON public.rentals;
CREATE POLICY p_rentals_customer_insert ON public.rentals
    FOR INSERT TO role_rev_customer
    WITH CHECK (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = rentals.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

DROP POLICY IF EXISTS p_rentals_customer_update ON public.rentals;
CREATE POLICY p_rentals_customer_update ON public.rentals
    FOR UPDATE TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = rentals.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    )
    WITH CHECK (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = rentals.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5e. rental_items (P1 #7): Aktifkan RLS agar customer tidak bisa membaca item sewa pelanggan lain
ALTER TABLE public.rental_items ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rental_items_staff_full_access ON public.rental_items;
CREATE POLICY p_rental_items_staff_full_access ON public.rental_items
    TO role_rev_owner, role_rev_admin
    USING (true) WITH CHECK (true);

DROP POLICY IF EXISTS p_rental_items_crew_select ON public.rental_items;
CREATE POLICY p_rental_items_crew_select ON public.rental_items
    FOR SELECT TO role_rev_crew
    USING (true);

DROP POLICY IF EXISTS p_rental_items_customer_select ON public.rental_items;
CREATE POLICY p_rental_items_customer_select ON public.rental_items
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1
            FROM public.rentals r
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE r.id = rental_items.rental_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

DROP POLICY IF EXISTS p_rental_items_customer_insert ON public.rental_items;
CREATE POLICY p_rental_items_customer_insert ON public.rental_items
    FOR INSERT TO role_rev_customer
    WITH CHECK (
        EXISTS (
            SELECT 1
            FROM public.rentals r
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE r.id = rental_items.rental_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5f. rental_crew_assignments (P0 #6 & P1 #9): Isolasi update penugasan hanya untuk kru ybs
ALTER TABLE public.rental_crew_assignments ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rca_staff_full_access ON public.rental_crew_assignments;
CREATE POLICY p_rca_staff_full_access ON public.rental_crew_assignments
    TO role_rev_owner, role_rev_admin
    USING (true) WITH CHECK (true);

DROP POLICY IF EXISTS p_rca_crew_select ON public.rental_crew_assignments;
CREATE POLICY p_rca_crew_select ON public.rental_crew_assignments
    FOR SELECT TO role_rev_crew
    USING (crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_rca_crew_update_own ON public.rental_crew_assignments;
CREATE POLICY p_rca_crew_update_own ON public.rental_crew_assignments
    FOR UPDATE TO role_rev_crew
    USING (crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_rca_customer_select ON public.rental_crew_assignments;
CREATE POLICY p_rca_customer_select ON public.rental_crew_assignments
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1
            FROM public.rentals r
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE r.id = rental_crew_assignments.rental_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

DROP POLICY IF EXISTS p_rca_customer_insert ON public.rental_crew_assignments;
CREATE POLICY p_rca_customer_insert ON public.rental_crew_assignments
    FOR INSERT TO role_rev_customer
    WITH CHECK (
        EXISTS (
            SELECT 1
            FROM public.rentals r
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE r.id = rental_crew_assignments.rental_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5f2. damage_claims, damage_claim_items, receipts, rental_cancellations: RLS isolasi per customer
ALTER TABLE public.damage_claims ENABLE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS p_damage_claims_staff ON public.damage_claims;
CREATE POLICY p_damage_claims_staff ON public.damage_claims
    TO role_rev_owner, role_rev_admin USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS p_damage_claims_customer_select ON public.damage_claims;
CREATE POLICY p_damage_claims_customer_select ON public.damage_claims
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rentals r
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE r.id = damage_claims.rental_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

ALTER TABLE public.damage_claim_items ENABLE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS p_damage_claim_items_staff ON public.damage_claim_items;
CREATE POLICY p_damage_claim_items_staff ON public.damage_claim_items
    TO role_rev_owner, role_rev_admin USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS p_damage_claim_items_customer_select ON public.damage_claim_items;
CREATE POLICY p_damage_claim_items_customer_select ON public.damage_claim_items
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.damage_claims dc
            JOIN public.rentals r ON r.id = dc.rental_id
            JOIN public.rental_orders ro ON ro.id = r.rental_order_id
            WHERE dc.id = damage_claim_items.damage_claim_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

ALTER TABLE public.receipts ENABLE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS p_receipts_staff ON public.receipts;
CREATE POLICY p_receipts_staff ON public.receipts
    TO role_rev_owner, role_rev_admin USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS p_receipts_customer_select ON public.receipts;
CREATE POLICY p_receipts_customer_select ON public.receipts
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = receipts.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );
DROP POLICY IF EXISTS p_receipts_customer_update ON public.receipts;
CREATE POLICY p_receipts_customer_update ON public.receipts
    FOR UPDATE TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = receipts.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    )
    WITH CHECK (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = receipts.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

ALTER TABLE public.rental_cancellations ENABLE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS p_rental_cancellations_staff ON public.rental_cancellations;
CREATE POLICY p_rental_cancellations_staff ON public.rental_cancellations
    TO role_rev_owner, role_rev_admin USING (true) WITH CHECK (true);
DROP POLICY IF EXISTS p_rental_cancellations_customer_select ON public.rental_cancellations;
CREATE POLICY p_rental_cancellations_customer_select ON public.rental_cancellations
    FOR SELECT TO role_rev_customer
    USING (
        EXISTS (
            SELECT 1 FROM public.rental_orders ro
            WHERE ro.id = rental_cancellations.rental_order_id
              AND ro.customer_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
        )
    );

-- 5g. users: RLS agar customer & crew hanya dapat melihat/mengubah baris profilnya sendiri,
-- admin dapat melihat semua user (tanpa kolom password) dan hanya mengubah profilnya sendiri.
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_users_owner_all ON public.users;
CREATE POLICY p_users_owner_all ON public.users
    TO role_rev_owner
    USING (true) WITH CHECK (true);

DROP POLICY IF EXISTS p_users_runtime_auth_select ON public.users;
CREATE POLICY p_users_runtime_auth_select ON public.users
    FOR SELECT TO app_rev_runtime
    USING (true);

DROP POLICY IF EXISTS p_users_guest_auth ON public.users;
CREATE POLICY p_users_guest_auth ON public.users
    FOR ALL TO role_rev_guest
    USING (true) WITH CHECK (true);

DROP POLICY IF EXISTS p_users_admin_select ON public.users;
CREATE POLICY p_users_admin_select ON public.users
    FOR SELECT TO role_rev_admin
    USING (true);

DROP POLICY IF EXISTS p_users_admin_update_self ON public.users;
CREATE POLICY p_users_admin_update_self ON public.users
    FOR UPDATE TO role_rev_admin
    USING (id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_users_self_access ON public.users;
CREATE POLICY p_users_self_access ON public.users
    FOR SELECT TO role_rev_customer, role_rev_crew
    USING (id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS p_users_self_update ON public.users;
CREATE POLICY p_users_self_update ON public.users
    FOR UPDATE TO role_rev_customer, role_rev_crew
    USING (id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- Rollback RLS tambahan
DROP POLICY IF EXISTS p_users_self_update ON public.users;
DROP POLICY IF EXISTS p_users_self_access ON public.users;
DROP POLICY IF EXISTS p_users_admin_update_self ON public.users;
DROP POLICY IF EXISTS p_users_admin_select ON public.users;
DROP POLICY IF EXISTS p_users_guest_auth ON public.users;
DROP POLICY IF EXISTS p_users_runtime_auth_select ON public.users;
DROP POLICY IF EXISTS p_users_owner_all ON public.users;
ALTER TABLE public.users DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rental_cancellations_customer_select ON public.rental_cancellations;
DROP POLICY IF EXISTS p_rental_cancellations_staff ON public.rental_cancellations;
ALTER TABLE public.rental_cancellations DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_receipts_customer_update ON public.receipts;
DROP POLICY IF EXISTS p_receipts_customer_select ON public.receipts;
DROP POLICY IF EXISTS p_receipts_staff ON public.receipts;
ALTER TABLE public.receipts DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_damage_claim_items_customer_select ON public.damage_claim_items;
DROP POLICY IF EXISTS p_damage_claim_items_staff ON public.damage_claim_items;
ALTER TABLE public.damage_claim_items DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_damage_claims_customer_select ON public.damage_claims;
DROP POLICY IF EXISTS p_damage_claims_staff ON public.damage_claims;
ALTER TABLE public.damage_claims DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rca_customer_select ON public.rental_crew_assignments;
DROP POLICY IF EXISTS p_rca_customer_insert ON public.rental_crew_assignments;
DROP POLICY IF EXISTS p_rca_crew_update_own ON public.rental_crew_assignments;
DROP POLICY IF EXISTS p_rca_crew_select ON public.rental_crew_assignments;
DROP POLICY IF EXISTS p_rca_staff_full_access ON public.rental_crew_assignments;
ALTER TABLE public.rental_crew_assignments DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rental_items_customer_insert ON public.rental_items;
DROP POLICY IF EXISTS p_rental_items_customer_select ON public.rental_items;
DROP POLICY IF EXISTS p_rental_items_crew_select ON public.rental_items;
DROP POLICY IF EXISTS p_rental_items_staff_full_access ON public.rental_items;
ALTER TABLE public.rental_items DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_rentals_customer_update ON public.rentals;
DROP POLICY IF EXISTS p_rentals_customer_insert ON public.rentals;
DROP POLICY IF EXISTS p_rentals_customer_select ON public.rentals;
DROP POLICY IF EXISTS p_rentals_crew_select ON public.rentals;
DROP POLICY IF EXISTS p_rentals_staff_full_access ON public.rentals;
ALTER TABLE public.rentals DISABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS p_profiles_guest_register ON public.customer_profiles;
DROP POLICY IF EXISTS p_profiles_customer_update ON public.customer_profiles;
DROP POLICY IF EXISTS p_profiles_customer_insert ON public.customer_profiles;
DROP POLICY IF EXISTS p_payments_customer_insert ON public.payments;
DROP POLICY IF EXISTS p_orders_crew_assigned_select ON public.rental_orders;
DROP POLICY IF EXISTS p_orders_customer_update ON public.rental_orders;
DROP POLICY IF EXISTS p_orders_customer_insert ON public.rental_orders;
SQL);
    }
};
