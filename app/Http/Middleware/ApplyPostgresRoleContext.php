<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApplyPostgresRoleContext
{
    /**
     * Whitelist mapping dari role aplikasi ke PostgreSQL group role (DCL/RLS).
     */
    private const ROLE_MAP = [
        'owner' => 'role_rev_owner',
        'admin' => 'role_rev_admin',
        'crew' => 'role_rev_crew',
        'customer' => 'role_rev_customer',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (DB::getDriverName() !== 'pgsql') {
            return $next($request);
        }

        // Hydrate Auth::user() terlebih dahulu sebelum SET ROLE agar SessionGuard
        // dapat membaca baris user yang sedang login menggunakan akun runtime.
        $user = $request->user();
        $pgRole = $user ? (self::ROLE_MAP[$user->role] ?? 'role_rev_guest') : 'role_rev_guest';

        DB::statement("SET ROLE {$pgRole}");

        if ($user) {
            DB::select("SELECT set_config('app.current_user_id', ?, false)", [(string) $user->id]);
        } else {
            DB::statement('RESET app.current_user_id');
        }

        try {
            return $next($request);
        } finally {
            try {
                DB::statement('RESET ROLE');
                DB::statement('RESET app.current_user_id');
            } catch (\Throwable) {
                // Abaikan jika koneksi/transaksi sudah terputus atau rollback.
            }
        }
    }
}
