<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_validate_and_audit_crew_assignment() RETURNS trigger
                LANGUAGE plpgsql SECURITY DEFINER
                SET search_path TO 'public'
                AS $$
            DECLARE
                v_role            VARCHAR(20);
                v_is_active       BOOLEAN;
                v_crew_name       VARCHAR(150);
                v_sub_code        VARCHAR(45);
                v_actor_id        BIGINT;
                v_needs_active    BOOLEAN;
            BEGIN
                SELECT role, is_active, name INTO v_role, v_is_active, v_crew_name
                FROM users WHERE id = NEW.crew_user_id;

                IF v_role IS DISTINCT FROM 'crew' THEN
                    RAISE EXCEPTION 'Penugasan ditolak: Pengguna % bukan ber-role Crew/Operator (role saat ini: %).', COALESCE(v_crew_name, '#'), COALESCE(v_role, 'NULL');
                END IF;

                -- Hanya wajib akun aktif saat penugasan baru (INSERT), ganti kru, atau re-aktivasi ke status aktif.
                -- Update pelepasan/pembatalan/penyelesaian tugas (released/cancelled/completed) atau pencairan honor
                -- harus tetap diizinkan meskipun akun kru sudah dinonaktifkan belakangan oleh Owner.
                v_needs_active := (
                    TG_OP = 'INSERT'
                    OR OLD.crew_user_id IS DISTINCT FROM NEW.crew_user_id
                    OR (
                        NEW.assignment_status IN ('assigned', 'on_duty')
                        AND OLD.assignment_status IS DISTINCT FROM NEW.assignment_status
                    )
                );

                IF v_needs_active AND NOT COALESCE(v_is_active, FALSE) THEN
                    RAISE EXCEPTION 'Penugasan ditolak: Akun Crew % sedang tidak aktif.', v_crew_name;
                END IF;

                SELECT sub_booking_code INTO v_sub_code FROM rentals WHERE id = NEW.rental_id;
                v_actor_id := COALESCE(NULLIF(current_setting('app.current_user_id', true), '')::BIGINT, NEW.crew_user_id);

                IF TG_OP = 'INSERT' THEN
                    INSERT INTO activity_logs (
                        table_name, record_id, action, new_data, description, performed_by_user_id, created_at
                    ) VALUES (
                        'rental_crew_assignments',
                        NEW.id,
                        'INSERT',
                        jsonb_build_object(
                            'rental_id', NEW.rental_id,
                            'sub_booking_code', v_sub_code,
                            'crew_user_id', NEW.crew_user_id,
                            'crew_name', v_crew_name,
                            'role_title', NEW.crew_role_title,
                            'status', NEW.assignment_status
                        ),
                        CONCAT('Crew [', v_crew_name, '] ditugaskan sebagai ', NEW.crew_role_title, ' pada Sub-Rental ', v_sub_code),
                        v_actor_id,
                        NOW()
                    );
                ELSIF TG_OP = 'UPDATE' AND OLD.assignment_status IS DISTINCT FROM NEW.assignment_status THEN
                    INSERT INTO activity_logs (
                        table_name, record_id, action, old_data, new_data, description, performed_by_user_id, created_at
                    ) VALUES (
                        'rental_crew_assignments',
                        NEW.id,
                        'UPDATE',
                        jsonb_build_object('old_status', OLD.assignment_status),
                        jsonb_build_object('new_status', NEW.assignment_status),
                        CONCAT('Status tugas Crew [', v_crew_name, '] pada Sub-Rental ', v_sub_code, ' berubah dari ', OLD.assignment_status, ' menjadi ', NEW.assignment_status),
                        v_actor_id,
                        NOW()
                    );
                END IF;

                RETURN NEW;
            END;
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_validate_and_audit_crew_assignment() RETURNS trigger
                LANGUAGE plpgsql SECURITY DEFINER
                SET search_path TO 'public'
                AS $$
            DECLARE
                v_role       VARCHAR(20);
                v_is_active  BOOLEAN;
                v_crew_name  VARCHAR(150);
                v_sub_code   VARCHAR(45);
                v_actor_id   BIGINT;
            BEGIN
                SELECT role, is_active, name INTO v_role, v_is_active, v_crew_name
                FROM users WHERE id = NEW.crew_user_id;

                IF v_role IS DISTINCT FROM 'crew' THEN
                    RAISE EXCEPTION 'Penugasan ditolak: Pengguna % bukan ber-role Crew/Operator (role saat ini: %).', COALESCE(v_crew_name, '#'), COALESCE(v_role, 'NULL');
                END IF;

                IF NOT COALESCE(v_is_active, FALSE) THEN
                    RAISE EXCEPTION 'Penugasan ditolak: Akun Crew % sedang tidak aktif.', v_crew_name;
                END IF;

                SELECT sub_booking_code INTO v_sub_code FROM rentals WHERE id = NEW.rental_id;
                v_actor_id := COALESCE(NULLIF(current_setting('app.current_user_id', true), '')::BIGINT, NEW.crew_user_id);

                IF TG_OP = 'INSERT' THEN
                    INSERT INTO activity_logs (
                        table_name, record_id, action, new_data, description, performed_by_user_id, created_at
                    ) VALUES (
                        'rental_crew_assignments',
                        NEW.id,
                        'INSERT',
                        jsonb_build_object(
                            'rental_id', NEW.rental_id,
                            'sub_booking_code', v_sub_code,
                            'crew_user_id', NEW.crew_user_id,
                            'crew_name', v_crew_name,
                            'role_title', NEW.crew_role_title,
                            'status', NEW.assignment_status
                        ),
                        CONCAT('Crew [', v_crew_name, '] ditugaskan sebagai ', NEW.crew_role_title, ' pada Sub-Rental ', v_sub_code),
                        v_actor_id,
                        NOW()
                    );
                ELSIF TG_OP = 'UPDATE' AND OLD.assignment_status IS DISTINCT FROM NEW.assignment_status THEN
                    INSERT INTO activity_logs (
                        table_name, record_id, action, old_data, new_data, description, performed_by_user_id, created_at
                    ) VALUES (
                        'rental_crew_assignments',
                        NEW.id,
                        'UPDATE',
                        jsonb_build_object('old_status', OLD.assignment_status),
                        jsonb_build_object('new_status', NEW.assignment_status),
                        CONCAT('Status tugas Crew [', v_crew_name, '] pada Sub-Rental ', v_sub_code, ' berubah dari ', OLD.assignment_status, ' menjadi ', NEW.assignment_status),
                        v_actor_id,
                        NOW()
                    );
                END IF;

                RETURN NEW;
            END;
            $$;
        SQL);
    }
};
