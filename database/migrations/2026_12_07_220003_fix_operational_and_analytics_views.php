<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tahap 5: Perbaiki view operasional & analitik (v_daily_operational_schedule,
     * v_equipment_utilization_rate, v_package_stock_availability, v_top_rented_products)
     * serta buat view baru v_cancellation_recap.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. v_daily_operational_schedule: Kecualikan status completed & no_show (selain expired & cancelled)
CREATE OR REPLACE VIEW public.v_daily_operational_schedule AS
 SELECT 'PICKUP (PENGAMBILAN ALAT)'::text AS schedule_type,
    r.id AS sub_rental_id,
    ro.order_code,
    r.sub_booking_code,
    COALESCE(cp.full_name, ro.walkin_customer_name) AS customer_name,
    COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) AS phone_whatsapp,
    p.name AS product_name,
    pu.unit_code,
    r.start_at AS scheduled_time,
    ro.payment_status,
    r.status AS operational_status
   FROM public.rentals r
     JOIN public.rental_orders ro ON ro.id = r.rental_order_id
     LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id
     JOIN public.rental_items ri ON ri.rental_id = r.id
     JOIN public.products p ON p.id = ri.product_id
     LEFT JOIN public.rental_unit_allocations rua ON rua.rental_item_id = ri.id
     LEFT JOIN public.product_units pu ON pu.id = rua.product_unit_id
  WHERE (r.start_at AT TIME ZONE 'Asia/Jakarta'::text)::date = (now() AT TIME ZONE 'Asia/Jakarta'::text)::date
    AND (r.status::text <> ALL (ARRAY['expired'::character varying, 'cancelled'::character varying, 'completed'::character varying, 'no_show'::character varying]::text[]))
UNION ALL
 SELECT 'RETURN (PENGEMBALIAN ALAT)'::text AS schedule_type,
    r.id AS sub_rental_id,
    ro.order_code,
    r.sub_booking_code,
    COALESCE(cp.full_name, ro.walkin_customer_name) AS customer_name,
    COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) AS phone_whatsapp,
    p.name AS product_name,
    pu.unit_code,
    r.due_at AS scheduled_time,
    ro.payment_status,
    r.status AS operational_status
   FROM public.rentals r
     JOIN public.rental_orders ro ON ro.id = r.rental_order_id
     LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id
     JOIN public.rental_items ri ON ri.rental_id = r.id
     JOIN public.products p ON p.id = ri.product_id
     LEFT JOIN public.rental_unit_allocations rua ON rua.rental_item_id = ri.id
     LEFT JOIN public.product_units pu ON pu.id = rua.product_unit_id
  WHERE (r.due_at AT TIME ZONE 'Asia/Jakarta'::text)::date = (now() AT TIME ZONE 'Asia/Jakarta'::text)::date
    AND (r.status::text <> ALL (ARRAY['expired'::character varying, 'cancelled'::character varying, 'completed'::character varying, 'no_show'::character varying]::text[]));

-- 2. v_equipment_utilization_rate: Samakan definisi completed untuk times, days, & revenue
CREATE OR REPLACE VIEW public.v_equipment_utilization_rate AS
 WITH completed_allocations AS (
     SELECT rua.id AS allocation_id,
            rua.product_unit_id,
            r.rental_days_count,
            ri.line_total,
            r.returned_at
       FROM public.rental_unit_allocations rua
       JOIN public.rental_items ri ON ri.id = rua.rental_item_id
       JOIN public.rentals r ON r.id = ri.rental_id
      WHERE r.status::text = 'completed'::text
 )
 SELECT pu.id AS product_unit_id,
    pu.unit_code,
    pu.serial_number,
    p.name AS product_name,
    c.name AS category_name,
    pu.condition_status,
    count(ca.allocation_id) AS total_rented_times,
    COALESCE(sum(ca.rental_days_count), 0::bigint) AS total_rented_days,
    COALESCE(sum(ca.line_total), 0::numeric) AS total_revenue_generated,
    max(ca.returned_at) AS last_returned_at
   FROM public.product_units pu
     JOIN public.products p ON p.id = pu.product_id
     JOIN public.categories c ON c.id = p.category_id
     LEFT JOIN completed_allocations ca ON ca.product_unit_id = pu.id
  GROUP BY pu.id, pu.unit_code, pu.serial_number, p.name, c.name, pu.condition_status;

-- 3. v_package_stock_availability: Hitung booking held & confirmed (aktif/mendatang) selain picked_up
CREATE OR REPLACE VIEW public.v_package_stock_availability AS
 WITH component_stock AS (
         SELECT pi.package_product_id,
            pi.component_product_id,
            comp.name AS component_name,
            pi.quantity AS required_qty,
            count(pu.id) AS total_owned_units,
            count(
                CASE
                    WHEN pu.condition_status::text = 'available'::text
                     AND NOT EXISTS (
                         SELECT 1
                           FROM public.rental_unit_allocations rua
                          WHERE rua.product_unit_id = pu.id
                            AND (
                                rua.allocation_status::text = 'picked_up'::text
                                OR (
                                    rua.allocation_status::text = ANY (ARRAY['held'::character varying, 'confirmed'::character varying]::text[])
                                    AND upper(rua.rental_period) > NOW()
                                )
                            )
                     ) THEN 1
                    ELSE NULL::integer
                END) AS available_units
           FROM public.package_items pi
             JOIN public.products comp ON comp.id = pi.component_product_id
             LEFT JOIN public.product_units pu ON pu.product_id = comp.id
          GROUP BY pi.package_product_id, pi.component_product_id, comp.name, pi.quantity
        )
 SELECT pkg.id AS package_id,
    pkg.name AS package_name,
    COALESCE(min(floor(cs.available_units::numeric / cs.required_qty::numeric)), 0::numeric)::integer AS max_packages_ready_to_rent,
        CASE
            WHEN COALESCE(min(floor(cs.available_units::numeric / cs.required_qty::numeric)), 0::numeric) > 0::numeric THEN 'READY_TO_RENT'::text
            ELSE 'OUT_OF_STOCK_OR_RENTED'::text
        END AS package_status,
    string_agg(((((cs.component_name::text || ' (Ready: '::text) || cs.available_units) || '/'::text) || cs.required_qty) || ')'::text, '; '::text) AS stock_breakdown
   FROM public.products pkg
     JOIN component_stock cs ON cs.package_product_id = pkg.id
  GROUP BY pkg.id, pkg.name;

-- 4. v_top_rented_products: Tambahkan pecahan count_multi_days agar semua durasi terwakili
CREATE OR REPLACE VIEW public.v_top_rented_products AS
 WITH valid_items AS (
         SELECT ri.product_id,
            ri.quantity,
            ri.line_total,
            r.id AS rental_id,
            r.duration_type
           FROM public.rental_items ri
             JOIN public.rentals r ON r.id = ri.rental_id
          WHERE r.status::text = ANY (ARRAY['confirmed'::character varying, 'active_rented'::character varying, 'partial_return'::character varying, 'completed'::character varying]::text[])
        )
 SELECT p.id AS product_id,
    p.name AS product_name,
    c.name AS category_name,
    count(DISTINCT vi.rental_id) AS total_rental_orders,
    sum(vi.quantity) AS total_units_rented,
    count(
        CASE
            WHEN vi.duration_type::text = '8_hours'::text THEN 1
            ELSE NULL::integer
        END) AS count_8_hours,
    count(
        CASE
            WHEN vi.duration_type::text = '1_day'::text THEN 1
            ELSE NULL::integer
        END) AS count_1_day,
    COALESCE(sum(vi.line_total), 0::numeric) AS gross_rental_revenue,
    count(
        CASE
            WHEN vi.duration_type::text IS NOT NULL AND vi.duration_type::text NOT IN ('8_hours', '1_day') THEN 1
            ELSE NULL::integer
        END) AS count_multi_days
   FROM public.products p
     JOIN public.categories c ON c.id = p.category_id
     LEFT JOIN valid_items vi ON vi.product_id = p.id
  GROUP BY p.id, p.name, c.name;

-- 5. VIEW BARU: v_cancellation_recap (Rekap pembatalan, no-show, biaya batal, & refund)
CREATE OR REPLACE VIEW public.v_cancellation_recap AS
 SELECT rc.id AS cancellation_id,
    rc.rental_order_id,
    ro.order_code,
    COALESCE(cp.company_name, cp.full_name, ro.walkin_customer_name, 'Pelanggan'::character varying) AS customer_name,
    COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) AS phone_whatsapp,
    rc.cancellation_type,
    rc.cancelled_at,
    rc.days_before_start,
    rc.fee_percentage,
    rc.fee_amount,
    rc.refund_amount,
    rc.reason,
    COALESCE(u.name, 'SISTEM / OTOMATIS'::character varying) AS processed_by_name,
    ro.payment_status AS order_payment_status
   FROM public.rental_cancellations rc
     JOIN public.rental_orders ro ON ro.id = rc.rental_order_id
     LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id
     LEFT JOIN public.users u ON u.id = rc.processed_by_admin_id
  ORDER BY rc.cancelled_at DESC;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_owner') THEN
        GRANT SELECT ON public.v_cancellation_recap TO role_rev_owner;
    END IF;
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
        GRANT SELECT ON public.v_cancellation_recap TO role_rev_admin;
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

        DB::statement('DROP VIEW IF EXISTS public.v_cancellation_recap');
    }
};
