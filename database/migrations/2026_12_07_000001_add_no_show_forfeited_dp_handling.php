<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perluas CHECK constraint rentals.status agar mendukung 'no_show'
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rentals
                DROP CONSTRAINT IF EXISTS rentals_status_check;

            ALTER TABLE public.rentals
                ADD CONSTRAINT rentals_status_check CHECK (
                    (status)::text = ANY (
                        ARRAY[
                            'pending_payment'::character varying,
                            'confirmed'::character varying,
                            'active_rented'::character varying,
                            'partial_return'::character varying,
                            'completed'::character varying,
                            'cancelled'::character varying,
                            'expired'::character varying,
                            'incident_refunded'::character varying,
                            'no_show'::character varying
                        ]::text[]
                    )
                );
        SQL);

        // 2. Perluas CHECK constraint rental_orders.payment_status agar mendukung 'forfeited' (DP Hangus)
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rental_orders
                DROP CONSTRAINT IF EXISTS rental_orders_payment_status_check;

            ALTER TABLE public.rental_orders
                ADD CONSTRAINT rental_orders_payment_status_check CHECK (
                    (payment_status)::text = ANY (
                        ARRAY[
                            'unpaid'::character varying,
                            'dp_paid'::character varying,
                            'fully_paid'::character varying,
                            'paid'::character varying,
                            'refunded'::character varying,
                            'forfeited'::character varying
                        ]::text[]
                    )
                );
        SQL);

        // 3. Perluas CHECK constraint rental_cancellations (tipe 'no_show' & fee_percentage 100%)
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rental_cancellations
                DROP CONSTRAINT IF EXISTS rental_cancellations_cancellation_type_check;

            ALTER TABLE public.rental_cancellations
                ADD CONSTRAINT rental_cancellations_cancellation_type_check CHECK (
                    (cancellation_type)::text = ANY (
                        ARRAY[
                            'customer_cancel'::character varying,
                            'reschedule'::character varying,
                            'change_item'::character varying,
                            'store_internal_incident'::character varying,
                            'no_show'::character varying
                        ]::text[]
                    )
                );

            ALTER TABLE public.rental_cancellations
                DROP CONSTRAINT IF EXISTS rental_cancellations_fee_percentage_check;

            ALTER TABLE public.rental_cancellations
                ADD CONSTRAINT rental_cancellations_fee_percentage_check CHECK (
                    fee_percentage = ANY (ARRAY[0::numeric, 25::numeric, 50::numeric, 100::numeric])
                );
        SQL);

        // 4. Stored Procedure: Tandai pesanan sebagai No-Show (DP Hangus & Lepas Stok Unit + Kru)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_mark_rental_no_show(
                IN p_rental_order_id BIGINT,
                IN p_actor_user_id BIGINT DEFAULT NULL,
                IN p_reason TEXT DEFAULT 'Pelanggan tidak datang mengambil barang pada hari yang dipesan (No-Show). DP hangus dan stok dilepaskan.'
            )
            LANGUAGE plpgsql
            AS $$
            DECLARE
                v_order_code      VARCHAR(40);
                v_active_count    INT;
                v_confirmed_count INT;
                v_paid_total      NUMERIC(12, 2);
                v_earliest_start  TIMESTAMPTZ;
                v_days_before     INT;
            BEGIN
                -- 1. Validasi keberadaan order
                SELECT order_code INTO v_order_code
                FROM public.rental_orders
                WHERE id = p_rental_order_id;

                IF v_order_code IS NULL THEN
                    RAISE EXCEPTION 'Order rental dengan ID % tidak ditemukan.', p_rental_order_id;
                END IF;

                -- 2. Validasi apakah sudah serah terima / selesai / dibatalkan
                SELECT COUNT(*) INTO v_active_count
                FROM public.rentals
                WHERE rental_order_id = p_rental_order_id
                  AND status IN ('active_rented', 'partial_return', 'completed', 'cancelled', 'expired', 'no_show');

                IF v_active_count > 0 THEN
                    RAISE EXCEPTION 'Tidak dapat menandai No-Show: Pesanan sudah diambil, selesai, dibatalkan, atau sudah berstatus No-Show.';
                END IF;

                -- 3. Pastikan minimal ada sub-rental yang sudah confirmed (sudah bayar DP / lunas)
                SELECT COUNT(*), MIN(start_at)
                INTO v_confirmed_count, v_earliest_start
                FROM public.rentals
                WHERE rental_order_id = p_rental_order_id
                  AND status = 'confirmed';

                IF v_confirmed_count = 0 THEN
                    RAISE EXCEPTION 'Tidak dapat menandai No-Show: Pesanan belum berstatus confirmed (belum bayar DP).';
                END IF;

                -- 4. Hitung total pembayaran yang sudah masuk (DP / pelunasan) yang akan hangus
                SELECT COALESCE(SUM(p.amount), 0)
                INTO v_paid_total
                FROM public.payments p
                WHERE p.rental_order_id = p_rental_order_id
                  AND p.status = 'verified'
                  AND p.payment_type IN ('full_payment', 'down_payment_50', 'final_settlement');

                v_days_before := COALESCE(
                    (v_earliest_start AT TIME ZONE 'Asia/Jakarta')::date - (NOW() AT TIME ZONE 'Asia/Jakarta')::date,
                    0
                );

                -- 5. Catat riwayat No-Show pada rental_cancellations (100% dana dibayar hangus, refund = 0)
                INSERT INTO public.rental_cancellations (
                    rental_order_id, cancellation_type, cancelled_at,
                    days_before_start, fee_percentage, fee_amount, refund_amount,
                    reason, processed_by_admin_id
                ) VALUES (
                    p_rental_order_id, 'no_show', NOW(),
                    v_days_before,
                    100,
                    v_paid_total,
                    0,
                    COALESCE(NULLIF(TRIM(p_reason), ''), 'Pelanggan tidak datang mengambil barang pada hari yang dipesan (No-Show). DP hangus dan stok dilepaskan.'),
                    p_actor_user_id
                )
                ON CONFLICT (rental_order_id) DO NOTHING;

                -- 6. Bebaskan seluruh unit fisik yang sebelumnya dikunci agar kembali tersedia di katalog
                UPDATE public.rental_unit_allocations rua
                SET allocation_status = 'released', updated_at = NOW()
                FROM public.rental_items ri
                JOIN public.rentals r ON r.id = ri.rental_id
                WHERE rua.rental_item_id = ri.id
                  AND r.rental_order_id = p_rental_order_id
                  AND rua.allocation_status IN ('held', 'confirmed');

                -- 7. Bebaskan tugas kru/operator jika ada
                UPDATE public.rental_crew_assignments rca
                SET assignment_status = 'released', updated_at = NOW()
                FROM public.rentals r
                WHERE rca.rental_id = r.id
                  AND r.rental_order_id = p_rental_order_id
                  AND rca.assignment_status IN ('assigned', 'on_duty');

                -- 8. Ubah status seluruh sub-rental menjadi 'no_show'
                UPDATE public.rentals
                SET status = 'no_show', updated_at = NOW()
                WHERE rental_order_id = p_rental_order_id
                  AND status IN ('pending_payment', 'confirmed');

                -- 9. Ubah payment_status menjadi 'forfeited' (DP Hangus) & balance_due menjadi 0
                --    (Dana DP yang sudah terverifikasi di tabel payments & financial_transactions tetap menjadi pendapatan toko)
                UPDATE public.rental_orders
                SET payment_status = 'forfeited',
                    balance_due = 0,
                    updated_at = NOW()
                WHERE id = p_rental_order_id;
            END;
            $$;
        SQL);

        // 5. Stored Procedure Otomatis: Lepas stok & hanguskan DP jika hari pengambilan yang dipesan sudah terlewat
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_release_no_show_bookings()
            LANGUAGE plpgsql
            AS $$
            DECLARE
                r_order RECORD;
            BEGIN
                FOR r_order IN
                    SELECT ro.id
                    FROM public.rental_orders ro
                    WHERE ro.payment_status IN ('dp_paid', 'fully_paid', 'paid')
                      AND EXISTS (
                          SELECT 1
                          FROM public.rentals r
                          WHERE r.rental_order_id = ro.id
                            AND r.status = 'confirmed'
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM public.rentals r2
                          WHERE r2.rental_order_id = ro.id
                            AND r2.status IN ('active_rented', 'partial_return', 'completed')
                      )
                      AND (
                          SELECT MAX((r3.start_at AT TIME ZONE 'Asia/Jakarta')::date)
                          FROM public.rentals r3
                          WHERE r3.rental_order_id = ro.id
                            AND r3.status = 'confirmed'
                      ) < (NOW() AT TIME ZONE 'Asia/Jakarta')::date
                LOOP
                    CALL public.sp_mark_rental_no_show(
                        r_order.id,
                        NULL,
                        'Otomatis No-Show oleh sistem: pelanggan tidak datang mengambil barang hingga hari pengambilan berakhir. DP hangus dan stok barang dilepaskan.'
                    );
                END LOOP;
            END;
            $$;
        SQL);

        // 6. Perbarui Views agar mengecualikan status 'no_show' dari tagihan pelunasan & jadwal mendatang
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW public.v_pending_settlement_rentals AS
            SELECT ro.id AS order_id,
                ro.order_code,
                ro.channel,
                COALESCE(cp.customer_type, 'personal'::character varying) AS customer_type,
                COALESCE(cp.company_name, cp.full_name, ro.walkin_customer_name, 'Pelanggan'::character varying) AS client_name,
                COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) AS phone_whatsapp,
                ro.total_amount,
                ro.dp_amount_required,
                ro.dp_paid_amount,
                ro.balance_due,
                ro.payment_status,
                min(r.start_at) AS earliest_pickup_time,
                count(r.id) AS total_subrentals
            FROM public.rental_orders ro
                LEFT JOIN public.customer_profiles cp ON ro.customer_profile_id = cp.id
                JOIN public.rentals r ON r.rental_order_id = ro.id
            WHERE (ro.payment_status)::text = ANY (ARRAY['dp_paid'::character varying, 'unpaid'::character varying]::text[])
              AND (r.status)::text <> ALL (ARRAY['cancelled'::character varying, 'expired'::character varying, 'no_show'::character varying, 'completed'::character varying]::text[])
            GROUP BY ro.id, ro.order_code, ro.channel, cp.customer_type, cp.company_name, cp.full_name, ro.walkin_customer_name, cp.phone_whatsapp, ro.walkin_customer_phone, ro.total_amount, ro.dp_amount_required, ro.dp_paid_amount, ro.balance_due, ro.payment_status;

            CREATE OR REPLACE VIEW public.v_upcoming_rentals_schedule AS
            SELECT r.id AS sub_rental_id,
                ro.id AS order_id,
                ro.order_code,
                r.sub_booking_code,
                COALESCE(cp.full_name, ro.walkin_customer_name) AS customer_name,
                COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) AS phone_whatsapp,
                p.name AS product_name,
                pu.unit_code,
                pu.serial_number,
                r.duration_type,
                r.rental_days_count,
                CASE
                    WHEN (r.duration_type)::text = '8_hours'::text THEN ((((r.rental_days_count * 8) || ' Jam ('::text) || r.rental_days_count) || ' Sesi)'::text)
                    ELSE (((r.rental_days_count || ' Hari ('::text) || (r.rental_days_count * 24)) || ' Jam)'::text)
                END AS duration_formatted,
                r.start_at AS scheduled_pickup_at,
                r.due_at AS scheduled_return_at,
                ro.payment_status,
                r.status AS rental_status,
                ro.created_at AS booked_at
            FROM public.rentals r
                JOIN public.rental_orders ro ON ro.id = r.rental_order_id
                LEFT JOIN public.customer_profiles cp ON cp.id = ro.customer_profile_id
                JOIN public.rental_items ri ON ri.rental_id = r.id
                JOIN public.products p ON p.id = ri.product_id
                LEFT JOIN public.rental_unit_allocations rua ON rua.rental_item_id = ri.id
                LEFT JOIN public.product_units pu ON pu.id = rua.product_unit_id
            WHERE r.start_at >= CURRENT_DATE
              AND (r.status)::text <> ALL (ARRAY['cancelled'::character varying, 'expired'::character varying, 'completed'::character varying, 'no_show'::character varying]::text[]);
        SQL);

        // 7. Grant hak akses prosedur ke role_rev_owner & role_rev_admin bila ada
        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_owner') THEN
                    GRANT ALL ON PROCEDURE public.sp_mark_rental_no_show(BIGINT, BIGINT, TEXT) TO role_rev_owner;
                    GRANT ALL ON PROCEDURE public.sp_release_no_show_bookings() TO role_rev_owner;
                END IF;
                IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
                    GRANT ALL ON PROCEDURE public.sp_mark_rental_no_show(BIGINT, BIGINT, TEXT) TO role_rev_admin;
                    GRANT ALL ON PROCEDURE public.sp_release_no_show_bookings() TO role_rev_admin;
                END IF;
            END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP PROCEDURE IF EXISTS public.sp_release_no_show_bookings();
            DROP PROCEDURE IF EXISTS public.sp_mark_rental_no_show(BIGINT, BIGINT, TEXT);
        SQL);
    }
};
