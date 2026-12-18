<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Lengkapi seluruh table, view, dan sequence GRANT pada database PostgreSQL baru
     * untuk role_rev_customer, role_rev_crew, role_rev_admin, dan role_rev_owner
     * agar seluruh halaman (Keranjang, Checkout, Pesanan Saya, Profil, Admin, Owner, Crew) berjalan tanpa 42501.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. Sequence access untuk semua role terautentikasi
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public
    TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer;

-- 2. role_rev_customer (tetap terisolasi per baris oleh Row-Level Security / RLS)
GRANT SELECT, INSERT ON TABLE
    public.customer_profiles,
    public.rental_orders,
    public.rentals,
    public.rental_items,
    public.payments
TO role_rev_customer;

GRANT SELECT ON TABLE
    public.customer_blacklists,
    public.rental_collaterals,
    public.unit_handover_checklists
TO role_rev_customer;

-- 3. role_rev_crew (tetap terisolasi oleh RLS untuk tugas miliknya)
GRANT SELECT ON TABLE
    public.rentals,
    public.rental_items,
    public.rental_crew_assignments,
    public.unit_handover_checklists
TO role_rev_crew;

GRANT INSERT, UPDATE ON TABLE
    public.unit_handover_checklists
TO role_rev_crew;

-- 4. role_rev_admin (operasional penuh kasir, serah terima, pengembalian, blacklist proposal, cetak)
GRANT SELECT, INSERT, UPDATE ON TABLE
    public.categories,
    public.products,
    public.product_rates,
    public.product_inclusions,
    public.package_items,
    public.product_units,
    public.customer_profiles,
    public.customer_blacklists,
    public.rental_orders,
    public.rental_collaterals,
    public.rentals,
    public.rental_items,
    public.rental_unit_allocations,
    public.rental_crew_assignments,
    public.unit_handover_checklists,
    public.rental_cancellations,
    public.damage_claims,
    public.damage_claim_items,
    public.payments,
    public.receipts
TO role_rev_admin;

GRANT DELETE ON TABLE
    public.package_items,
    public.product_inclusions
TO role_rev_admin;

GRANT SELECT, INSERT ON TABLE
    public.financial_transactions,
    public.activity_logs,
    public.inventory_logs
TO role_rev_admin;

-- 5. role_rev_owner (akses penuh eksekutif, tetap tanpa TRUNCATE dan tanpa DELETE ledger/audit)
GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
    public.users,
    public.categories,
    public.products,
    public.product_rates,
    public.product_inclusions,
    public.package_items,
    public.product_units,
    public.customer_profiles,
    public.customer_blacklists,
    public.rental_orders,
    public.rental_collaterals,
    public.rentals,
    public.rental_items,
    public.rental_unit_allocations,
    public.rental_crew_assignments,
    public.unit_handover_checklists,
    public.rental_cancellations,
    public.damage_claims,
    public.damage_claim_items,
    public.payments,
    public.receipts,
    public.inventory_logs
TO role_rev_owner;

GRANT SELECT, INSERT, UPDATE ON TABLE
    public.financial_transactions,
    public.activity_logs
TO role_rev_owner;

-- 6. Grant SELECT untuk seluruh Views yang tersedia sesuai otorisasi role
DO $$
DECLARE
    v_name TEXT;
    v_staff_views TEXT[] := ARRAY[
        'v_audit_trail_timeline',
        'v_cancellation_recap',
        'v_collateral_vault_status',
        'v_corporate_client_portfolio',
        'v_crew_assignments_schedule',
        'v_customer_rental_reputation',
        'v_daily_operational_schedule',
        'v_damage_claims_recap',
        'v_equipment_utilization_rate',
        'v_overdue_rentals_penalty',
        'v_owner_financial_summary_monthly',
        'v_package_details_pricing',
        'v_package_stock_availability',
        'v_pending_settlement_rentals',
        'v_top_rented_products',
        'v_upcoming_rentals_schedule',
        'v_active_rentals_monitoring'
    ];
BEGIN
    FOREACH v_name IN ARRAY v_staff_views LOOP
        IF to_regclass('public.' || v_name) IS NOT NULL THEN
            EXECUTE format('GRANT SELECT ON TABLE public.%I TO role_rev_owner, role_rev_admin', v_name);
        END IF;
    END LOOP;

    IF to_regclass('public.v_customer_rental_reputation') IS NOT NULL THEN
        GRANT SELECT ON TABLE public.v_customer_rental_reputation TO role_rev_customer;
    END IF;
    IF to_regclass('public.v_crew_assignments_schedule') IS NOT NULL THEN
        GRANT SELECT ON TABLE public.v_crew_assignments_schedule TO role_rev_crew;
    END IF;
    IF to_regclass('public.v_daily_operational_schedule') IS NOT NULL THEN
        GRANT SELECT ON TABLE public.v_daily_operational_schedule TO role_rev_crew;
    END IF;
END
$$;
SQL);
    }

    public function down(): void
    {
        // Pertahankan grant runtime agar aplikasi tetap berjalan.
    }
};
