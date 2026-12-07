<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tahap 1: Bersihkan index duplikat/GIN, pastikan 3 index FK ada,
     * tambah UNIQUE anti double-post & PG ref, wajibkan assigned_by_owner_id NOT NULL,
     * dan pastikan role_rev_admin tidak memiliki akses baca kolom password users.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. Buang index duplikat & GIN yang tidak terpakai (pertahankan idx_fin_tx_type_date)
DROP INDEX IF EXISTS public.idx_allocations_rental_item_id;
DROP INDEX IF EXISTS public.idx_financial_date_type;
DROP INDEX IF EXISTS public.idx_payments_order_id_status;
DROP INDEX IF EXISTS public.idx_rentals_order_id;
DROP INDEX IF EXISTS public.idx_products_specs_gin;

-- 2. Pastikan 3 index FK yang sebelumnya kurang tersedia
CREATE INDEX IF NOT EXISTS idx_rental_orders_customer_id
    ON public.rental_orders (customer_id)
    WHERE customer_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_categories_parent_id
    ON public.categories (parent_id)
    WHERE parent_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_product_inclusions_product_id
    ON public.product_inclusions (product_id);

-- 3. Anti double-post pada buku kas (menggantikan cek NOT EXISTS yang rawan race condition)
CREATE UNIQUE INDEX IF NOT EXISTS uq_financial_transactions_ref_type
    ON public.financial_transactions (reference_type, reference_id, type)
    WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL;

-- 4. Anti duplikasi referensi Payment Gateway pada rental_orders
CREATE UNIQUE INDEX IF NOT EXISTS uq_rental_orders_payment_gateway_ref
    ON public.rental_orders (payment_gateway_ref)
    WHERE payment_gateway_ref IS NOT NULL;

-- 5. Tutup celah bypass NULL pada trigger otoritas owner penugasan kru
ALTER TABLE public.rental_crew_assignments
    ALTER COLUMN assigned_by_owner_id SET NOT NULL;

-- 6. Pastikan role_rev_admin tidak dapat membaca hash password di tabel users
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
        REVOKE SELECT ON TABLE public.users FROM role_rev_admin;
        GRANT SELECT (id, name, email, phone, role, is_active, created_at, updated_at)
            ON TABLE public.users TO role_rev_admin;
    END IF;
END
$$;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.rental_crew_assignments
    ALTER COLUMN assigned_by_owner_id DROP NOT NULL;

DROP INDEX IF EXISTS public.uq_rental_orders_payment_gateway_ref;
DROP INDEX IF EXISTS public.uq_financial_transactions_ref_type;

CREATE INDEX IF NOT EXISTS idx_financial_date_type
    ON public.financial_transactions (transaction_date DESC, type);
SQL);
    }
};
