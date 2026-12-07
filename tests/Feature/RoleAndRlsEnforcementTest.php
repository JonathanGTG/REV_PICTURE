<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleAndRlsEnforcementTest extends TestCase
{
    public function test_runtime_connection_is_non_superuser_without_bypassrls(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $me = DB::selectOne('SELECT current_user AS usr, rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');
        $this->assertSame('app_rev_runtime', $me->usr);
        $this->assertFalse((bool) $me->rolsuper);
        $this->assertFalse((bool) $me->rolbypassrls);
    }

    public function test_guest_can_browse_public_catalog_and_login_page(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_customer_routes_work_under_role_rev_customer_and_rls(): void
    {
        $orderRow = DB::connection('pgsql_admin')
            ->table('rental_orders')
            ->whereNotNull('customer_id')
            ->first();

        $this->assertNotNull($orderRow);

        $customer = User::findOrFail($orderRow->customer_id);

        $this->actingAs($customer)->get('/pesanan-saya')->assertOk();
        $this->actingAs($customer)->get('/pesanan/'.$orderRow->order_code)->assertOk();
        $this->actingAs($customer)->get('/profil')->assertOk();
    }

    public function test_crew_routes_work_under_role_rev_crew_and_rls(): void
    {
        $crew = User::where('role', 'crew')->where('is_active', true)->firstOrFail();

        $this->actingAs($crew)->get('/crew/dashboard')->assertOk();
        $this->actingAs($crew)->get('/profil')->assertOk();
    }

    public function test_admin_routes_work_under_role_rev_admin(): void
    {
        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/profil')->assertOk();
    }

    public function test_owner_routes_work_under_role_rev_owner(): void
    {
        $owner = User::where('role', 'owner')->where('is_active', true)->firstOrFail();

        $this->actingAs($owner)->get('/owner/dashboard')->assertOk();
        $this->actingAs($owner)->get('/profil')->assertOk();
    }
}
