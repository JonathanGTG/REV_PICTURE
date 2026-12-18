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

        // =========================================================================
        // 1. DDL FIX: Contradictory FK (NOT NULL column with ON DELETE SET NULL)
        // =========================================================================
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rental_crew_assignments
                DROP CONSTRAINT IF EXISTS rental_crew_assignments_assigned_by_owner_id_fkey;

            ALTER TABLE public.rental_crew_assignments
                ADD CONSTRAINT rental_crew_assignments_assigned_by_owner_id_fkey
                FOREIGN KEY (assigned_by_owner_id)
                REFERENCES public.users(id)
                ON DELETE RESTRICT;
        SQL);

        // =========================================================================
        // 2. STORED PROCEDURE & TRIGGER LOGIC FIXES
        // =========================================================================

        // 2A. sp_cancel_rental_order:
        //     - Reject already cancelled/expired/no_show orders
        //     - Do NOT mark unpaid orders (v_paid_total = 0) as 'forfeited'
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_cancel_rental_order(
                IN p_rental_order_id bigint,
                IN p_actor_user_id bigint,
                IN p_cancellation_type character varying DEFAULT 'customer_cancel'::character varying,
                IN p_reason text DEFAULT 'Dibatalkan oleh pelanggan'::text
            )
            LANGUAGE plpgsql SECURITY DEFINER
            SET search_path TO 'public'
            AS $$
            DECLARE
                v_is_internal     BOOLEAN := FALSE;
                v_calc            RECORD;
                v_blocked_count   INT;
                v_order_code      VARCHAR(40);
                v_customer_id     BIGINT;
                v_actor_role      VARCHAR(20);
                v_session_uid     BIGINT;
                v_paid_total      NUMERIC(12, 2);
                v_effective_fee   NUMERIC(12, 2);
                v_effective_ref   NUMERIC(12, 2);
            BEGIN
                v_session_uid := NULLIF(current_setting('app.current_user_id', true), '')::bigint;

                -- 1. Validasi keberadaan & kunci baris order
                SELECT order_code, customer_id
                INTO v_order_code, v_customer_id
                FROM public.rental_orders
                WHERE id = p_rental_order_id
                FOR UPDATE;

                IF v_order_code IS NULL THEN
                    RAISE EXCEPTION 'Order rental dengan ID % tidak ditemukan.', p_rental_order_id;
                END IF;

                -- 2. Validasi otorisasi pemanggil
                SELECT role INTO v_actor_role FROM public.users WHERE id = COALESCE(v_session_uid, p_actor_user_id);

                IF v_actor_role = 'customer' THEN
                    IF v_customer_id IS DISTINCT FROM COALESCE(v_session_uid, p_actor_user_id) THEN
                        RAISE EXCEPTION 'Akses Ditolak: Pelanggan hanya dapat membatalkan pesanan miliknya sendiri.';
                    END IF;
                    IF p_cancellation_type <> 'customer_cancel' THEN
                        RAISE EXCEPTION 'Akses Ditolak: Pelanggan tidak berhak memilih tipe pembatalan %.', p_cancellation_type;
                    END IF;
                ELSIF v_actor_role NOT IN ('admin', 'owner') THEN
                    RAISE EXCEPTION 'Akses Ditolak: Role % tidak berhak membatalkan pesanan.', COALESCE(v_actor_role, 'unknown');
                END IF;

                -- 3. Tolak jika order sudah serah terima / selesai / sudah dibatalkan / expired / no_show
                SELECT COUNT(*) INTO v_blocked_count
                FROM public.rentals
                WHERE rental_order_id = p_rental_order_id
                  AND status IN ('active_rented', 'partial_return', 'completed', 'cancelled', 'expired', 'no_show');

                IF v_blocked_count > 0 THEN
                    RAISE EXCEPTION 'Pembatalan ditolak: Pesanan sudah aktif, selesai, kedaluwarsa, no-show, atau sudah dibatalkan sebelumnya.';
                END IF;

                IF p_cancellation_type = 'store_internal_incident' THEN
                    v_is_internal := TRUE;
                END IF;

                -- 4. Hitung total pembayaran terverifikasi & kalkulasi denda/refund
                SELECT COALESCE(SUM(p.amount), 0)
                INTO v_paid_total
                FROM public.payments p
                WHERE p.rental_order_id = p_rental_order_id
                  AND p.status = 'verified'
                  AND p.payment_type IN ('full_payment', 'down_payment_60', 'down_payment_50', 'final_settlement');

                SELECT * INTO v_calc FROM public.fn_calculate_cancellation_fee(p_rental_order_id, NOW(), v_is_internal);

                IF v_paid_total <= 0 THEN
                    v_effective_fee := 0;
                    v_effective_ref := 0;
                ELSE
                    v_effective_fee := LEAST(v_paid_total, COALESCE(v_calc.fee_amount, 0));
                    v_effective_ref := COALESCE(v_calc.refund_amount, 0);
                END IF;

                -- 5. Catat riwayat pembatalan di rental_cancellations
                INSERT INTO public.rental_cancellations (
                    rental_order_id, cancellation_type, cancelled_at,
                    days_before_start, fee_percentage, fee_amount, refund_amount,
                    reason, processed_by_admin_id
                ) VALUES (
                    p_rental_order_id, p_cancellation_type, NOW(),
                    COALESCE(v_calc.days_before, 0),
                    CASE WHEN v_paid_total <= 0 THEN 0 ELSE COALESCE(v_calc.fee_percentage, 0) END,
                    v_effective_fee,
                    v_effective_ref,
                    p_reason,
                    p_actor_user_id
                );

                -- 6. Bebaskan unit fisik yang di-hold / confirmed
                UPDATE public.rental_unit_allocations rua
                SET allocation_status = 'released', updated_at = NOW()
                FROM public.rental_items ri
                JOIN public.rentals r ON r.id = ri.rental_id
                WHERE rua.rental_item_id = ri.id
                  AND r.rental_order_id = p_rental_order_id
                  AND rua.allocation_status IN ('held', 'confirmed');

                -- 7. Bebaskan tugas kru/operator
                UPDATE public.rental_crew_assignments rca
                SET assignment_status = 'released', updated_at = NOW()
                FROM public.rentals r
                WHERE rca.rental_id = r.id
                  AND r.rental_order_id = p_rental_order_id
                  AND rca.assignment_status IN ('assigned', 'on_duty');

                -- 8. Update status rentals menjadi cancelled
                UPDATE public.rentals
                SET status = 'cancelled', updated_at = NOW()
                WHERE rental_order_id = p_rental_order_id
                  AND status IN ('pending_payment', 'confirmed');

                -- 9. Lepaskan dokumen jaminan jika sudah sempat dititipkan di toko
                UPDATE public.rental_collaterals
                SET status = 'returned',
                    returned_at = NOW(),
                    handled_by_admin_id = p_actor_user_id
                WHERE rental_order_id = p_rental_order_id
                  AND status = 'held_at_store';

                -- 10. Perbarui status pembayaran & reset balance_due = 0
                IF v_effective_ref > 0 THEN
                    INSERT INTO public.payments (
                        rental_order_id, payment_type, method, amount,
                        status, verified_by_admin_id, paid_at, notes,
                        created_at, updated_at
                    ) VALUES (
                        p_rental_order_id,
                        CASE WHEN v_is_internal THEN 'incident_refund' ELSE 'cancellation_refund' END,
                        'transfer',
                        v_effective_ref,
                        'verified',
                        p_actor_user_id,
                        NOW(),
                        CONCAT('Refund pembatalan Order ', v_order_code, ' (Denda: ', COALESCE(v_calc.fee_percentage, 0), '%)'),
                        NOW(),
                        NOW()
                    );

                    UPDATE public.rental_orders
                    SET payment_status = 'refunded',
                        balance_due = 0,
                        updated_at = NOW()
                    WHERE id = p_rental_order_id;
                ELSIF v_paid_total > 0 AND v_effective_fee > 0 THEN
                    UPDATE public.rental_orders
                    SET payment_status = 'forfeited',
                        balance_due = 0,
                        updated_at = NOW()
                    WHERE id = p_rental_order_id;
                ELSE
                    UPDATE public.rental_orders
                    SET payment_status = 'unpaid',
                        balance_due = 0,
                        updated_at = NOW()
                    WHERE id = p_rental_order_id;
                END IF;

                -- 11. Catat ke audit trail
                INSERT INTO public.activity_logs (
                    table_name, record_id, action, new_data, description, performed_by_user_id, created_at
                ) VALUES (
                    'rental_orders',
                    p_rental_order_id,
                    'UPDATE',
                    jsonb_build_object(
                        'event', 'cancellation',
                        'fee_pct', CASE WHEN v_paid_total <= 0 THEN 0 ELSE COALESCE(v_calc.fee_percentage, 0) END,
                        'fee_amount', v_effective_fee,
                        'refund_amount', v_effective_ref,
                        'reason', p_reason
                    ),
                    CONCAT('Pembatalan Order ', v_order_code, ' berhasil diproses. Biaya batal: Rp ', TO_CHAR(v_effective_fee, 'FM999,999,999'), ', Refund: Rp ', TO_CHAR(v_effective_ref, 'FM999,999,999')),
                    p_actor_user_id,
                    NOW()
                );

                RAISE NOTICE 'Order % berhasil dibatalkan. Fee: %, Refund: %', v_order_code, v_effective_fee, v_effective_ref;
            END;
            $$;
        SQL);

        // 2B. sp_apply_daily_overdue_penalties:
        //     - Transition payment_status out of 'fully_paid'/'paid' when balance_due increases > 0
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_apply_daily_overdue_penalties(IN p_admin_id bigint DEFAULT 1)
            LANGUAGE plpgsql
            AS $$
            DECLARE
                r_rental RECORD;
                v_calc RECORD;
                v_delta NUMERIC(12, 2);
                v_updated_count INT := 0;
            BEGIN
                FOR r_rental IN
                    SELECT r.id, r.rental_order_id, r.sub_booking_code, r.subtotal, r.late_fee_amount, r.damage_fee_amount, r.due_at
                    FROM public.rentals r
                    WHERE r.status IN ('active_rented', 'partial_return')
                      AND r.due_at < NOW()
                    FOR UPDATE OF r SKIP LOCKED
                LOOP
                    PERFORM 1 FROM public.rental_orders WHERE id = r_rental.rental_order_id FOR UPDATE;

                    SELECT * INTO v_calc FROM public.fn_calculate_late_fee(r_rental.id, NOW());

                    IF v_calc.late_fee_amount > r_rental.late_fee_amount THEN
                        v_delta := v_calc.late_fee_amount - r_rental.late_fee_amount;

                        UPDATE public.rentals
                        SET late_fee_amount = v_calc.late_fee_amount,
                            total_amount    = subtotal + v_calc.late_fee_amount + damage_fee_amount,
                            updated_at      = NOW()
                        WHERE id = r_rental.id;

                        UPDATE public.rental_orders
                        SET total_amount = total_amount + v_delta,
                            balance_due  = balance_due + v_delta,
                            payment_status = CASE
                                WHEN payment_status IN ('fully_paid', 'paid') AND (balance_due + v_delta) > 0 THEN
                                    CASE
                                        WHEN dp_paid_amount >= dp_amount_required AND dp_amount_required > 0 THEN 'dp_paid'
                                        ELSE 'unpaid'
                                    END
                                ELSE payment_status
                            END,
                            updated_at   = NOW()
                        WHERE id = r_rental.rental_order_id;

                        INSERT INTO public.activity_logs (
                            table_name, record_id, action, old_data, new_data, description, performed_by_user_id, created_at
                        ) VALUES (
                            'rentals',
                            r_rental.id,
                            'UPDATE',
                            jsonb_build_object('late_fee_amount', r_rental.late_fee_amount),
                            jsonb_build_object('late_fee_amount', v_calc.late_fee_amount, 'delta', v_delta),
                            CONCAT('Akumulasi denda keterlambatan otomatis pada Sub-Rental ', r_rental.sub_booking_code, ' (+Rp ', TO_CHAR(v_delta, 'FM999,999,999'), ').'),
                            p_admin_id,
                            NOW()
                        );

                        v_updated_count := v_updated_count + 1;
                    END IF;
                END LOOP;

                RAISE NOTICE 'Selesai: % sub-rental terlambat berhasil diakumulasikan dendanya.', v_updated_count;
            END;
            $$;
        SQL);

        // 2C. sp_release_expired_online_holds:
        //     - Filter only orders that STILL have pending_payment rentals (stop endless historical re-scan)
        //     - Use FOR UPDATE SKIP LOCKED for concurrency safety
        //     - Zero out balance_due on expired order
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_release_expired_online_holds()
            LANGUAGE plpgsql SECURITY DEFINER
            SET search_path TO 'public'
            AS $$
            DECLARE
                r_order RECORD;
            BEGIN
                FOR r_order IN
                    SELECT ro.id
                    FROM public.rental_orders ro
                    WHERE ro.channel = 'online'
                      AND ro.payment_status = 'unpaid'
                      AND ro.hold_expires_at IS NOT NULL
                      AND ro.hold_expires_at < NOW()
                      AND EXISTS (
                          SELECT 1
                          FROM public.rentals r
                          WHERE r.rental_order_id = ro.id
                            AND r.status = 'pending_payment'
                      )
                    FOR UPDATE OF ro SKIP LOCKED
                LOOP
                    UPDATE public.rental_unit_allocations rua
                    SET allocation_status = 'released', updated_at = NOW()
                    FROM public.rental_items ri
                    JOIN public.rentals r ON r.id = ri.rental_id
                    WHERE rua.rental_item_id = ri.id
                      AND r.rental_order_id = r_order.id
                      AND rua.allocation_status = 'held';

                    UPDATE public.rental_crew_assignments rca
                    SET assignment_status = 'released', updated_at = NOW()
                    FROM public.rentals r
                    WHERE rca.rental_id = r.id
                      AND r.rental_order_id = r_order.id
                      AND rca.assignment_status = 'assigned';

                    UPDATE public.rentals
                    SET status = 'expired', updated_at = NOW()
                    WHERE rental_order_id = r_order.id
                      AND status = 'pending_payment';

                    UPDATE public.rental_orders
                    SET balance_due = 0, updated_at = NOW()
                    WHERE id = r_order.id
                      AND payment_status = 'unpaid';
                END LOOP;
            END;
            $$;
        SQL);

        // 2D. fn_validate_collateral_release:
        //     - Block release if rental_orders.balance_due > 0 (unpaid balance / late fee)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_validate_collateral_release() RETURNS trigger
            LANGUAGE plpgsql SECURITY DEFINER
            SET search_path TO 'public'
            AS $$
            DECLARE
                v_active_subrentals INT;
                v_unsettled_claims  INT;
                v_balance_due       NUMERIC(12, 2);
            BEGIN
                IF NEW.status = 'returned' AND (OLD.status IS DISTINCT FROM 'returned') THEN
                    SELECT COUNT(*) INTO v_active_subrentals
                    FROM public.rentals
                    WHERE rental_order_id = NEW.rental_order_id
                      AND status IN ('active_rented', 'partial_return');

                    IF v_active_subrentals > 0 THEN
                        RAISE EXCEPTION 'Jaminan tidak dapat dikembalikan: Masih ada sub-rental yang belum diserahkan kembali.';
                    END IF;

                    SELECT COUNT(*) INTO v_unsettled_claims
                    FROM public.damage_claims dc
                    JOIN public.rentals r ON r.id = dc.rental_id
                    WHERE r.rental_order_id = NEW.rental_order_id
                      AND dc.status <> 'settled';

                    IF v_unsettled_claims > 0 THEN
                        RAISE EXCEPTION 'Jaminan ditahan (Pasal 4.5): Masih ada klaim ganti rugi kerusakan yang belum lunas.';
                    END IF;

                    SELECT COALESCE(balance_due, 0) INTO v_balance_due
                    FROM public.rental_orders
                    WHERE id = NEW.rental_order_id;

                    IF v_balance_due > 0 THEN
                        RAISE EXCEPTION 'Jaminan tidak dapat dikembalikan: Masih ada sisa tagihan/denda sebesar Rp % yang belum dilunasi.', TO_CHAR(v_balance_due, 'FM999,999,999');
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$;
        SQL);

        // 2E. sp_payout_crew_honorarium:
        //     - Reject payout if assignment_status = 'released'
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_payout_crew_honorarium(
                IN p_assignment_id bigint,
                IN p_owner_id bigint,
                IN p_payment_method character varying DEFAULT 'transfer'::character varying
            )
            LANGUAGE plpgsql
            AS $$
            DECLARE
                v_owner_role VARCHAR(20);
                v_amount NUMERIC(12, 2);
                v_crew_name VARCHAR(150);
                v_rental_id BIGINT;
                v_payout_status VARCHAR(20);
                v_assign_status VARCHAR(20);
                v_tx_id BIGINT;
            BEGIN
                SELECT role INTO v_owner_role FROM public.users WHERE id = p_owner_id;
                IF v_owner_role IS NULL OR v_owner_role <> 'owner' THEN
                    RAISE EXCEPTION 'Akses Ditolak: User ID % bukan Owner. Hanya Owner yang memiliki hak otorisasi pengeluaran kas kru.', p_owner_id;
                END IF;

                SELECT a.agreed_crew_honorarium, u.name, a.rental_id, a.payout_status, a.assignment_status
                INTO v_amount, v_crew_name, v_rental_id, v_payout_status, v_assign_status
                FROM public.rental_crew_assignments a
                JOIN public.users u ON u.id = a.crew_user_id
                WHERE a.id = p_assignment_id
                FOR UPDATE OF a;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Data penugasan kru ID #% tidak ditemukan.', p_assignment_id;
                END IF;

                IF v_assign_status = 'released' THEN
                    RAISE EXCEPTION 'Pencairan ditolak: Penugasan kru % sudah berstatus released (dibatalkan).', v_crew_name;
                END IF;

                IF v_payout_status = 'paid' THEN
                    RAISE EXCEPTION 'Honorarium untuk kru % pada penugasan ini sudah dibayarkan (lunas).', v_crew_name;
                END IF;

                IF v_amount <= 0 THEN
                    RAISE EXCEPTION 'Nominal honorarium masih Rp 0. Owner harus menyepakati nominal honor terlebih dahulu sebelum pencairan.';
                END IF;

                INSERT INTO public.financial_transactions (
                    type, category, reference_type, reference_id,
                    amount, description, transaction_date, recorded_by_user_id
                ) VALUES (
                    'expense',
                    'crew_honorarium',
                    'rental_crew_assignments',
                    p_assignment_id,
                    v_amount,
                    'Pencairan honorarium kru freelance (' || v_crew_name || ') untuk rental ID #' || v_rental_id || ' via ' || UPPER(p_payment_method),
                    NOW(),
                    p_owner_id
                ) RETURNING id INTO v_tx_id;

                UPDATE public.rental_crew_assignments
                SET payout_status = 'paid',
                    payout_approved_by_owner_id = p_owner_id,
                    payout_date = NOW(),
                    payout_financial_tx_id = v_tx_id,
                    updated_at = NOW()
                WHERE id = p_assignment_id;
            END;
            $$;
        SQL);

        // =========================================================================
        // 3. VIEW FIXES & SECURITY_INVOKER = TRUE ON ALL 14 VIEWS
        // =========================================================================

        // 3A. v_equipment_utilization_rate: fix fan-out revenue double-counting
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW public.v_equipment_utilization_rate AS
            WITH item_alloc_counts AS (
                SELECT rental_item_id, COUNT(*) AS alloc_count
                FROM public.rental_unit_allocations
                WHERE allocation_status <> 'released'
                GROUP BY rental_item_id
            ),
            completed_allocations AS (
                SELECT rua.id AS allocation_id,
                       rua.product_unit_id,
                       r.rental_days_count,
                       ROUND(ri.line_total / GREATEST(COALESCE(iac.alloc_count, 1), 1), 2) AS unit_allocated_revenue,
                       r.returned_at
                FROM public.rental_unit_allocations rua
                JOIN public.rental_items ri ON ri.id = rua.rental_item_id
                JOIN public.rentals r ON r.id = ri.rental_id
                LEFT JOIN item_alloc_counts iac ON iac.rental_item_id = ri.id
                WHERE r.status = 'completed'
                  AND rua.allocation_status <> 'released'
            )
            SELECT pu.id AS product_unit_id,
                   pu.unit_code,
                   pu.serial_number,
                   p.name AS product_name,
                   c.name AS category_name,
                   pu.condition_status,
                   COUNT(ca.allocation_id) AS total_rented_times,
                   COALESCE(SUM(ca.rental_days_count), 0::bigint) AS total_rented_days,
                   COALESCE(SUM(ca.unit_allocated_revenue), 0::numeric) AS total_revenue_generated,
                   MAX(ca.returned_at) AS last_returned_at
            FROM public.product_units pu
            JOIN public.products p ON p.id = pu.product_id
            JOIN public.categories c ON c.id = p.category_id
            LEFT JOIN completed_allocations ca ON ca.product_unit_id = pu.id
            GROUP BY pu.id, pu.unit_code, pu.serial_number, p.name, c.name, pu.condition_status;
        SQL);

        // 3B. v_corporate_client_portfolio: exclude cancelled / expired / no_show orders
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW public.v_corporate_client_portfolio AS
            WITH valid_orders AS (
                SELECT ro.id,
                       ro.customer_profile_id,
                       ro.total_amount,
                       ro.balance_due
                FROM public.rental_orders ro
                WHERE ro.payment_status NOT IN ('refunded', 'forfeited')
                  AND EXISTS (
                      SELECT 1
                      FROM public.rentals r
                      WHERE r.rental_order_id = ro.id
                        AND r.status NOT IN ('cancelled', 'expired', 'no_show')
                  )
            )
            SELECT cp.id AS profile_id,
                   cp.customer_type,
                   cp.company_name,
                   cp.company_npwp,
                   cp.full_name AS pic_name,
                   cp.pic_position,
                   cp.phone_whatsapp,
                   cp.corporate_po_number,
                   cp.is_corporate_verified,
                   COUNT(vo.id) AS total_orders,
                   COALESCE(SUM(vo.total_amount), 0::numeric) AS total_business_volume,
                   COALESCE(SUM(vo.balance_due), 0::numeric) AS outstanding_balance
            FROM public.customer_profiles cp
            LEFT JOIN valid_orders vo ON vo.customer_profile_id = cp.id
            WHERE cp.customer_type IN ('production_house', 'corporate_agency')
            GROUP BY cp.id, cp.customer_type, cp.company_name, cp.company_npwp, cp.full_name,
                     cp.pic_position, cp.phone_whatsapp, cp.corporate_po_number, cp.is_corporate_verified;
        SQL);

        // 3C. v_package_stock_availability: check active-now overlap (@> now()) instead of future upper > now()
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW public.v_package_stock_availability AS
            WITH component_stock AS (
                SELECT pi.package_product_id,
                       pi.component_product_id,
                       comp.name AS component_name,
                       pi.quantity AS required_qty,
                       COUNT(pu.id) AS total_owned_units,
                       COUNT(
                           CASE
                               WHEN pu.condition_status = 'available'
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM public.rental_unit_allocations rua
                                    WHERE rua.product_unit_id = pu.id
                                      AND (
                                          rua.allocation_status = 'picked_up'
                                          OR (rua.allocation_status IN ('held', 'confirmed') AND rua.rental_period @> NOW())
                                      )
                                ) THEN 1
                               ELSE NULL
                           END
                       ) AS available_units
                FROM public.package_items pi
                JOIN public.products comp ON comp.id = pi.component_product_id
                LEFT JOIN public.product_units pu ON pu.product_id = comp.id
                GROUP BY pi.package_product_id, pi.component_product_id, comp.name, pi.quantity
            )
            SELECT pkg.id AS package_id,
                   pkg.name AS package_name,
                   COALESCE(MIN(FLOOR(cs.available_units::numeric / cs.required_qty::numeric)), 0::numeric)::integer AS max_packages_ready_to_rent,
                   CASE
                       WHEN COALESCE(MIN(FLOOR(cs.available_units::numeric / cs.required_qty::numeric)), 0::numeric) > 0 THEN 'READY_TO_RENT'
                       ELSE 'OUT_OF_STOCK_OR_RENTED'
                   END AS package_status,
                   STRING_AGG(cs.component_name || ' (Ready: ' || cs.available_units || '/' || cs.required_qty || ')', E'\n' ORDER BY cs.component_name) AS stock_breakdown
            FROM public.products pkg
            JOIN component_stock cs ON cs.package_product_id = pkg.id
            WHERE pkg.is_package = true
              AND pkg.is_active = true
            GROUP BY pkg.id, pkg.name;
        SQL);

        // 3D. v_top_rented_products: COALESCE total_units_rented to 0
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW public.v_top_rented_products AS
            WITH valid_items AS (
                SELECT ri.product_id,
                       ri.quantity,
                       ri.line_total,
                       r.id AS rental_id,
                       r.duration_type
                FROM public.rental_items ri
                JOIN public.rentals r ON r.id = ri.rental_id
                WHERE r.status IN ('confirmed', 'active_rented', 'partial_return', 'completed')
            )
            SELECT p.id AS product_id,
                   p.name AS product_name,
                   c.name AS category_name,
                   COUNT(DISTINCT vi.rental_id) AS total_rental_orders,
                   COALESCE(SUM(vi.quantity), 0::bigint) AS total_units_rented,
                   COUNT(CASE WHEN vi.duration_type = '8_hours' THEN 1 ELSE NULL END) AS count_8_hours,
                   COUNT(CASE WHEN vi.duration_type = '1_day' THEN 1 ELSE NULL END) AS count_1_day,
                   COALESCE(SUM(vi.line_total), 0::numeric) AS gross_rental_revenue,
                   COUNT(CASE WHEN vi.duration_type IS NOT NULL AND vi.duration_type NOT IN ('8_hours', '1_day') THEN 1 ELSE NULL END) AS count_multi_days
            FROM public.products p
            JOIN public.categories c ON c.id = p.category_id
            LEFT JOIN valid_items vi ON vi.product_id = p.id
            GROUP BY p.id, p.name, c.name;
        SQL);

        // 3E. Grant SELECT on v_upcoming_rentals_schedule to owner & admin
        DB::unprepared(<<<'SQL'
            GRANT SELECT ON TABLE public.v_upcoming_rentals_schedule TO role_rev_owner, role_rev_admin;
        SQL);

        // 3F. Enable security_invoker = true on ALL 14 views so RLS is NEVER bypassed
        $views = [
            'v_audit_trail_timeline',
            'v_cancellation_recap',
            'v_corporate_client_portfolio',
            'v_crew_assignments_schedule',
            'v_customer_rental_reputation',
            'v_daily_operational_schedule',
            'v_damage_claims_recap',
            'v_equipment_utilization_rate',
            'v_owner_financial_summary_monthly',
            'v_package_details_pricing',
            'v_package_stock_availability',
            'v_pending_settlement_rentals',
            'v_top_rented_products',
            'v_upcoming_rentals_schedule',
        ];

        foreach ($views as $view) {
            DB::unprepared(<<<SQL
                DO \$\$
                BEGIN
                    IF to_regclass('public.{$view}') IS NOT NULL THEN
                        ALTER VIEW public.{$view} SET (security_invoker = true);
                    END IF;
                END
                \$\$;
            SQL);
        }

        // =========================================================================
        // 4. DCL & RLS HARDENING (ZERO-BREAKAGE FOR LARAVEL FLOWS)
        // =========================================================================

        // 4A. role_rev_guest:
        //     - Prevent registering non-customer roles
        //     - Restrict customer_profiles SELECT to (id, nik) only (no PII dump!)
        //     - Prevent setting is_blacklisted/is_corporate_verified on register
        DB::unprepared(<<<'SQL'
            DROP POLICY IF EXISTS p_users_guest_auth ON public.users;
            DROP POLICY IF EXISTS p_users_guest_select ON public.users;
            DROP POLICY IF EXISTS p_users_guest_insert ON public.users;

            CREATE POLICY p_users_guest_select ON public.users
                FOR SELECT TO role_rev_guest
                USING (true);

            CREATE POLICY p_users_guest_insert ON public.users
                FOR INSERT TO role_rev_guest
                WITH CHECK (role = 'customer');

            REVOKE SELECT ON TABLE public.customer_profiles FROM role_rev_guest;
            GRANT SELECT(id, nik) ON TABLE public.customer_profiles TO role_rev_guest;

            DROP POLICY IF EXISTS p_profiles_guest_register ON public.customer_profiles;
            DROP POLICY IF EXISTS p_profiles_guest_select ON public.customer_profiles;
            DROP POLICY IF EXISTS p_profiles_guest_insert ON public.customer_profiles;

            CREATE POLICY p_profiles_guest_select ON public.customer_profiles
                FOR SELECT TO role_rev_guest
                USING (true);

            CREATE POLICY p_profiles_guest_insert ON public.customer_profiles
                FOR INSERT TO role_rev_guest
                WITH CHECK (is_blacklisted = false AND is_corporate_verified = false);
        SQL);

        // 4B. role_rev_crew:
        //     - Isolate rentals & rental_items to ONLY assigned rentals
        //     - Grant minimal SELECT on customer_profiles (assigned only) & rental_unit_allocations
        //       so security_invoker views (v_crew_assignments_schedule, v_daily_operational_schedule)
        //       work seamlessly while strictly isolating crew data
        DB::unprepared(<<<'SQL'
            DROP POLICY IF EXISTS p_rentals_crew_select ON public.rentals;
            CREATE POLICY p_rentals_crew_select ON public.rentals
                FOR SELECT TO role_rev_crew
                USING (
                    EXISTS (
                        SELECT 1
                        FROM public.rental_crew_assignments rca
                        WHERE rca.rental_id = rentals.id
                          AND rca.crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                    )
                );

            DROP POLICY IF EXISTS p_rental_items_crew_select ON public.rental_items;
            CREATE POLICY p_rental_items_crew_select ON public.rental_items
                FOR SELECT TO role_rev_crew
                USING (
                    EXISTS (
                        SELECT 1
                        FROM public.rental_crew_assignments rca
                        WHERE rca.rental_id = rental_items.rental_id
                          AND rca.crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                    )
                );

            GRANT SELECT(id, full_name, phone_whatsapp) ON TABLE public.customer_profiles TO role_rev_crew;
            GRANT SELECT ON TABLE public.rental_unit_allocations TO role_rev_crew;

            DROP POLICY IF EXISTS p_profiles_crew_assigned_select ON public.customer_profiles;
            CREATE POLICY p_profiles_crew_assigned_select ON public.customer_profiles
                FOR SELECT TO role_rev_crew
                USING (
                    EXISTS (
                        SELECT 1
                        FROM public.rental_orders ro
                        JOIN public.rentals r ON r.rental_order_id = ro.id
                        JOIN public.rental_crew_assignments rca ON rca.rental_id = r.id
                        WHERE ro.customer_profile_id = customer_profiles.id
                          AND rca.crew_user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                    )
                );
        SQL);

        // 4C. role_rev_customer:
        //     - Restrict UPDATE columns on customer_profiles, rental_orders, and rentals
        //       so customers cannot tamper with payment_status, rental status, late_fee_amount,
        //       is_blacklisted, or self-verify is_corporate_verified
        DB::unprepared(<<<'SQL'
            REVOKE UPDATE ON TABLE public.customer_profiles FROM role_rev_customer;
            GRANT UPDATE(
                full_name, nik, phone_whatsapp, instagram_handle, address,
                terms_accepted_at, terms_version, customer_type,
                company_name, company_npwp, pic_position, corporate_po_number,
                corporate_doc_url, is_corporate_verified, updated_at
            ) ON TABLE public.customer_profiles TO role_rev_customer;

            DROP POLICY IF EXISTS p_profiles_customer_update ON public.customer_profiles;
            CREATE POLICY p_profiles_customer_update ON public.customer_profiles
                FOR UPDATE TO role_rev_customer
                USING (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
                WITH CHECK (
                    user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint
                    AND (
                        is_corporate_verified = false
                        OR EXISTS (
                            SELECT 1
                            FROM public.customer_profiles cp_old
                            WHERE cp_old.id = customer_profiles.id
                              AND cp_old.is_corporate_verified = true
                        )
                    )
                );

            REVOKE UPDATE ON TABLE public.rental_orders FROM role_rev_customer;
            GRANT UPDATE(
                subtotal, total_amount, dp_amount_required, balance_due,
                payment_gateway_ref, notes, updated_at
            ) ON TABLE public.rental_orders TO role_rev_customer;

            REVOKE UPDATE ON TABLE public.rentals FROM role_rev_customer;
            GRANT UPDATE(
                subtotal, total_amount, updated_at
            ) ON TABLE public.rentals TO role_rev_customer;
        SQL);

        // =========================================================================
        // 5. ONE-TIME DATA HYGIENE FOR HISTORICAL ANOMALIES
        // =========================================================================
        DB::unprepared(<<<'SQL'
            -- 5A. Nol-kan balance_due pada order expired yang belum dibayar
            UPDATE public.rental_orders ro
            SET balance_due = 0, updated_at = NOW()
            WHERE ro.payment_status = 'unpaid'
              AND ro.balance_due > 0
              AND NOT EXISTS (
                  SELECT 1
                  FROM public.rentals r
                  WHERE r.rental_order_id = ro.id
                    AND r.status <> 'expired'
              );

            -- 5B. Backfill fee_amount pada riwayat no_show yang tercatat 0 padahal ada DP hangus
            UPDATE public.rental_cancellations rc
            SET fee_amount = sub.paid_total
            FROM (
                SELECT p.rental_order_id, COALESCE(SUM(p.amount), 0) AS paid_total
                FROM public.payments p
                WHERE p.status = 'verified'
                  AND p.payment_type IN ('full_payment', 'down_payment_60', 'down_payment_50', 'final_settlement')
                GROUP BY p.rental_order_id
            ) sub
            WHERE rc.rental_order_id = sub.rental_order_id
              AND rc.cancellation_type = 'no_show'
              AND rc.fee_amount = 0
              AND sub.paid_total > 0;

            -- 5C. Sinkronkan status kru 'assigned' menjadi 'on_duty' jika sub-rental sudah active_rented
            UPDATE public.rental_crew_assignments rca
            SET assignment_status = 'on_duty', updated_at = NOW()
            FROM public.rentals r
            WHERE rca.rental_id = r.id
              AND r.status = 'active_rented'
              AND rca.assignment_status = 'assigned'
              AND rca.confirmation_status <> 'declined';
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $views = [
            'v_audit_trail_timeline',
            'v_cancellation_recap',
            'v_corporate_client_portfolio',
            'v_crew_assignments_schedule',
            'v_customer_rental_reputation',
            'v_daily_operational_schedule',
            'v_damage_claims_recap',
            'v_equipment_utilization_rate',
            'v_owner_financial_summary_monthly',
            'v_package_details_pricing',
            'v_package_stock_availability',
            'v_pending_settlement_rentals',
            'v_top_rented_products',
            'v_upcoming_rentals_schedule',
        ];

        foreach ($views as $view) {
            DB::statement("ALTER VIEW public.{$view} RESET (security_invoker)");
        }

        DB::unprepared(<<<'SQL'
            REVOKE SELECT ON TABLE public.v_upcoming_rentals_schedule FROM role_rev_owner, role_rev_admin;

            GRANT SELECT ON TABLE public.customer_profiles TO role_rev_guest;
            GRANT UPDATE ON TABLE public.customer_profiles TO role_rev_customer;
            GRANT UPDATE ON TABLE public.rental_orders TO role_rev_customer;
            GRANT UPDATE ON TABLE public.rentals TO role_rev_customer;

            DROP POLICY IF EXISTS p_profiles_crew_assigned_select ON public.customer_profiles;
            REVOKE SELECT ON TABLE public.customer_profiles FROM role_rev_crew;
            REVOKE SELECT ON TABLE public.rental_unit_allocations FROM role_rev_crew;
        SQL);
    }
};
