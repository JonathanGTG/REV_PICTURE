<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('GRANT INSERT ON TABLE public.inventory_logs TO role_rev_admin');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE INSERT ON TABLE public.inventory_logs FROM role_rev_admin');
        }
    }
};
