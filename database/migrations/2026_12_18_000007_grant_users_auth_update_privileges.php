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

        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
                GRANT UPDATE (remember_token, google_id, avatar, email_verified_at, updated_at)
                    ON public.users TO role_rev_admin;
            END IF;

            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_crew') THEN
                GRANT UPDATE (remember_token, google_id, avatar, email_verified_at, updated_at)
                    ON public.users TO role_rev_crew;
            END IF;

            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_customer') THEN
                GRANT UPDATE (remember_token, google_id, avatar, email_verified_at, updated_at)
                    ON public.users TO role_rev_customer;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_admin') THEN
                REVOKE UPDATE (remember_token, google_id, avatar, email_verified_at)
                    ON public.users FROM role_rev_admin;
            END IF;

            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_crew') THEN
                REVOKE UPDATE (remember_token, google_id, avatar, email_verified_at)
                    ON public.users FROM role_rev_crew;
            END IF;

            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_rev_customer') THEN
                REVOKE UPDATE (remember_token, google_id, avatar, email_verified_at)
                    ON public.users FROM role_rev_customer;
            END IF;
        END $$;
        SQL);
    }
};
