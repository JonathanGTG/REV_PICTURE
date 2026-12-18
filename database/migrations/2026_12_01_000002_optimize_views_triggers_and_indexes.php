<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Pastikan kolom B2B pada customer_profiles, kolom DP pada rental_orders,
        // serta constraint status pembayaran sudah tersedia sebelum pembuatan View & Trigger.
        DB::unprepared(<<<'SQL'
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS customer_type VARCHAR(25) NOT NULL DEFAULT 'personal';
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS company_name VARCHAR(150);
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS company_npwp VARCHAR(40);
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS pic_position VARCHAR(80);
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS corporate_po_number VARCHAR(100);
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS corporate_doc_url VARCHAR(255);
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS is_corporate_verified BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS corporate_verified_by_user_id BIGINT REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE rental_orders ADD COLUMN IF NOT EXISTS dp_amount_required NUMERIC(12, 2) NOT NULL DEFAULT 0;
ALTER TABLE rental_orders ADD COLUMN IF NOT EXISTS dp_paid_amount NUMERIC(12, 2) NOT NULL DEFAULT 0;
ALTER TABLE rental_orders ADD COLUMN IF NOT EXISTS balance_due NUMERIC(12, 2) NOT NULL DEFAULT 0;

ALTER TABLE rental_orders DROP CONSTRAINT IF EXISTS rental_orders_payment_status_check;
ALTER TABLE rental_orders ADD CONSTRAINT rental_orders_payment_status_check
    CHECK (payment_status IN ('unpaid', 'dp_paid', 'fully_paid', 'paid', 'refunded', 'forfeited'));

ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_payment_type_check;
ALTER TABLE payments ADD CONSTRAINT payments_payment_type_check
    CHECK (payment_type IN (
        'down_payment_60', 'down_payment_50', 'final_settlement',
        'full_payment', 'late_fee_payment', 'claim_payment',
        'cancellation_refund', 'incident_refund'
    ));
SQL);

        // =====================================================================
        // 1. PERBAIKAN TRIGGER PEMBAYARAN: fn_sync_order_payment_stages()
        // Hanya menghitung pembayaran pokok sewa (DP & Pelunasan), mengabaikan
        // denda keterlambatan, klaim kerusakan, maupun transaksi refund batal.
        // =====================================================================
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_sync_order_payment_stages()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_total_paid     NUMERIC(12, 2);
    v_order_total    NUMERIC(12, 2);
    v_required_dp    NUMERIC(12, 2);
    v_new_status     VARCHAR(20);
BEGIN
    -- Abaikan pembayaran non-pokok sewa (denda terlambat, klaim kerusakan, refund)
    IF NEW.payment_type NOT IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment') THEN
        RETURN NEW;
    END IF;

    SELECT total_amount, dp_amount_required
    INTO v_order_total, v_required_dp
    FROM rental_orders WHERE id = NEW.rental_order_id;

    -- Hitung total pembayaran pokok sewa berstatus verified untuk order ini
    SELECT COALESCE(SUM(amount), 0) INTO v_total_paid
    FROM payments
    WHERE rental_order_id = NEW.rental_order_id
      AND status = 'verified'
      AND payment_type IN ('down_payment_60', 'down_payment_50', 'final_settlement', 'full_payment');

    IF v_total_paid >= v_order_total AND v_order_total > 0 THEN
        v_new_status := 'fully_paid';
    ELSIF v_total_paid >= v_required_dp AND v_required_dp > 0 THEN
        v_new_status := 'dp_paid';
    ELSE
        v_new_status := 'unpaid';
    END IF;

    UPDATE rental_orders
    SET dp_paid_amount = LEAST(v_total_paid, CASE WHEN v_required_dp > 0 THEN v_required_dp ELSE v_order_total END),
        balance_due    = GREATEST(v_order_total - v_total_paid, 0),
        payment_status = v_new_status,
        updated_at     = NOW()
    WHERE id = NEW.rental_order_id;

    -- Jika status berubah menjadi dp_paid atau fully_paid, otomatis confirm unit & sub-rentals
    IF v_new_status IN ('dp_paid', 'fully_paid') THEN
        UPDATE rentals
        SET status = 'confirmed', updated_at = NOW()
        WHERE rental_order_id = NEW.rental_order_id AND status = 'pending_payment';

        UPDATE rental_unit_allocations rua
        SET allocation_status = 'confirmed', updated_at = NOW()
        FROM rental_items ri
        JOIN rentals r ON r.id = ri.rental_id
        WHERE rua.rental_item_id = ri.id
          AND r.rental_order_id = NEW.rental_order_id
          AND rua.allocation_status = 'held';
    END IF;

    RETURN NEW;
END;
$function$;
SQL);

        // =====================================================================
        // 2. PERBAIKAN TRIGGER SERAH TERIMA: fn_validate_subrental_pickup()
        // Memastikan seluruh dokumen jaminan milik 1 nama identitas yang sama
        // (COUNT(DISTINCT UPPER(TRIM(holder_name))) = 1, bukan sekadar >= 1).
        // =====================================================================
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_validate_subrental_pickup()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_payment_status     VARCHAR(20);
    v_pickup_photo       VARCHAR(255);
    v_doc_count          INT;
    v_name_count         INT;
    v_required_crews     INT;
    v_assigned_crews     INT;
    v_customer_type      VARCHAR(25);
    v_is_corp_verified   BOOLEAN;
BEGIN
    IF NEW.status = 'active_rented' AND (OLD.status IS DISTINCT FROM 'active_rented') THEN
        SELECT ro.payment_status, ro.pickup_photo_path,
               COALESCE(cp.customer_type, 'personal'),
               COALESCE(cp.is_corporate_verified, FALSE)
        INTO v_payment_status, v_pickup_photo,
             v_customer_type, v_is_corp_verified
        FROM rental_orders ro
        LEFT JOIN customer_profiles cp ON cp.id = ro.customer_profile_id
        WHERE ro.id = NEW.rental_order_id;

        IF v_customer_type = 'personal' AND v_payment_status NOT IN ('fully_paid', 'paid') THEN
            RAISE EXCEPTION 'Pengambilan alat ditolak: Sisa pelunasan 40%% belum lunas (Status: %). Pelanggan personal wajib melunasi 100%% di kasir sebelum serah terima alat (Pasal 2.3).', v_payment_status;
        END IF;

        IF v_customer_type IN ('production_house', 'corporate_agency') AND v_payment_status NOT IN ('dp_paid', 'fully_paid', 'paid') THEN
            RAISE EXCEPTION 'Pengambilan alat ditolak: Minimal Booking Fee (DP 60%%) wajib terverifikasi untuk klien institusi/korporat.';
        END IF;

        IF v_pickup_photo IS NULL OR TRIM(v_pickup_photo) = '' THEN
            RAISE EXCEPTION 'Pengambilan alat ditolak: Foto penyewa saat pengambilan wajib tercatat (Pasal 1.2).';
        END IF;

        IF v_customer_type IN ('production_house', 'corporate_agency') AND v_is_corp_verified = TRUE THEN
            NULL;
        ELSE
            SELECT COUNT(*), COUNT(DISTINCT UPPER(TRIM(holder_name)))
            INTO v_doc_count, v_name_count
            FROM rental_collaterals
            WHERE rental_order_id = NEW.rental_order_id
              AND status = 'held_at_store';

            IF v_doc_count < 4 THEN
                RAISE EXCEPTION 'Pengambilan alat ditolak: Wajib menyerahkan minimal 4 dokumen fisik jaminan (Pasal 1.1). Saat ini baru % dokumen ditahan di brankas toko.', v_doc_count;
            END IF;

            IF v_name_count > 1 THEN
                RAISE EXCEPTION 'Pengambilan alat ditolak: Seluruh dokumen jaminan fisik wajib atas 1 nama identitas yang sama (Pasal 1.1). Ditemukan % nama berbeda.', v_name_count;
            END IF;
        END IF;

        SELECT COALESCE(SUM(p.required_crew_count * ri.quantity), 0)::INT
        INTO v_required_crews
        FROM rental_items ri
        JOIN products p ON p.id = ri.product_id
        WHERE ri.rental_id = NEW.id;

        IF v_required_crews > 0 THEN
            SELECT COUNT(*)::INT
            INTO v_assigned_crews
            FROM rental_crew_assignments rca
            WHERE rca.rental_id = NEW.id
              AND rca.assignment_status IN ('assigned', 'on_duty')
              AND rca.confirmation_status <> 'declined';

            IF v_assigned_crews < v_required_crews THEN
                RAISE EXCEPTION 'Pengambilan alat ditolak: Pesanan ini mewajibkan % orang Crew/Pengawal aktif, namun baru % orang yang siap ditugaskan.', v_required_crews, v_assigned_crews;
            END IF;

            UPDATE rental_crew_assignments
            SET assignment_status = 'on_duty', updated_at = NOW()
            WHERE rental_id = NEW.id AND assignment_status = 'assigned';
        END IF;
    END IF;

    RETURN NEW;
END;
$function$;
SQL);

        // =====================================================================
        // 3. HAPUS 9 SQL VIEW YANG TIDAK TERPAKAI / DUPLIKAT (DARI 21 -> 12 VIEW)
        // =====================================================================
        $unusedViews = [
            'v_active_rentals_and_collaterals',
            'v_active_rentals_monitoring',
            'v_catalog_inventory_summary',
            'v_collateral_vault_status',
            'v_overdue_rentals_penalty',
            'v_owner_monthly_cashflow',
            'v_product_bundle_composition',
            'v_product_utilization_ranking',
            'v_upcoming_rentals_schedule',
        ];
        foreach ($unusedViews as $vw) {
            DB::statement("DROP VIEW IF EXISTS public.{$vw}");
        }

        // =====================================================================
        // 4. PERBAIKAN MISS LOGIC PADA VIEW REGULER YANG AKTIF DIPAKAI
        // =====================================================================

        // 4a. v_owner_financial_summary_monthly: Masukkan 'rental_settlement' (pelunasan 40%) ke rental_revenue
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW public.v_owner_financial_summary_monthly AS
 WITH monthly_income AS (
         SELECT to_char((ft.transaction_date AT TIME ZONE 'Asia/Jakarta'::text), 'YYYY-MM'::text) AS month_period,
            sum(
                CASE
                    WHEN ft.category::text = ANY (ARRAY['rental_payment'::character varying, 'rental_down_payment'::character varying, 'rental_settlement'::character varying, 'rental_revenue'::character varying]::text[]) THEN ft.amount
                    ELSE 0::numeric
                END) AS rental_revenue,
            sum(
                CASE
                    WHEN ft.category::text = ANY (ARRAY['late_fee'::character varying, 'late_fee_revenue'::character varying]::text[]) THEN ft.amount
                    ELSE 0::numeric
                END) AS late_fee_revenue,
            sum(
                CASE
                    WHEN ft.category::text = ANY (ARRAY['damage_claim'::character varying, 'claim_compensation'::character varying]::text[]) THEN ft.amount
                    ELSE 0::numeric
                END) AS claim_revenue,
            sum(ft.amount) AS total_income
           FROM financial_transactions ft
          WHERE ft.type::text = 'income'::text
          GROUP BY (to_char((ft.transaction_date AT TIME ZONE 'Asia/Jakarta'::text), 'YYYY-MM'::text))
        ), monthly_expense AS (
         SELECT to_char((ft.transaction_date AT TIME ZONE 'Asia/Jakarta'::text), 'YYYY-MM'::text) AS month_period,
            sum(ft.amount) AS total_expense
           FROM financial_transactions ft
          WHERE ft.type::text = 'expense'::text
          GROUP BY (to_char((ft.transaction_date AT TIME ZONE 'Asia/Jakarta'::text), 'YYYY-MM'::text))
        )
 SELECT COALESCE(i.month_period, e.month_period) AS month_period,
    COALESCE(i.rental_revenue, 0::numeric) AS rental_revenue,
    COALESCE(i.late_fee_revenue, 0::numeric) AS late_fee_revenue,
    COALESCE(i.claim_revenue, 0::numeric) AS claim_revenue,
    COALESCE(i.total_income, 0::numeric) AS total_gross_income,
    COALESCE(e.total_expense, 0::numeric) AS total_operating_expense,
    COALESCE(i.total_income, 0::numeric) - COALESCE(e.total_expense, 0::numeric) AS net_profit
   FROM monthly_income i
     FULL JOIN monthly_expense e ON e.month_period = i.month_period
  ORDER BY (COALESCE(i.month_period, e.month_period)) DESC;
SQL);

        // 4b. v_pending_settlement_rentals: Kecualikan sub-rental yang sudah expired atau cancelled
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
   FROM rental_orders ro
     LEFT JOIN customer_profiles cp ON ro.customer_profile_id = cp.id
     JOIN rentals r ON r.rental_order_id = ro.id
  WHERE (ro.payment_status::text = ANY (ARRAY['dp_paid'::character varying, 'unpaid'::character varying]::text[]))
    AND (r.status::text <> ALL (ARRAY['expired'::character varying, 'cancelled'::character varying]::text[]))
  GROUP BY ro.id, ro.order_code, ro.channel, cp.customer_type, cp.company_name, cp.full_name, ro.walkin_customer_name, cp.phone_whatsapp, ro.walkin_customer_phone, ro.total_amount, ro.dp_amount_required, ro.dp_paid_amount, ro.balance_due, ro.payment_status;
SQL);

        // 4c. v_daily_operational_schedule: Kecualikan sub-rental expired & cancelled
        DB::unprepared(<<<'SQL'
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
   FROM rentals r
     JOIN rental_orders ro ON ro.id = r.rental_order_id
     LEFT JOIN customer_profiles cp ON cp.id = ro.customer_profile_id
     JOIN rental_items ri ON ri.rental_id = r.id
     JOIN products p ON p.id = ri.product_id
     LEFT JOIN rental_unit_allocations rua ON rua.rental_item_id = ri.id
     LEFT JOIN product_units pu ON pu.id = rua.product_unit_id
  WHERE (r.start_at AT TIME ZONE 'Asia/Jakarta'::text)::date = (now() AT TIME ZONE 'Asia/Jakarta'::text)::date
    AND (r.status::text <> ALL (ARRAY['expired'::character varying, 'cancelled'::character varying]::text[]))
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
   FROM rentals r
     JOIN rental_orders ro ON ro.id = r.rental_order_id
     LEFT JOIN customer_profiles cp ON cp.id = ro.customer_profile_id
     JOIN rental_items ri ON ri.rental_id = r.id
     JOIN products p ON p.id = ri.product_id
     LEFT JOIN rental_unit_allocations rua ON rua.rental_item_id = ri.id
     LEFT JOIN product_units pu ON pu.id = rua.product_unit_id
  WHERE (r.due_at AT TIME ZONE 'Asia/Jakarta'::text)::date = (now() AT TIME ZONE 'Asia/Jakarta'::text)::date
    AND (r.status::text <> ALL (ARRAY['expired'::character varying, 'cancelled'::character varying]::text[]));
SQL);

        // 4d. v_package_stock_availability: Kurangi unit yang sedang disewa (picked_up)
        DB::unprepared(<<<'SQL'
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
                         FROM rental_unit_allocations rua
                         WHERE rua.product_unit_id = pu.id
                           AND rua.allocation_status::text = 'picked_up'::text
                     ) THEN 1
                    ELSE NULL::integer
                END) AS available_units
           FROM package_items pi
             JOIN products comp ON comp.id = pi.component_product_id
             LEFT JOIN product_units pu ON pu.product_id = comp.id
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
   FROM products pkg
     JOIN component_stock cs ON cs.package_product_id = pkg.id
  GROUP BY pkg.id, pkg.name;
SQL);

        // 4e. v_customer_rental_reputation: Hindari duplikasi SUM(ro.total_amount) akibat multi sub-rental & abaikan order unpaid/batal
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW public.v_customer_rental_reputation AS
 WITH order_stats AS (
         SELECT ro.customer_profile_id,
            count(ro.id) FILTER (WHERE ro.payment_status::text = ANY (ARRAY['dp_paid'::character varying, 'fully_paid'::character varying, 'paid'::character varying]::text[])) AS valid_orders_count,
            COALESCE(sum(ro.total_amount) FILTER (WHERE ro.payment_status::text = ANY (ARRAY['dp_paid'::character varying, 'fully_paid'::character varying, 'paid'::character varying]::text[])), 0::numeric) AS lifetime_spending
           FROM rental_orders ro
          GROUP BY ro.customer_profile_id
        ), rental_stats AS (
         SELECT ro.customer_profile_id,
            count(r.id) FILTER (WHERE r.status::text = 'completed'::text) AS successful_returns_count,
            count(r.id) FILTER (WHERE r.late_fee_amount > 0::numeric) AS late_incidents_count
           FROM rental_orders ro
             JOIN rentals r ON r.rental_order_id = ro.id
          GROUP BY ro.customer_profile_id
        )
 SELECT u.id AS user_id,
    cp.id AS customer_profile_id,
    cp.full_name,
    cp.nik,
    cp.phone_whatsapp,
    cp.instagram_handle,
    COALESCE(os.valid_orders_count, 0::bigint) AS total_orders_count,
    COALESCE(rs.successful_returns_count, 0::bigint) AS successful_returns_count,
    COALESCE(rs.late_incidents_count, 0::bigint) AS late_incidents_count,
    COALESCE(os.lifetime_spending, 0::numeric) AS lifetime_spending,
        CASE
            WHEN cp.is_blacklisted THEN 'BLACKLISTED'::text
            WHEN COALESCE(os.valid_orders_count, 0::bigint) >= 10 THEN 'PLATINUM VIP'::text
            WHEN COALESCE(os.valid_orders_count, 0::bigint) >= 5 THEN 'GOLD REGULAR'::text
            ELSE 'STANDARD'::text
        END AS customer_tier,
    cp.is_blacklisted
   FROM users u
     JOIN customer_profiles cp ON cp.user_id = u.id
     LEFT JOIN order_stats os ON os.customer_profile_id = cp.id
     LEFT JOIN rental_stats rs ON rs.customer_profile_id = cp.id;
SQL);

        // 4f. v_top_rented_products: Hanya hitung rental valid yang telah terkonfirmasi/aktif/selesai
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW public.v_top_rented_products AS
 WITH valid_items AS (
         SELECT ri.product_id,
            ri.quantity,
            ri.line_total,
            r.id AS rental_id,
            r.duration_type
           FROM rental_items ri
             JOIN rentals r ON r.id = ri.rental_id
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
    COALESCE(sum(vi.line_total), 0::numeric) AS gross_rental_revenue
   FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN valid_items vi ON vi.product_id = p.id
  GROUP BY p.id, p.name, c.name;
SQL);

        // =====================================================================
        // 5. TAMBAHKAN COMPOSITE B-TREE INDEXES UNTUK QUERY REAL-TIME CEPAT
        // =====================================================================
        DB::statement('CREATE INDEX IF NOT EXISTS idx_rentals_order_status ON public.rentals (rental_order_id, status)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_rentals_status_due_at ON public.rentals (status, due_at)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_rental_orders_payment_created ON public.rental_orders (payment_status, created_at DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_fin_tx_type_date ON public.financial_transactions (type, transaction_date DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payments_order_status_type ON public.payments (rental_order_id, status, payment_type)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_allocations_item_status ON public.rental_unit_allocations (rental_item_id, allocation_status)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_activity_logs_table_created ON public.activity_logs (table_name, created_at DESC)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS public.idx_rentals_order_status');
        DB::statement('DROP INDEX IF EXISTS public.idx_rentals_status_due_at');
        DB::statement('DROP INDEX IF EXISTS public.idx_rental_orders_payment_created');
        DB::statement('DROP INDEX IF EXISTS public.idx_fin_tx_type_date');
        DB::statement('DROP INDEX IF EXISTS public.idx_payments_order_status_type');
        DB::statement('DROP INDEX IF EXISTS public.idx_allocations_item_status');
        DB::statement('DROP INDEX IF EXISTS public.idx_activity_logs_table_created');
    }
};
