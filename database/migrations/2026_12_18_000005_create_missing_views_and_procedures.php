<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Buat SQL Views & Stored Procedure yang dibutuhkan oleh Dashboard Admin, Owner, dan Crew
     * pada database PostgreSQL baru:
     * - v_package_details_pricing
     * - v_crew_assignments_schedule
     * - v_damage_claims_recap
     * - v_audit_trail_timeline
     * - sp_verify_customer_blacklist
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. v_package_details_pricing (dipakai AdminDashboardController & Guest Katalog)
CREATE OR REPLACE VIEW public.v_package_details_pricing
WITH (security_invoker = true) AS
SELECT
    p.id AS package_id,
    p.name AS package_name,
    p.slug AS package_slug,
    COALESCE(c.name, 'Paket Multimedia & Bundle') AS package_category,
    pr.rate_code,
    pr.rate_label,
    pr.duration_hours,
    pr.price AS package_price,
    COUNT(DISTINCT pi.component_product_id)::int AS total_distinct_items,
    COALESCE(SUM(pi.quantity), 0)::int AS total_units_included,
    COALESCE(
        STRING_AGG(DISTINCT (cp.name || ' (' || pi.quantity || 'x)'), ', '),
        'Belum ada komponen'
    ) AS bundled_items_summary
FROM public.products p
LEFT JOIN public.categories c ON c.id = p.category_id
JOIN public.product_rates pr ON pr.product_id = p.id AND pr.is_active = TRUE
LEFT JOIN public.package_items pi ON pi.package_product_id = p.id
LEFT JOIN public.products cp ON cp.id = pi.component_product_id
WHERE p.is_package = TRUE
GROUP BY p.id, p.name, p.slug, c.name, pr.rate_code, pr.rate_label, pr.duration_hours, pr.price;

-- 2. v_crew_assignments_schedule (dipakai CrewDashboardController & OwnerDashboardController)
CREATE OR REPLACE VIEW public.v_crew_assignments_schedule
WITH (security_invoker = true) AS
SELECT
    rca.id AS assignment_id,
    rca.rental_id,
    rca.crew_user_id,
    u.name AS crew_name,
    u.phone AS crew_phone,
    r.sub_booking_code,
    ro.order_code,
    COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') AS customer_name,
    COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone, '-') AS customer_phone,
    r.start_at,
    r.due_at,
    rca.crew_role_title,
    rca.job_tier,
    rca.billing_type,
    rca.customer_fee_charged,
    rca.agreed_crew_honorarium,
    rca.total_fee_charged,
    rca.assignment_status,
    rca.confirmation_status,
    rca.payout_status,
    rca.payout_date,
    rca.notes,
    COALESCE(
        (
            SELECT STRING_AGG(DISTINCT (prod.name || ' (' || ri.quantity || 'x)'), ', ')
            FROM public.rental_items ri
            JOIN public.products prod ON prod.id = ri.product_id
            WHERE ri.rental_id = r.id
        ),
        'Unit Sewa'
    ) AS assigned_products_summary
FROM public.rental_crew_assignments rca
JOIN public.users u ON u.id = rca.crew_user_id
JOIN public.rentals r ON r.id = rca.rental_id
JOIN public.rental_orders ro ON ro.id = r.rental_order_id
LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id;

-- 3. v_damage_claims_recap (dipakai OwnerDashboardController)
CREATE OR REPLACE VIEW public.v_damage_claims_recap
WITH (security_invoker = true) AS
SELECT
    dc.id AS claim_id,
    dc.claim_code,
    dc.rental_id,
    ro.order_code,
    COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') AS customer_name,
    COALESCE(prod.name, 'Unit Peralatan') AS damaged_product,
    COALESCE(pu.unit_code, '-') AS unit_code,
    dc.incident_type,
    dc.total_claim_amount,
    dc.paid_amount,
    dc.status AS claim_status,
    dc.created_at AS incident_reported_at,
    dc.notes
FROM public.damage_claims dc
JOIN public.rentals r ON r.id = dc.rental_id
JOIN public.rental_orders ro ON ro.id = r.rental_order_id
LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id
LEFT JOIN public.rental_unit_allocations rua ON rua.id = dc.rental_unit_allocation_id
LEFT JOIN public.product_units pu ON pu.id = rua.product_unit_id
LEFT JOIN public.products prod ON prod.id = pu.product_id;

-- 4. v_audit_trail_timeline (dipakai OwnerDashboardController)
CREATE OR REPLACE VIEW public.v_audit_trail_timeline
WITH (security_invoker = true) AS
SELECT
    al.id,
    al.table_name,
    al.record_id,
    al.action,
    al.description,
    al.old_data,
    al.new_data,
    al.performed_by_user_id,
    COALESCE(u.name, 'Sistem / Otomatis') AS actor_name,
    COALESCE(u.role, 'system') AS actor_role,
    TO_CHAR(al.created_at AT TIME ZONE 'Asia/Jakarta', 'DD Mon YYYY HH24:MI:SS') AS formatted_timestamp,
    al.created_at
FROM public.activity_logs al
LEFT JOIN public.users u ON u.id = al.performed_by_user_id;

-- 5. sp_verify_customer_blacklist (dipakai OwnerDashboardController)
CREATE OR REPLACE PROCEDURE public.sp_verify_customer_blacklist(
    IN p_blacklist_id BIGINT,
    IN p_owner_user_id BIGINT,
    IN p_decision VARCHAR
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_owner_role VARCHAR(20);
    v_profile_id BIGINT;
BEGIN
    SELECT role INTO v_owner_role FROM public.users WHERE id = p_owner_user_id;
    IF v_owner_role IS DISTINCT FROM 'owner' THEN
        RAISE EXCEPTION 'Akses Ditolak: Hanya Owner yang berhak memverifikasi status blacklist pelanggan.';
    END IF;

    IF p_decision NOT IN ('approved', 'rejected') THEN
        RAISE EXCEPTION 'Keputusan tidak valid: % (harus approved atau rejected).', p_decision;
    END IF;

    UPDATE public.customer_blacklists
    SET status = p_decision,
        approved_by_owner_id = p_owner_user_id,
        approved_at = NOW(),
        updated_at = NOW()
    WHERE id = p_blacklist_id
    RETURNING customer_profile_id INTO v_profile_id;

    IF v_profile_id IS NOT NULL THEN
        UPDATE public.customer_profiles
        SET is_blacklisted = (p_decision = 'approved'),
            updated_at = NOW()
        WHERE id = v_profile_id;
    END IF;
END;
$$;

-- 6. Grant hak akses SELECT & EXECUTE pada views dan procedure di atas
GRANT SELECT ON TABLE
    public.v_package_details_pricing,
    public.v_crew_assignments_schedule,
    public.v_damage_claims_recap,
    public.v_audit_trail_timeline
TO role_rev_owner, role_rev_admin;

GRANT SELECT ON TABLE public.v_package_details_pricing
    TO role_rev_crew, role_rev_customer, role_rev_guest;

GRANT SELECT ON TABLE public.v_crew_assignments_schedule
    TO role_rev_crew;

GRANT EXECUTE ON PROCEDURE public.sp_verify_customer_blacklist(bigint, bigint, character varying)
    TO role_rev_owner;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DROP PROCEDURE IF EXISTS public.sp_verify_customer_blacklist(bigint, bigint, character varying);
DROP VIEW IF EXISTS public.v_audit_trail_timeline;
DROP VIEW IF EXISTS public.v_damage_claims_recap;
DROP VIEW IF EXISTS public.v_crew_assignments_schedule;
DROP VIEW IF EXISTS public.v_package_details_pricing;
SQL);
    }
};
