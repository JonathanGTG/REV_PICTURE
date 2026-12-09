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

    public function test_homepage_showcase_carousel_renders_three_navigable_slides(): void
    {
        $homepage = $this->get('/')->assertOk();

        $homepage->assertSee('data-carousel-prev', false);
        $homepage->assertSee('data-carousel-next', false);
        $homepage->assertSee('aria-label="Tampilkan slide 3"', false);
        $homepage->assertSee('href="'.route('catalog.index', ['category' => 'kamera']).'#katalog"', false);
        $homepage->assertSee('href="'.route('catalog.index', ['category' => 'lighting-studio']).'#katalog"', false);
        $homepage->assertSee('href="'.route('catalog.index', ['category' => 'audio-communication']).'#katalog"', false);
        $homepage->assertSee('Ciptakan Suasana Visual yang Tepat');
        $homepage->assertSee('Suara Jernih, Siaran Lebih Profesional');

        $this->assertSame(3, substr_count($homepage->getContent(), 'data-carousel-slide role='));
    }

    public function test_success_flash_message_is_an_auto_dismissing_toast(): void
    {
        $this->withSession(['success' => 'Anda telah keluar dari akun.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('id="flash-success-toast"', false)
            ->assertSee('fixed top-24 left-4', false)
            ->assertSee('Anda telah keluar dari akun.')
            ->assertSee('}, 4000);', false);
    }

    public function test_guest_catalog_date_filter_disallows_past_dates(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('min="'.today()->toDateString().'"', false);
    }

    public function test_guest_catalog_paginates_products_twelve_per_page(): void
    {
        $this->get('/?page=1')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->perPage() === 12
                && $products->count() === 12
                && $products->total() > 12);

        $this->get('/?page=2&sort=price_asc')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->perPage() === 12
                && $products->currentPage() === 2
                && $products->count() === 12
                && $products->total() > 12
                && str_contains($products->previousPageUrl() ?? '', 'sort=price_asc')
                && str_contains($products->previousPageUrl() ?? '', '#katalog'));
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
        $this->actingAs($customer)
            ->get('/pesanan/'.$orderRow->order_code)
            ->assertOk()
            ->assertSee('max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8', false);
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

        $dashboard = $this->actingAs($owner)->get('/owner/dashboard')->assertOk();
        $dashboard->assertSee('<select id="specialty" name="specialty" required', false);
        $dashboard->assertSee('<option value="Camera Assistant &amp; Lens Tech"', false);
        $dashboard->assertSee('<option value="Lighting &amp; Grip Crew (Gaffer Team)"', false);
        $dashboard->assertSee('<option value="Power &amp; Genset Technician"', false);
        $dashboard->assertSee('<option value="Broadcast &amp; Live Streaming Crew"', false);
        $dashboard->assertSee('<option value="Cameraman / DOP (Director of Photography)"', false);
        $dashboard->assertSee('Profil &amp; Akun Saya', false);
        $dashboard->assertSee('action="'.route('logout').'"', false);
        $dashboard->assertDontSee('Keluar akun', false);
        $dashboard->assertSee('+ Catat Pengeluaran Kas', false);
        $dashboard->assertSee('whitespace-nowrap', false);
        $dashboard->assertDontSee('termasuk DP 60%, pelunasan 40%', false);
        $dashboard->assertDontSee('v_corporate_client_portfolio', false);
        $dashboard->assertDontSee('trg_check_expense_role', false);
        $dashboard->assertDontSee('sp_verify_customer_blacklist', false);
        $dashboard->assertDontSee('sp_payout_crew_honorarium', false);
        $dashboard->assertDontSee('v_equipment_utilization_rate', false);
        $dashboard->assertDontSee('v_audit_trail_timeline', false);
        $dashboard->assertDontSee('v_top_rented_products', false);
        $dashboard->assertDontSee('v_damage_claims_recap', false);

        $this->actingAs($owner)->get('/profil')->assertOk();
    }

    public function test_owner_crew_specialty_is_required_and_must_match_an_option(): void
    {
        $owner = User::where('role', 'owner')->where('is_active', true)->firstOrFail();

        $missingSpecialty = $this->from(route('owner.dashboard'))
            ->actingAs($owner)
            ->post(route('owner.crews.store'), []);
        $missingSpecialty->assertSessionHasErrors([
            'specialty' => 'Spesialisasi / divisi wajib dipilih.',
        ]);

        $invalidSpecialty = $this->actingAs($owner)->post(route('owner.crews.store'), [
            'specialty' => 'Operator Kamera',
        ]);
        $invalidSpecialty->assertSessionHasErrors([
            'specialty' => 'Pilih salah satu spesialisasi / divisi yang tersedia.',
        ]);
    }
}
