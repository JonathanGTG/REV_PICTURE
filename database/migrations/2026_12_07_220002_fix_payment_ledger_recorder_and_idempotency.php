<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tahap 3: Perbaiki recorder pembayaran PG pada trg_auto_post_payment_ledger
     * agar tidak pernah jatuh ke customer_id, serta gunakan ON CONFLICT untuk anti double-post.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_auto_post_verified_payment_to_ledger()
 RETURNS trigger
 LANGUAGE plpgsql
 SECURITY DEFINER
 SET search_path TO 'public'
AS $function$
DECLARE
    v_tx_type     VARCHAR(10);
    v_category    VARCHAR(40);
    v_recorder_id BIGINT;
    v_order_code  VARCHAR(40);
BEGIN
    IF NEW.status = 'verified' AND (TG_OP = 'INSERT' OR OLD.status IS DISTINCT FROM 'verified') THEN
        -- Hanya ambil admin/owner verifikator atau pembuat order walk-in; JANGAN fallback ke customer_id
        SELECT order_code, COALESCE(NEW.verified_by_admin_id, created_by_admin_id)
        INTO v_order_code, v_recorder_id
        FROM public.rental_orders
        WHERE id = NEW.rental_order_id;

        IF NEW.payment_type IN ('cancellation_refund', 'incident_refund') THEN
            v_tx_type := 'expense';
            v_category := NEW.payment_type;
            SELECT id INTO v_recorder_id FROM public.users WHERE role = 'owner' ORDER BY id LIMIT 1;
        ELSIF NEW.payment_type = 'claim_payment' THEN
            v_tx_type := 'income';
            v_category := 'damage_claim';

            IF NEW.damage_claim_id IS NOT NULL THEN
                UPDATE public.damage_claims
                SET paid_amount = paid_amount + NEW.amount,
                    status = CASE
                        WHEN (paid_amount + NEW.amount) >= total_claim_amount THEN 'settled'
                        ELSE status
                    END,
                    updated_at = NOW()
                WHERE id = NEW.damage_claim_id;
            END IF;
        ELSIF NEW.payment_type = 'late_fee_payment' THEN
            v_tx_type := 'income';
            v_category := 'late_fee';
        ELSIF NEW.payment_type IN ('down_payment_60', 'down_payment_50') THEN
            v_tx_type := 'income';
            v_category := 'rental_down_payment';
        ELSIF NEW.payment_type = 'final_settlement' THEN
            v_tx_type := 'income';
            v_category := 'rental_settlement';
        ELSE
            v_tx_type := 'income';
            v_category := 'rental_payment';
        END IF;

        -- Pastikan recorder valid dan bukan role customer (fallback ke owner/admin sistem untuk PG)
        IF v_recorder_id IS NULL OR EXISTS (
            SELECT 1 FROM public.users WHERE id = v_recorder_id AND role NOT IN ('owner', 'admin')
        ) THEN
            SELECT id INTO v_recorder_id
            FROM public.users
            WHERE role IN ('owner', 'admin')
            ORDER BY CASE WHEN role = 'owner' THEN 0 ELSE 1 END, id
            LIMIT 1;
        END IF;

        INSERT INTO public.financial_transactions (
            type, category, reference_type, reference_id,
            amount, description, transaction_date, recorded_by_user_id, created_at
        )
        VALUES (
            v_tx_type, v_category, 'payment', NEW.id,
            NEW.amount,
            CONCAT('Otomatis dari pembayaran Order ', v_order_code, ' (', NEW.payment_type, ' via ', NEW.method, ')'),
            NEW.paid_at, v_recorder_id, NOW()
        )
        ON CONFLICT (reference_type, reference_id, type)
            WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL
            DO NOTHING;
    END IF;
    RETURN NEW;
END;
$function$;
SQL);
    }

    public function down(): void
    {
        // Tidak perlu mengembalikan bug recorder customer_id
    }
};
