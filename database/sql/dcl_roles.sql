-- ==============================================================================
-- DCL (DATA CONTROL LANGUAGE) & RBAC SYSTEM - REV PICTURE
-- MATA KULIAH: MANAJEMEN SISTEM BASIS DATA (MSBD) - CPMK 063 (POIN 5 RUBRIK)
-- ==============================================================================

-- 1. BERSIHKAN ROLE SEBELUMNYA JIKA SUDAH ADA (IDEMPOTENT)
DO $$
BEGIN
    -- Revoke role assignments
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'user_rev_owner') THEN DROP ROLE user_rev_owner; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'user_rev_admin') THEN DROP ROLE user_rev_admin; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'user_rev_crew') THEN DROP ROLE user_rev_crew; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'user_rev_customer') THEN DROP ROLE user_rev_customer; END IF;

    -- Drop Group Roles
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_owner') THEN DROP ROLE role_rev_owner; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN DROP ROLE role_rev_admin; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_crew') THEN DROP ROLE role_rev_crew; END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_customer') THEN DROP ROLE role_rev_customer; END IF;
END $$;

-- 2. PEMBUATAN 4 GROUP ROLES NATIVE POSTGRESQL (NOLOGIN)
CREATE ROLE role_rev_owner NOLOGIN;
CREATE ROLE role_rev_admin NOLOGIN;
CREATE ROLE role_rev_crew NOLOGIN;
CREATE ROLE role_rev_customer NOLOGIN;

-- Berikan izin akses skema public ke semua role
GRANT USAGE ON SCHEMA public TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer;

-- ==============================================================================
-- 3. KONFIGURASI HAK AKSES PER ROLE (GRANT & REVOKE)
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- A. ROLE: role_rev_owner (PEMILIK USAHA - HAK AKSES PENUH / SUPERVISOR)
-- ------------------------------------------------------------------------------
-- Hak akses penuh pada semua 24 tabel bisnis & operasional
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO role_rev_owner;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO role_rev_owner;
GRANT ALL PRIVILEGES ON ALL FUNCTIONS IN SCHEMA public TO role_rev_owner;
GRANT ALL PRIVILEGES ON ALL PROCEDURES IN SCHEMA public TO role_rev_owner;

-- ------------------------------------------------------------------------------
-- B. ROLE: role_rev_admin (STORE CREW / KASIR OPERASIONAL TOKO)
-- ------------------------------------------------------------------------------
-- B.1. Akses Baca Master Data Katalog & Produk
GRANT SELECT ON 
    categories, 
    products, 
    product_rates, 
    product_inclusions, 
    package_items, 
    product_units, 
    users, 
    customer_profiles 
TO role_rev_admin;

-- B.2. Akses Operasional Transaksi Sewa & Kasir POS (Baca, Tambah, Edit)
GRANT SELECT, INSERT, UPDATE ON 
    rental_orders, 
    rentals, 
    rental_items, 
    rental_unit_allocations, 
    rental_collaterals, 
    unit_handover_checklists, 
    payments, 
    receipts, 
    damage_claims, 
    damage_claim_items, 
    rental_cancellations, 
    rental_crew_assignments
TO role_rev_admin;

-- B.3. Pengajuan Blacklist & Pencatatan Audit
GRANT SELECT, INSERT ON customer_blacklists TO role_rev_admin;
GRANT SELECT, INSERT ON inventory_logs, activity_logs TO role_rev_admin;

-- B.4. Izin Sequence untuk Auto Increment ID
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_rev_admin;

-- B.5. Izin Eksekusi Stored Procedure & Function Tertentu
GRANT EXECUTE ON FUNCTION 
    fn_calculate_late_fee, 
    fn_calculate_cancellation_fee, 
    fn_calculate_weekend_compensation, 
    fn_get_available_units 
TO role_rev_admin;

GRANT EXECUTE ON PROCEDURE 
    sp_release_expired_online_holds, 
    sp_add_weekend_compensation_to_claim 
TO role_rev_admin;

-- B.6. DOKTRIN PENGECUALIAN / PEMBATASAN KAS (REVOKE)
-- Admin/Kasir DILARANG mengakses buku kas pengeluaran & DILARANG mengesahkan blacklist
REVOKE ALL ON financial_transactions FROM role_rev_admin;
REVOKE EXECUTE ON PROCEDURE sp_verify_customer_blacklist FROM role_rev_admin;

-- B.7. Akses View Operasional
GRANT SELECT ON 
    v_daily_operational_schedule, 
    v_active_rentals_monitoring, 
    v_active_rentals_and_collaterals, 
    v_upcoming_rentals_schedule, 
    v_overdue_rentals_penalty, 
    v_catalog_inventory_summary, 
    v_package_details_pricing, 
    v_package_stock_availability, 
    v_product_bundle_composition, 
    v_collateral_vault_status, 
    v_damage_claims_recap, 
    v_customer_rental_reputation, 
    v_crew_assignments_schedule,
    v_equipment_utilization_rate,
    v_product_utilization_ranking,
    v_top_rented_products
TO role_rev_admin;

-- REVOKE View Keuangan Sensitif Owner dari Admin
REVOKE SELECT ON v_owner_monthly_cashflow, v_owner_financial_summary_monthly FROM role_rev_admin;

-- ------------------------------------------------------------------------------
-- C. ROLE: role_rev_crew (KRU LAPANGAN / OPERATOR PRODUKSI)
-- ------------------------------------------------------------------------------
-- C.1. Hanya membaca info peralatan dan jadwal penugasannya
GRANT SELECT ON 
    categories, 
    products, 
    product_units, 
    rentals, 
    rental_items, 
    unit_handover_checklists 
TO role_rev_crew;

GRANT SELECT, UPDATE (confirmation_status) ON rental_crew_assignments TO role_rev_crew;
GRANT SELECT ON v_crew_assignments_schedule TO role_rev_crew;

-- C.2. REVOKE total pada finansial, brankas jaminan, profil penuh, dan blacklist
REVOKE ALL ON 
    financial_transactions, 
    payments, 
    damage_claims, 
    damage_claim_items, 
    rental_collaterals, 
    customer_blacklists, 
    receipts, 
    activity_logs, 
    inventory_logs 
FROM role_rev_crew;

-- ------------------------------------------------------------------------------
-- D. ROLE: role_rev_customer (KONSUMEN / APLIKASI WEB PUBLIK)
-- ------------------------------------------------------------------------------
-- D.1. Akses Baca Katalog Publik
GRANT SELECT ON 
    categories, 
    products, 
    product_rates, 
    product_inclusions, 
    package_items 
TO role_rev_customer;

-- D.2. Akses Pembuatan Booking & Profil Mandiri
GRANT SELECT, INSERT, UPDATE ON customer_profiles TO role_rev_customer;
GRANT SELECT, INSERT ON rental_orders, rentals, rental_items, payments TO role_rev_customer;

-- D.3. Sequence untuk ID
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_rev_customer;

-- D.4. Akses View Publik
GRANT SELECT ON 
    v_catalog_inventory_summary, 
    v_product_bundle_composition, 
    v_package_details_pricing 
TO role_rev_customer;

-- D.5. REVOKE KETAT: Dilarang intip brankas jaminan, pembukuan kas, log audit, atau data toko
REVOKE ALL ON 
    financial_transactions, 
    rental_collaterals, 
    damage_claims, 
    damage_claim_items, 
    customer_blacklists, 
    unit_handover_checklists, 
    inventory_logs, 
    activity_logs, 
    receipts, 
    rental_crew_assignments 
FROM role_rev_customer;

REVOKE SELECT ON 
    v_owner_monthly_cashflow, 
    v_owner_financial_summary_monthly, 
    v_collateral_vault_status, 
    v_damage_claims_recap, 
    v_audit_trail_timeline, 
    v_customer_rental_reputation 
FROM role_rev_customer;


-- ==============================================================================
-- 4. PEMBUATAN USER LOGIN POSTGRESQL (DEMO TESTING RBAC)
-- ==============================================================================
CREATE USER user_rev_owner WITH PASSWORD 'OwnerRev2026!';
CREATE USER user_rev_admin WITH PASSWORD 'AdminRev2026!';
CREATE USER user_rev_crew WITH PASSWORD 'CrewRev2026!';
CREATE USER user_rev_customer WITH PASSWORD 'CustomerRev2026!';

-- Assign users ke group roles masing-masing
GRANT role_rev_owner TO user_rev_owner;
GRANT role_rev_admin TO user_rev_admin;
GRANT role_rev_crew TO user_rev_crew;
GRANT role_rev_customer TO user_rev_customer;

-- ==============================================================================
-- 5. ROW-LEVEL SECURITY (RLS) - PERLINDUNGAN PRIVASI TINGKAT BARIS
-- ==============================================================================
-- Aktifkan RLS pada tabel rental_orders agar customer hanya bisa melihat order miliknya
ALTER TABLE rental_orders ENABLE ROW LEVEL SECURITY;

-- Owner & Admin memiliki akses bypass untuk melihat seluruh baris pesanan
DROP POLICY IF EXISTS p_orders_staff_full_access ON rental_orders;
CREATE POLICY p_orders_staff_full_access ON rental_orders
    FOR ALL
    TO role_rev_owner, role_rev_admin
    USING (true)
    WITH CHECK (true);

-- Customer hanya bisa melihat atau mengelola pesanan dengan session ID miliknya
DROP POLICY IF EXISTS p_orders_customer_isolation ON rental_orders;
CREATE POLICY p_orders_customer_isolation ON rental_orders
    FOR SELECT
    TO role_rev_customer
    USING (
        customer_id = NULLIF(current_setting('app.current_user_id', true), '')::BIGINT
    );

-- Selesai!
