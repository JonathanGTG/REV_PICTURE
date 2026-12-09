<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminStockAdjustmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_adds_and_adjusts_selected_physical_units_with_inventory_logs(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();
        $productId = $this->asAdminDatabaseRole(
            fn () => DB::table('products')->where('is_package', false)->value('id')
        );
        $this->assertNotNull($productId);

        $unitCode = 'TEST-STOCK-'.Str::upper(Str::random(8));
        $inventoryLogWrites = [];
        DB::listen(function (QueryExecuted $query) use (&$inventoryLogWrites): void {
            if (str_starts_with(strtolower(trim($query->sql)), 'insert into "inventory_logs"')) {
                $inventoryLogWrites[] = $query->bindings;
            }
        });

        $addResponse = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $productId,
            'adjust_type' => 'add',
            'add_mode' => 'new',
            'quantity' => 1,
            'units' => [[
                'unit_code' => $unitCode,
                'serial_number' => null,
                'condition_status' => 'maintenance',
            ]],
            'reason' => 'Pembelian unit baru',
            'additional_notes' => 'Nota uji',
        ]);
        $addResponse->assertRedirect(route('admin.dashboard', ['tab' => 'stock']));
        $addResponse->assertSessionHas('success');

        $unit = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')
                ->where('product_id', $productId)
                ->where('unit_code', $unitCode)
                ->first()
        );
        $this->assertNotNull($unit);
        $this->assertSame('maintenance', $unit->condition_status);
        $this->assertNull($unit->serial_number);

        $reactivationResponse = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $productId,
            'adjust_type' => 'add',
            'add_mode' => 'existing',
            'unit_ids' => [$unit->id],
            'reason' => 'Pengembalian dari servis eksternal',
        ]);
        $reactivationResponse->assertRedirect(route('admin.dashboard', ['tab' => 'stock']));
        $reactivationResponse->assertSessionHas('success');

        $availableStatus = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')->where('id', $unit->id)->value('condition_status')
        );
        $this->assertSame('available', $availableStatus);

        $maintenanceResponse = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $productId,
            'adjust_type' => 'sub',
            'unit_ids' => [$unit->id],
            'reason' => 'Unit rusak / masuk perawatan',
        ]);
        $maintenanceResponse->assertRedirect(route('admin.dashboard', ['tab' => 'stock']));
        $maintenanceResponse->assertSessionHas('success');

        $maintenanceStatus = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')->where('id', $unit->id)->value('condition_status')
        );
        $this->assertSame('maintenance', $maintenanceStatus);

        $retirementResponse = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $productId,
            'adjust_type' => 'sub',
            'unit_ids' => [$unit->id],
            'reason' => 'Unit dijual / afkir',
        ]);
        $retirementResponse->assertRedirect(route('admin.dashboard', ['tab' => 'stock']));
        $retirementResponse->assertSessionHas('success');

        $retiredStatus = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')->where('id', $unit->id)->value('condition_status')
        );
        $this->assertSame('retired', $retiredStatus);
        $this->assertCount(4, $inventoryLogWrites);
        $this->assertSame('Pembelian unit baru - Nota uji', $inventoryLogWrites[0][3]);
        $this->assertSame('maintenance', $inventoryLogWrites[0][2]);
        $this->assertSame('maintenance', $inventoryLogWrites[1][1]);
        $this->assertSame('available', $inventoryLogWrites[1][2]);
        $this->assertSame('available', $inventoryLogWrites[2][1]);
        $this->assertSame('maintenance', $inventoryLogWrites[2][2]);
        $this->assertSame('maintenance', $inventoryLogWrites[3][1]);
        $this->assertSame('retired', $inventoryLogWrites[3][2]);
    }

    public function test_admin_cannot_submit_a_custom_adjustment_reason(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();
        $productId = $this->asAdminDatabaseRole(
            fn () => DB::table('products')->where('is_package', false)->value('id')
        );
        $unitCode = 'TEST-STOCK-'.Str::upper(Str::random(8));

        $response = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $productId,
            'adjust_type' => 'add',
            'add_mode' => 'new',
            'quantity' => 1,
            'units' => [[
                'unit_code' => $unitCode,
                'serial_number' => null,
                'condition_status' => 'available',
            ]],
            'reason' => 'Alasan bebas yang tidak diizinkan',
        ]);
        $response->assertSessionHasErrors([
            'reason' => 'Pilih alasan penyesuaian dari daftar yang tersedia.',
        ]);

        $unit = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')->where('unit_code', $unitCode)->first()
        );
        $this->assertNull($unit);
    }

    public function test_admin_cannot_reduce_a_unit_with_an_active_allocation(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $admin = User::where('role', 'admin')->where('is_active', true)->firstOrFail();
        $allocation = $this->asAdminDatabaseRole(
            fn () => DB::table('rental_unit_allocations as allocation')
                ->join('product_units as unit', 'unit.id', '=', 'allocation.product_unit_id')
                ->whereIn('allocation.allocation_status', ['held', 'confirmed', 'picked_up'])
                ->whereIn('unit.condition_status', ['available', 'maintenance'])
                ->first(['unit.id as unit_id', 'unit.product_id', 'unit.condition_status'])
        );

        if ($allocation === null) {
            $this->markTestSkipped('No active allocation fixture is available.');
        }

        $response = $this->actingAs($admin)->post(route('admin.stock.adjust'), [
            'product_id' => $allocation->product_id,
            'adjust_type' => 'sub',
            'unit_ids' => [$allocation->unit_id],
            'reason' => 'Unit hilang',
        ]);
        $response->assertSessionHasErrors([
            'unit_ids' => 'Unit yang sedang disewa atau dipesan tidak dapat dikurangi.',
        ]);

        $statusAfterAttempt = $this->asAdminDatabaseRole(
            fn () => DB::table('product_units')->where('id', $allocation->unit_id)->value('condition_status')
        );
        $this->assertSame($allocation->condition_status, $statusAfterAttempt);
    }

    private function asAdminDatabaseRole(callable $query): mixed
    {
        DB::statement('SET ROLE role_rev_admin');

        try {
            return $query();
        } finally {
            DB::statement('RESET ROLE');
        }
    }
}
