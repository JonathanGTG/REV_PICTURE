<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hapus 4 index duplikat/tidak terpakai dan tambahkan 10 index Foreign Key
     * yang dipakai oleh query JOIN, View, Controller, dan RLS policy.
     */
    public function up(): void
    {
        $conn = DB::connection($this->getConnection());
        if ($conn->getDriverName() !== 'pgsql') {
            return;
        }

        $conn->unprepared(<<<'SQL'
-- =====================================================================
-- 1. DROP 3 INDEX DUPLIKAT (SUDAH TERTUTUP LEFTMOST PREFIX COMPOSITE)
--    + 1 GIN INDEX TIDAK TERPAKAI
-- =====================================================================
-- Tertutup oleh idx_allocations_item_status (rental_item_id, allocation_status)
DROP INDEX IF EXISTS public.idx_allocations_rental_item_id;

-- Tertutup oleh idx_payments_order_status_type (rental_order_id, status, payment_type)
DROP INDEX IF EXISTS public.idx_payments_order_id_status;

-- Tertutup oleh idx_rentals_order_status (rental_order_id, status)
DROP INDEX IF EXISTS public.idx_rentals_order_id;

-- GIN index 64 kB pada products(specifications) dengan 0 pemakaian query JSONB
DROP INDEX IF EXISTS public.idx_products_specs_gin;

-- =====================================================================
-- 2. TAMBAH 10 INDEX FOREIGN KEY PRIORITAS (JOIN, VIEW, CONTROLLER, RLS)
-- =====================================================================
-- 1. Dipakai RLS policy (p_orders_customer_isolation, p_payments_customer_isolation)
--    serta CartCheckoutController::myOrders & UserProfileController
CREATE INDEX IF NOT EXISTS idx_rental_orders_customer_id
    ON public.rental_orders (customer_id);

-- 2. Dipakai join checklist serah terima & pengembalian unit
CREATE INDEX IF NOT EXISTS idx_handover_checklists_allocation_id
    ON public.unit_handover_checklists (rental_unit_allocation_id);

-- 3. Dipakai rekap & detail item klaim kerusakan
CREATE INDEX IF NOT EXISTS idx_damage_claim_items_claim_id
    ON public.damage_claim_items (damage_claim_id);

-- 4. Dipakai v_damage_claims_recap & proses pengembalian
CREATE INDEX IF NOT EXISTS idx_damage_claims_allocation_id
    ON public.damage_claims (rental_unit_allocation_id);

-- 5. Dipakai CrewDashboardController & v_crew_assignments_schedule untuk filter kru
CREATE INDEX IF NOT EXISTS idx_rca_crew_user_id
    ON public.rental_crew_assignments (crew_user_id);

-- 6. Dipakai AdminDashboardController untuk riwayat log unit fisik
CREATE INDEX IF NOT EXISTS idx_inventory_logs_product_unit_id
    ON public.inventory_logs (product_unit_id);

-- 7. Dipakai cetak struk/invoice per pesanan
CREATE INDEX IF NOT EXISTS idx_receipts_rental_order_id
    ON public.receipts (rental_order_id);

-- 8. Dipakai v_package_stock_availability (JOIN component_product_id)
CREATE INDEX IF NOT EXISTS idx_package_items_component_product_id
    ON public.package_items (component_product_id);

-- 9. Dipakai katalog/detail produk untuk daftar kelengkapan alat
CREATE INDEX IF NOT EXISTS idx_product_inclusions_product_id
    ON public.product_inclusions (product_id);

-- 10. Dipakai eager loading Product::with(['category.parent'])
CREATE INDEX IF NOT EXISTS idx_categories_parent_id
    ON public.categories (parent_id);
SQL);
    }

    /**
     * Rollback: hapus 10 index FK baru dan kembalikan 4 index sebelumnya.
     */
    public function down(): void
    {
        $conn = DB::connection($this->getConnection());
        if ($conn->getDriverName() !== 'pgsql') {
            return;
        }

        $conn->unprepared(<<<'SQL'
DROP INDEX IF EXISTS public.idx_categories_parent_id;
DROP INDEX IF EXISTS public.idx_product_inclusions_product_id;
DROP INDEX IF EXISTS public.idx_package_items_component_product_id;
DROP INDEX IF EXISTS public.idx_receipts_rental_order_id;
DROP INDEX IF EXISTS public.idx_inventory_logs_product_unit_id;
DROP INDEX IF EXISTS public.idx_rca_crew_user_id;
DROP INDEX IF EXISTS public.idx_damage_claims_allocation_id;
DROP INDEX IF EXISTS public.idx_damage_claim_items_claim_id;
DROP INDEX IF EXISTS public.idx_handover_checklists_allocation_id;
DROP INDEX IF EXISTS public.idx_rental_orders_customer_id;

CREATE INDEX IF NOT EXISTS idx_products_specs_gin
    ON public.products USING gin (specifications);
CREATE INDEX IF NOT EXISTS idx_rentals_order_id
    ON public.rentals USING btree (rental_order_id);
CREATE INDEX IF NOT EXISTS idx_payments_order_id_status
    ON public.payments USING btree (rental_order_id, status);
CREATE INDEX IF NOT EXISTS idx_allocations_rental_item_id
    ON public.rental_unit_allocations USING btree (rental_item_id);
SQL);
    }
};
