<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Realisasikan seluruh Stored Function & Trigger PostgreSQL yang dibutuhkan
     * pada alur transaksi (detail pesanan, pembatalan, pembayaran DP/pelunasan,
     * pencatatan buku kas otomatis, serah terima alat, dan kompensasi weekend).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
-- 1. fn_calculate_cancellation_fee (dipakai CartCheckoutController@showOrder & sp_cancel_rental_order)
CREATE OR REPLACE FUNCTION public.fn_calculate_cancellation_fee(
    p_rental_order_id BIGINT,
    p_cancel_at TIMESTAMPTZ DEFAULT NOW(),
    p_is_internal_incident BOOLEAN DEFAULT FALSE
)
RETURNS TABLE (
    days_before INT,
    fee_percentage NUMERIC(5, 2),
    fee_amount NUMERIC(12, 2),
    refund_amount NUMERIC(12, 2)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_earliest_start TIMESTAMPTZ;
    v_paid_total     NUMERIC(12, 2) := 0;
    v_days_before    INT := 0;
    v_fee_pct        NUMERIC(5, 2) := 0;
    v_fee_amt        NUMERIC(12, 2) := 0;
    v_refund_amt     NUMERIC(12, 2) := 0;
BEGIN
    SELECT MIN(start_at) INTO v_earliest_start
    FROM public.rentals
    WHERE rental_order_id = p_rental_order_id;

    SELECT COALESCE(SUM(amount), 0) INTO v_paid_total
    FROM public.payments
    WHERE rental_order_id = p_rental_order_id
      AND status = 'verified'
      AND payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment');

    IF v_earliest_start IS NOT NULL THEN
        v_days_before := FLOOR(EXTRACT(EPOCH FROM (v_earliest_start - p_cancel_at)) / 86400.0)::INT;
    END IF;

    IF p_is_internal_incident THEN
        v_fee_pct := 0;
    ELSIF v_days_before >= 7 THEN
        v_fee_pct := 25;
    ELSE
        v_fee_pct := 50;
    END IF;

    IF v_paid_total > 0 THEN
        v_fee_amt := ROUND(v_paid_total * (v_fee_pct / 100.0), 2);
        v_refund_amt := GREATEST(v_paid_total - v_fee_amt, 0);
    END IF;

    RETURN QUERY SELECT v_days_before, v_fee_pct, v_fee_amt, v_refund_amt;
END;
$$;

-- 2. fn_calculate_weekend_compensation (dipakai sp_add_weekend_compensation_to_claim)
CREATE OR REPLACE FUNCTION public.fn_calculate_weekend_compensation(
    p_product_id BIGINT,
    p_weeks_count INT DEFAULT 1
)
RETURNS NUMERIC(12, 2)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_daily_rate NUMERIC(12, 2) := 0;
    v_weeks      INT := GREATEST(COALESCE(p_weeks_count, 1), 1);
BEGIN
    SELECT COALESCE(price, 0) INTO v_daily_rate
    FROM public.product_rates
    WHERE product_id = p_product_id
      AND rate_code = '1_day'
      AND is_active = TRUE
    ORDER BY id
    LIMIT 1;

    -- Kompensasi kehilangan potensi sewa akhir pekan (Sabtu + Minggu = 2 hari per minggu)
    RETURN ROUND(v_daily_rate * 2 * v_weeks, 2);
END;
$$;

-- 3. Pastikan fungsi trigger pembayaran & serah terima berjalan dengan SECURITY DEFINER
ALTER FUNCTION public.fn_sync_order_payment_stages() SECURITY DEFINER SET search_path = public;
ALTER FUNCTION public.fn_auto_post_verified_payment_to_ledger() SECURITY DEFINER SET search_path = public;
ALTER FUNCTION public.fn_validate_subrental_pickup() SECURITY DEFINER SET search_path = public;

-- 4. Pasang Triggers pada tabel payments dan rentals secara idempotent
DROP TRIGGER IF EXISTS trg_sync_order_payment_stages ON public.payments;
CREATE TRIGGER trg_sync_order_payment_stages
    AFTER INSERT OR UPDATE ON public.payments
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_sync_order_payment_stages();

DROP TRIGGER IF EXISTS trg_auto_post_payment_ledger ON public.payments;
CREATE TRIGGER trg_auto_post_payment_ledger
    AFTER INSERT OR UPDATE ON public.payments
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_auto_post_verified_payment_to_ledger();

DROP TRIGGER IF EXISTS trg_validate_subrental_pickup ON public.rentals;
CREATE TRIGGER trg_validate_subrental_pickup
    BEFORE UPDATE ON public.rentals
    FOR EACH ROW
    EXECUTE FUNCTION public.fn_validate_subrental_pickup();

-- 5. Grant EXECUTE untuk fungsi kalkulasi pembatalan & kompensasi weekend
GRANT EXECUTE ON FUNCTION public.fn_calculate_cancellation_fee(bigint, timestamp with time zone, boolean)
    TO role_rev_owner, role_rev_admin, role_rev_customer;

GRANT EXECUTE ON FUNCTION public.fn_calculate_weekend_compensation(bigint, integer)
    TO role_rev_owner, role_rev_admin;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS trg_validate_subrental_pickup ON public.rentals;
DROP TRIGGER IF EXISTS trg_auto_post_payment_ledger ON public.payments;
DROP TRIGGER IF EXISTS trg_sync_order_payment_stages ON public.payments;
DROP FUNCTION IF EXISTS public.fn_calculate_weekend_compensation(bigint, integer);
DROP FUNCTION IF EXISTS public.fn_calculate_cancellation_fee(bigint, timestamp with time zone, boolean);
SQL);
    }
};
