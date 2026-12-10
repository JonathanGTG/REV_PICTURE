<?php

namespace Tests\Feature;

use App\Models\CustomerBlacklist;
use App\Models\CustomerProfile;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\ProductUnit;
use App\Models\Rental;
use App\Models\RentalCrewAssignment;
use App\Models\RentalItem;
use App\Models\RentalOrder;
use App\Models\RentalUnitAllocation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseHardeningTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('SET LOCAL ROLE role_rev_owner');
        }
    }

    /**
     * 1. Exclusion Constraint (no_overlapping_unit_bookings):
     * Menyisipkan tstzrange yang beririsan untuk product_unit_id yang sama melempar SQLSTATE 23P01.
     */
    public function test_exclusion_constraint_prevents_overlapping_unit_bookings(): void
    {
        $unit = ProductUnit::where('condition_status', 'available')->firstOrFail();

        $order = RentalOrder::create([
            'order_code' => 'REV-TEST-OVLP-'.strtoupper(Str::random(5)),
            'channel' => 'offline',
            'walkin_customer_name' => 'Test Overlap Client',
            'walkin_customer_phone' => '089990001111',
            'payment_status' => 'unpaid',
            'subtotal' => 250000,
            'total_amount' => 250000,
        ]);

        $rental = Rental::create([
            'rental_order_id' => $order->id,
            'sub_booking_code' => $order->order_code.'-A',
            'duration_type' => '1_day',
            'rental_days_count' => 1,
            'start_at' => '2031-05-10 10:00:00+07',
            'due_at' => '2031-05-11 10:00:00+07',
            'status' => 'confirmed',
            'subtotal' => 250000,
            'total_amount' => 250000,
        ]);

        $item = RentalItem::create([
            'rental_id' => $rental->id,
            'product_id' => $unit->product_id,
            'rate_label_snapshot' => 'Sewa 1 Hari',
            'unit_price_snapshot' => 250000,
            'quantity' => 1,
            'line_total' => 250000,
            'created_at' => now(),
        ]);

        RentalUnitAllocation::create([
            'rental_item_id' => $item->id,
            'product_unit_id' => $unit->id,
            'custom_buffer_minutes' => 60,
            'rental_period' => DB::raw("tstzrange('2031-05-10 10:00:00+07'::timestamptz, '2031-05-11 11:00:00+07'::timestamptz, '[)')"),
            'allocation_status' => 'confirmed',
        ]);

        $caughtSqlState = null;
        $caughtMessage = '';

        try {
            DB::transaction(function () use ($item, $unit): void {
                RentalUnitAllocation::create([
                    'rental_item_id' => $item->id,
                    'product_unit_id' => $unit->id,
                    'custom_buffer_minutes' => 60,
                    'rental_period' => DB::raw("tstzrange('2031-05-10 15:00:00+07'::timestamptz, '2031-05-11 16:00:00+07'::timestamptz, '[)')"),
                    'allocation_status' => 'held',
                ]);
            });
            $this->fail('Expected QueryException (SQLSTATE 23P01) for overlapping tstzrange was not thrown.');
        } catch (QueryException $e) {
            $caughtSqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            $caughtMessage = $e->getMessage();
        }

        $this->assertSame('23P01', $caughtSqlState);
        $this->assertStringContainsString('no_overlapping_unit_bookings', $caughtMessage);
    }

    /**
     * 2. Blacklist Blocking Trigger (trg_block_blacklisted_order):
     * Membuat pesanan untuk pelanggan dengan entri blacklist aktif (approved & unresolved) ditolak oleh trigger DB.
     */
    public function test_blacklist_blocking_trigger_rejects_blacklisted_customer_order(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $customer = User::create([
            'name' => 'Pelanggan Uji Blacklist',
            'email' => 'blacklist_test_'.strtolower(Str::random(6)).'@example.com',
            'phone' => '08771234'.random_int(1000, 9999),
            'password' => Hash::make('secret123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $profile = CustomerProfile::create([
            'user_id' => $customer->id,
            'customer_type' => 'personal',
            'full_name' => $customer->name,
            'nik' => '31740999'.random_int(10000000, 99999999),
            'phone_whatsapp' => $customer->phone,
            'instagram_handle' => '@pelanggan_blacklist_uji',
            'is_blacklisted' => false,
        ]);

        CustomerBlacklist::create([
            'customer_profile_id' => $profile->id,
            'identifier_nik' => $profile->nik,
            'identifier_phone' => $profile->phone_whatsapp,
            'identifier_instagram' => $profile->instagram_handle,
            'reason_category' => 'uncooperative_dispute',
            'description' => 'Pengujian blokir otomatis level PostgreSQL trigger.',
            'status' => 'approved',
            'proposed_by_user_id' => $admin->id,
            'approved_by_owner_id' => $owner->id,
            'approved_at' => now(),
            'resolved_at' => null,
        ]);

        $caughtSqlState = null;
        $caughtMessage = '';

        try {
            DB::transaction(function () use ($customer, $profile): void {
                RentalOrder::create([
                    'order_code' => 'REV-BLK-'.strtoupper(Str::random(5)),
                    'channel' => 'online',
                    'customer_id' => $customer->id,
                    'customer_profile_id' => $profile->id,
                    'payment_status' => 'unpaid',
                    'subtotal' => 150000,
                    'total_amount' => 150000,
                ]);
            });
            $this->fail('Expected QueryException from trg_block_blacklisted_order was not thrown.');
        } catch (QueryException $e) {
            $caughtSqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            $caughtMessage = $e->getMessage();
        }

        $this->assertSame('P0001', $caughtSqlState);
        $this->assertStringContainsString(
            'Pesanan ditolak: Pelanggan terdaftar dalam daftar hitam (Blacklist) aktif.',
            $caughtMessage
        );
    }

    /**
     * 3. Ledger Immutability (trg_prevent_financial_tx_mutation):
     * Upaya UPDATE maupun DELETE pada financial_transactions ditolak oleh trigger DB.
     */
    public function test_ledger_immutability_prevents_update_and_delete(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();

        $tx = FinancialTransaction::create([
            'type' => 'income',
            'category' => 'rental_payment',
            'reference_type' => 'test_ledger',
            'reference_id' => 999999,
            'amount' => 500000,
            'description' => 'Uji imutabilitas buku kas utama',
            'transaction_date' => now(),
            'recorded_by_user_id' => $owner->id,
            'created_at' => now(),
        ]);

        // 3a. Percobaan UPDATE wajib gagal
        $updateRejected = false;
        try {
            DB::transaction(function () use ($tx): void {
                DB::table('financial_transactions')
                    ->where('id', $tx->id)
                    ->update(['amount' => 100000]);
            });
        } catch (QueryException $e) {
            $updateRejected = true;
            $this->assertSame('P0001', $e->errorInfo[0] ?? (string) $e->getCode());
            $this->assertStringContainsString('Integritas Kas Ditolak', $e->getMessage());
        }
        $this->assertTrue($updateRejected, 'Expected UPDATE on financial_transactions to be blocked.');

        // 3b. Percobaan DELETE wajib gagal
        $deleteRejected = false;
        try {
            DB::transaction(function () use ($tx): void {
                DB::table('financial_transactions')
                    ->where('id', $tx->id)
                    ->delete();
            });
        } catch (QueryException $e) {
            $deleteRejected = true;
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            $this->assertContains($sqlState, ['P0001', '42501']);
        }
        $this->assertTrue($deleteRejected, 'Expected DELETE on financial_transactions to be blocked.');
    }

    /**
     * 4. Owner-Only Expense Trigger (trg_check_expense_role):
     * Menyisipkan transaksi expense menggunakan user ber-role admin ditolak oleh trigger DB.
     */
    public function test_owner_only_expense_trigger_rejects_admin_expense(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $caughtSqlState = null;
        $caughtMessage = '';

        try {
            DB::transaction(function () use ($admin): void {
                FinancialTransaction::create([
                    'type' => 'expense',
                    'category' => 'operational_misc',
                    'reference_type' => 'manual_expense',
                    'amount' => 125000,
                    'description' => 'Percobaan pengeluaran kas oleh Admin (wajib ditolak)',
                    'transaction_date' => now(),
                    'recorded_by_user_id' => $admin->id,
                    'created_at' => now(),
                ]);
            });
            $this->fail('Expected QueryException from trg_check_expense_role was not thrown.');
        } catch (QueryException $e) {
            $caughtSqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            $caughtMessage = $e->getMessage();
        }

        $this->assertSame('P0001', $caughtSqlState);
        $this->assertStringContainsString('Hanya Pemilik (Owner) yang berhak mencatat transaksi pengeluaran', $caughtMessage);
    }

    /**
     * 5. RLS Isolation:
     * SET LOCAL ROLE role_rev_customer + SET LOCAL app.current_user_id = '12'
     * hanya mengembalikan baris milik user 12 pada rental_orders, customer_profiles, dan payments.
     */
    public function test_rls_isolation_restricts_customer_to_own_records(): void
    {
        $targetUserId = 12;

        $totalOrdersAllUsers = DB::table('rental_orders')->count();
        $expectedUser12OrderIds = DB::table('rental_orders')
            ->where('customer_id', $targetUserId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $totalProfilesAllUsers = DB::table('customer_profiles')->count();
        $expectedUser12ProfilesCount = DB::table('customer_profiles')
            ->where('user_id', $targetUserId)
            ->count();

        $totalPaymentsAllUsers = DB::table('payments')->count();
        $expectedUser12PaymentsCount = DB::table('payments')
            ->whereIn('rental_order_id', $expectedUser12OrderIds)
            ->count();

        $this->assertGreaterThan(count($expectedUser12OrderIds), $totalOrdersAllUsers);
        $this->assertGreaterThan($expectedUser12ProfilesCount, $totalProfilesAllUsers);
        $this->assertGreaterThan($expectedUser12PaymentsCount, $totalPaymentsAllUsers);

        try {
            DB::statement('SET LOCAL ROLE role_rev_customer');
            DB::statement("SET LOCAL app.current_user_id = '{$targetUserId}'");

            $visibleOrders = DB::table('rental_orders')->get();
            $visibleProfiles = DB::table('customer_profiles')->get();
            $visiblePayments = DB::table('payments')->get();

            $this->assertNotEmpty($visibleOrders);
            $this->assertCount(count($expectedUser12OrderIds), $visibleOrders);
            foreach ($visibleOrders as $order) {
                $this->assertSame($targetUserId, (int) $order->customer_id);
            }

            $this->assertNotEmpty($visibleProfiles);
            $this->assertCount($expectedUser12ProfilesCount, $visibleProfiles);
            foreach ($visibleProfiles as $profile) {
                $this->assertSame($targetUserId, (int) $profile->user_id);
            }

            $this->assertNotEmpty($visiblePayments);
            $this->assertCount($expectedUser12PaymentsCount, $visiblePayments);
            foreach ($visiblePayments as $payment) {
                $this->assertContains((int) $payment->rental_order_id, $expectedUser12OrderIds);
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    /**
     * 6. Query Performance (EXPLAIN ANALYZE):
     * Menjalankan EXPLAIN (ANALYZE, BUFFERS) pada fn_get_available_units(...) dan memverifikasi execution plan.
     */
    public function test_explain_analyze_fn_get_available_units(): void
    {
        $productId = (int) DB::table('products as p')
            ->where('p.is_package', false)
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('product_units as pu')
                    ->whereColumn('pu.product_id', 'p.id');
            })
            ->value('p.id');

        $this->assertGreaterThan(0, $productId);

        $rows = DB::select(
            "EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM public.fn_get_available_units(?, NOW() + interval '1 day', NOW() + interval '2 days', 60)",
            [$productId]
        );

        $this->assertNotEmpty($rows);

        $planLines = array_map(
            fn (object $row): string => (string) ($row->{'QUERY PLAN'} ?? reset((array) $row)),
            $rows
        );
        $planOutput = implode(PHP_EOL, $planLines);

        $this->assertStringContainsString('Function Scan on fn_get_available_units', $planOutput);
        $this->assertStringContainsString('Planning Time:', $planOutput);
        $this->assertStringContainsString('Execution Time:', $planOutput);
    }

    /**
     * 7. Sinkronisasi Pembayaran Denda Terlambat (late_fee_payment):
     * Setelah denda ditambahkan ke total_amount & balance_due, pembayaran late_fee_payment wajib menurunkan balance_due menjadi 0.
     */
    public function test_late_fee_payment_reduces_order_balance_due_to_zero(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $order = RentalOrder::create([
            'order_code' => 'REV-TEST-LATE-'.strtoupper(Str::random(5)),
            'channel' => 'offline',
            'walkin_customer_name' => 'Test Late Fee Client',
            'walkin_customer_phone' => '089990002222',
            'payment_status' => 'unpaid',
            'subtotal' => 200000,
            'total_amount' => 200000,
            'dp_amount_required' => 120000,
            'dp_paid_amount' => 0,
            'balance_due' => 200000,
        ]);

        $rental = Rental::create([
            'rental_order_id' => $order->id,
            'sub_booking_code' => $order->order_code.'-A',
            'duration_type' => '1_day',
            'rental_days_count' => 1,
            'start_at' => now()->subDays(2)->setTime(10, 0),
            'due_at' => now()->subHours(2),
            'status' => 'active_rented',
            'late_fee_hourly_rate_pct' => 10.0,
            'late_fee_amount' => 0,
            'damage_fee_amount' => 0,
            'subtotal' => 200000,
            'total_amount' => 200000,
        ]);

        // Bayar pokok sewa penuh Rp 200.000
        Payment::create([
            'rental_order_id' => $order->id,
            'payment_type' => 'full_payment',
            'method' => 'cash',
            'amount' => 200000,
            'status' => 'verified',
            'verified_by_admin_id' => $admin->id,
            'paid_at' => now()->subDays(2),
        ]);

        $order->refresh();
        $this->assertSame('fully_paid', $order->payment_status);
        $this->assertEquals(0.0, (float) $order->balance_due);

        // Jalankan SP denda keterlambatan -> total_amount & balance_due naik
        DB::statement('CALL public.sp_apply_daily_overdue_penalties(?)', [$admin->id]);

        $rental->refresh();
        $order->refresh();
        $lateFee = (float) $rental->late_fee_amount;
        $this->assertGreaterThan(0.0, $lateFee);
        $this->assertEquals(200000.0 + $lateFee, (float) $rental->total_amount);
        $this->assertEquals(200000.0 + $lateFee, (float) $order->total_amount);
        $this->assertEquals($lateFee, (float) $order->balance_due);

        // Bayar denda keterlambatan -> balance_due wajib turun ke 0
        Payment::create([
            'rental_order_id' => $order->id,
            'rental_id' => $rental->id,
            'payment_type' => 'late_fee_payment',
            'method' => 'cash',
            'amount' => $lateFee,
            'status' => 'verified',
            'verified_by_admin_id' => $admin->id,
            'paid_at' => now(),
        ]);

        $order->refresh();
        $this->assertSame('fully_paid', $order->payment_status);
        $this->assertEquals(0.0, (float) $order->balance_due);
    }

    /**
     * 8. No-Show DP 60% (sp_mark_rental_no_show):
     * Pembayaran bertipe down_payment_60 wajib dihitung sebagai fee_amount hangus (bukan Rp 0).
     */
    public function test_sp_mark_rental_no_show_counts_down_payment_60(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $order = RentalOrder::create([
            'order_code' => 'REV-TEST-NS60-'.strtoupper(Str::random(5)),
            'channel' => 'online',
            'walkin_customer_name' => 'Test No-Show DP 60',
            'walkin_customer_phone' => '089990003333',
            'payment_status' => 'unpaid',
            'subtotal' => 500000,
            'total_amount' => 500000,
            'dp_amount_required' => 300000,
            'dp_paid_amount' => 0,
            'balance_due' => 500000,
        ]);

        Rental::create([
            'rental_order_id' => $order->id,
            'sub_booking_code' => $order->order_code.'-A',
            'duration_type' => '1_day',
            'rental_days_count' => 1,
            'start_at' => now()->subDay()->setTime(10, 0),
            'due_at' => now()->subDay()->setTime(10, 0)->addDay(),
            'status' => 'pending_payment',
            'subtotal' => 500000,
            'total_amount' => 500000,
        ]);

        Payment::create([
            'rental_order_id' => $order->id,
            'payment_type' => 'down_payment_60',
            'method' => 'transfer',
            'amount' => 300000,
            'status' => 'verified',
            'verified_by_admin_id' => $admin->id,
            'paid_at' => now()->subDays(2),
        ]);

        DB::statement('CALL public.sp_mark_rental_no_show(?, ?, ?)', [
            $order->id,
            $admin->id,
            'Pengujian No-Show DP 60%',
        ]);

        $order->refresh();
        $this->assertSame('forfeited', $order->payment_status);
        $this->assertEquals(0.0, (float) $order->balance_due);

        $cancellation = DB::table('rental_cancellations')
            ->where('rental_order_id', $order->id)
            ->first();
        $this->assertNotNull($cancellation);
        $this->assertSame('no_show', $cancellation->cancellation_type);
        $this->assertEquals(300000.0, (float) $cancellation->fee_amount);
        $this->assertEquals(0.0, (float) $cancellation->refund_amount);
    }

    /**
     * 9. Otoritas Owner Penugasan & Payout Kru (fn_validate_crew_owner_authority):
     * Menolak INSERT dengan assigned_by_owner_id = NULL dan menolak UPDATE payout_status = 'paid' tanpa owner.
     */
    public function test_crew_owner_authority_rejects_null_owner_and_unapproved_payout(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $crew = User::where('role', 'crew')->where('is_active', true)->firstOrFail();

        $order = RentalOrder::create([
            'order_code' => 'REV-TEST-CREW-'.strtoupper(Str::random(5)),
            'channel' => 'offline',
            'walkin_customer_name' => 'Test Crew Auth',
            'walkin_customer_phone' => '089990004444',
            'payment_status' => 'fully_paid',
            'subtotal' => 400000,
            'total_amount' => 400000,
        ]);

        $rental = Rental::create([
            'rental_order_id' => $order->id,
            'sub_booking_code' => $order->order_code.'-A',
            'duration_type' => '1_day',
            'rental_days_count' => 1,
            'start_at' => '2032-08-10 10:00:00+07',
            'due_at' => '2032-08-11 10:00:00+07',
            'status' => 'confirmed',
            'subtotal' => 400000,
            'total_amount' => 400000,
        ]);

        // 9a. INSERT dengan assigned_by_owner_id = NULL wajib ditolak
        $nullOwnerRejected = false;
        try {
            DB::transaction(function () use ($rental, $crew): void {
                RentalCrewAssignment::create([
                    'rental_id' => $rental->id,
                    'crew_user_id' => $crew->id,
                    'crew_role_title' => 'Operator',
                    'job_tier' => 'Operator',
                    'billing_type' => 'bundled_in_package',
                    'customer_fee_charged' => 0,
                    'agreed_crew_honorarium' => 350000,
                    'assignment_period' => DB::raw("tstzrange('2032-08-10 10:00:00+07'::timestamptz, '2032-08-11 11:00:00+07'::timestamptz, '[)')"),
                    'assignment_status' => 'assigned',
                    'confirmation_status' => 'pending',
                    'payout_status' => 'unpaid',
                    'assigned_by_owner_id' => null,
                ]);
            });
        } catch (QueryException $e) {
            $nullOwnerRejected = true;
            $this->assertSame('P0001', $e->errorInfo[0] ?? (string) $e->getCode());
            $this->assertStringContainsString('assigned_by_owner_id tidak boleh NULL', $e->getMessage());
        }
        $this->assertTrue($nullOwnerRejected, 'Expected INSERT with NULL assigned_by_owner_id to be blocked.');

        // 9b. INSERT sah dengan owner berhasil
        $assignment = RentalCrewAssignment::create([
            'rental_id' => $rental->id,
            'crew_user_id' => $crew->id,
            'crew_role_title' => 'Operator',
            'job_tier' => 'Operator',
            'billing_type' => 'bundled_in_package',
            'customer_fee_charged' => 0,
            'agreed_crew_honorarium' => 350000,
            'assignment_period' => DB::raw("tstzrange('2032-08-10 10:00:00+07'::timestamptz, '2032-08-11 11:00:00+07'::timestamptz, '[)')"),
            'assignment_status' => 'assigned',
            'confirmation_status' => 'accepted',
            'payout_status' => 'ready_to_pay',
            'assigned_by_owner_id' => $owner->id,
        ]);

        // 9c. UPDATE payout_status = 'paid' dengan payout_approved_by_owner_id = NULL wajib ditolak
        $nullPayoutRejected = false;
        try {
            DB::transaction(function () use ($assignment): void {
                DB::table('rental_crew_assignments')
                    ->where('id', $assignment->id)
                    ->update(['payout_status' => 'paid']);
            });
        } catch (QueryException $e) {
            $nullPayoutRejected = true;
            $this->assertSame('P0001', $e->errorInfo[0] ?? (string) $e->getCode());
            $this->assertStringContainsString('payout_approved_by_owner_id tidak boleh NULL', $e->getMessage());
        }
        $this->assertTrue($nullPayoutRejected, 'Expected UPDATE payout_status=paid with NULL payout_approved_by_owner_id to be blocked.');

        // 9d. UPDATE payout_status = 'paid' dengan role admin wajib ditolak
        $adminPayoutRejected = false;
        try {
            DB::transaction(function () use ($assignment, $admin): void {
                DB::table('rental_crew_assignments')
                    ->where('id', $assignment->id)
                    ->update([
                        'payout_status' => 'paid',
                        'payout_approved_by_owner_id' => $admin->id,
                    ]);
            });
        } catch (QueryException $e) {
            $adminPayoutRejected = true;
            $this->assertSame('P0001', $e->errorInfo[0] ?? (string) $e->getCode());
            $this->assertStringContainsString('Akses Ditolak', $e->getMessage());
        }
        $this->assertTrue($adminPayoutRejected, 'Expected UPDATE payout_status=paid by Admin to be blocked.');
    }
}
