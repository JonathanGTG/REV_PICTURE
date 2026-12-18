<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pastikan seluruh role runtime PostgreSQL memiliki hak akses ke tabel sessions/cache
     * serta hak baca katalog publik (categories, products, product_rates, dll.).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF to_regclass('public.sessions') IS NOT NULL THEN
        GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.sessions
            TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
    END IF;

    IF to_regclass('public.cache') IS NOT NULL THEN
        GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.cache
            TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
    END IF;

    IF to_regclass('public.cache_locks') IS NOT NULL THEN
        GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.cache_locks
            TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
    END IF;
END
$$;

GRANT SELECT ON TABLE
    public.categories,
    public.products,
    public.product_rates,
    public.product_inclusions,
    public.package_items,
    public.product_units,
    public.rental_unit_allocations
TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;

DO $$
BEGIN
    IF to_regclass('public.v_package_details_pricing') IS NOT NULL THEN
        GRANT SELECT ON TABLE public.v_package_details_pricing
            TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
    END IF;

    IF to_regclass('public.v_package_stock_availability') IS NOT NULL THEN
        GRANT SELECT ON TABLE public.v_package_stock_availability
            TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
    END IF;
END
$$;
SQL);
    }

    public function down(): void
    {
        // Pertahankan grant runtime agar sesi dan katalog tetap berfungsi.
    }
};
