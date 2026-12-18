<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pastikan fungsi SQL inti (fn_get_available_crews, fn_get_available_units, fn_calculate_late_fee)
     * beserta hak eksekusi per-role tersedia di database PostgreSQL baru.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_get_available_crews(
    p_start_at TIMESTAMPTZ,
    p_due_at TIMESTAMPTZ,
    p_buffer_minutes INT DEFAULT 60
)
RETURNS TABLE (
    crew_id BIGINT,
    crew_name VARCHAR,
    crew_phone VARCHAR
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_effective_end TIMESTAMPTZ;
BEGIN
    v_effective_end := p_due_at + make_interval(mins => GREATEST(COALESCE(p_buffer_minutes, 60), 0));

    RETURN QUERY
    SELECT u.id AS crew_id,
           u.name::VARCHAR AS crew_name,
           u.phone::VARCHAR AS crew_phone
    FROM public.users u
    WHERE u.role = 'crew'
      AND u.is_active = TRUE
      AND NOT EXISTS (
          SELECT 1
          FROM public.rental_crew_assignments rca
          WHERE rca.crew_user_id = u.id
            AND rca.assignment_status IN ('assigned', 'on_duty')
            AND rca.confirmation_status <> 'declined'
            AND rca.assignment_period && tstzrange(p_start_at, v_effective_end, '[)')
      )
    ORDER BY u.id;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_get_available_units(
    p_product_id BIGINT,
    p_start_at TIMESTAMPTZ,
    p_due_at TIMESTAMPTZ,
    p_buffer_minutes INT DEFAULT 60
)
RETURNS TABLE (
    product_unit_id BIGINT,
    unit_code VARCHAR
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_effective_end TIMESTAMPTZ;
BEGIN
    v_effective_end := p_due_at + make_interval(mins => GREATEST(COALESCE(p_buffer_minutes, 60), 0));

    RETURN QUERY
    SELECT pu.id AS product_unit_id,
           pu.unit_code::VARCHAR AS unit_code
    FROM public.product_units pu
    WHERE pu.product_id = p_product_id
      AND pu.condition_status = 'available'
      AND NOT EXISTS (
          SELECT 1
          FROM public.rental_unit_allocations rua
          WHERE rua.product_unit_id = pu.id
            AND rua.allocation_status IN ('held', 'confirmed', 'picked_up')
            AND rua.rental_period && tstzrange(p_start_at, v_effective_end, '[)')
      )
    ORDER BY pu.id;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_calculate_late_fee(
    p_rental_id BIGINT,
    p_returned_at TIMESTAMPTZ DEFAULT NOW()
)
RETURNS TABLE (
    hours_late INT,
    late_fee_amount NUMERIC(12, 2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_due_at TIMESTAMPTZ;
    v_subtotal NUMERIC(12, 2);
    v_days INT;
    v_hourly_pct NUMERIC(5, 2);
    v_daily_rate NUMERIC(12, 2);
    v_hours_late INT := 0;
    v_fee NUMERIC(12, 2) := 0;
BEGIN
    SELECT r.due_at, r.subtotal, GREATEST(r.rental_days_count, 1), COALESCE(r.late_fee_hourly_rate_pct, 10.00)
    INTO v_due_at, v_subtotal, v_days, v_hourly_pct
    FROM public.rentals r
    WHERE r.id = p_rental_id;

    IF v_due_at IS NOT NULL AND p_returned_at > v_due_at THEN
        v_hours_late := CEIL(EXTRACT(EPOCH FROM (p_returned_at - v_due_at)) / 3600.0)::INT;
        v_daily_rate := COALESCE(v_subtotal, 0) / v_days;
        v_fee := ROUND((v_daily_rate * (v_hourly_pct / 100.0)) * v_hours_late, 2);
    END IF;

    RETURN QUERY SELECT v_hours_late, v_fee;
END;
$$;

GRANT EXECUTE ON FUNCTION public.fn_get_available_crews(timestamptz, timestamptz, integer)
    TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
GRANT EXECUTE ON FUNCTION public.fn_get_available_units(bigint, timestamptz, timestamptz, integer)
    TO role_rev_owner, role_rev_admin, role_rev_crew, role_rev_customer, role_rev_guest;
GRANT EXECUTE ON FUNCTION public.fn_calculate_late_fee(bigint, timestamptz)
    TO role_rev_owner, role_rev_admin;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DROP FUNCTION IF EXISTS public.fn_calculate_late_fee(bigint, timestamptz);
DROP FUNCTION IF EXISTS public.fn_get_available_units(bigint, timestamptz, timestamptz, integer);
DROP FUNCTION IF EXISTS public.fn_get_available_crews(timestamptz, timestamptz, integer);
SQL);
    }
};
