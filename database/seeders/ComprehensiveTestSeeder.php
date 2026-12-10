<?php

namespace Database\Seeders;

use App\Models\CustomerProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ComprehensiveTestSeeder extends Seeder
{
    private int $ownerId;
    private int $adminId;
    private array $crewIds = [];

    public function run(): void
    {
        $this->ownerId = (int) DB::table('users')->where('role', 'owner')->orderBy('id')->value('id');
        $this->adminId = (int) DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        if (! $this->ownerId || ! $this->adminId) {
            throw new \RuntimeException('Owner atau Admin belum tersedia. Jalankan UserSeeder terlebih dahulu.');
        }

        // Set actor konteks untuk trigger audit
        DB::statement("SET app.current_user_id = '{$this->ownerId}'");

        // 1. Seed akun & profil pelanggan (Personal, VIP, Corporate PH, Corporate Agency) + Crew Nonaktif
        $profiles = $this->seedUsersAndProfiles();

        // Ambil 4 crew aktif
        $this->crewIds = DB::table('users')
            ->where('role', 'crew')
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        // 2. Seed 12 skenario order/rental yang mencakup seluruh lifecycle & fitur
        $this->seedOrder01UnpaidHold($profiles['fajar']);
        $this->seedOrder02DpPaidPendingSettlement($profiles['fajar']);
        $this->seedOrder03FullyPaidReadyForPickup($profiles['dina']);
        $this->seedOrder04ActiveRentedOnTime($profiles['fajar']);
        $this->seedOrder05ActiveRentedOverdue($profiles['dina']);
        $this->seedOrder06CorporatePhActiveWithCrew($profiles['ph']);
        $this->seedOrder07CorporateAgencyPendingCrewConfirm($profiles['agency']);
        $this->seedOrder08CompletedCrewReadyToPay($profiles['ph']);
        $this->seedOrder09CompletedCrewPaidAndDeclinedHistory($profiles['dina']);
        $this->seedOrder10CompletedWithOpenDamageClaim($profiles['hendra']);
        $this->seedOrder11StoreIncidentRefund($profiles['rizka']);
        $this->seedOrder12OfflineWalkInWeeklyOct($profiles['dina']);

        // 3. Seed unit maintenance agar Admin & Crew dapat uji restore/update kondisi
        $this->seedMaintenanceUnits();

        // 4. Seed usulan blacklist (pending_owner_approval & rejected)
        $this->seedBlacklistProposals($profiles['hendra'], $profiles['rizka']);

        // 5. Seed pengeluaran operasional Owner lintas bulan (Okt, Nov, Des 2026)
        $this->seedOwnerExpenses();

        $this->command?->info('ComprehensiveTestSeeder berhasil dijalankan! Seluruh skenario uji coba siap digunakan.');
    }

    private function seedUsersAndProfiles(): array
    {
        $password = Hash::make('password');

        // 1. Dina Sari (Personal VIP / Loyal)
        $dinaUser = User::updateOrCreate(
            ['email' => 'dina.sari@gmail.com'],
            [
                'name' => 'Dina Sari Wulandari',
                'phone' => '081260010001',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $dinaProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $dinaUser->id],
            [
                'full_name' => 'Dina Sari Wulandari',
                'nik' => '1271024508960002',
                'phone_whatsapp' => '081260010001',
                'instagram_handle' => '@dinasari.visual',
                'address' => 'Jl. Dr. Mansyur No. 48, Medan Baru',
                'terms_accepted_at' => now()->subMonths(3),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'personal',
                'is_corporate_verified' => false,
            ]
        );

        // 2. Fajar Nugroho (Personal Aktif untuk uji Customer Checkout/Bayar/Cancel)
        $fajarUser = User::updateOrCreate(
            ['email' => 'fajar.nugroho@gmail.com'],
            [
                'name' => 'Fajar Nugroho',
                'phone' => '081260010002',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $fajarProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $fajarUser->id],
            [
                'full_name' => 'Fajar Nugroho',
                'nik' => '1271031205940003',
                'phone_whatsapp' => '081260010002',
                'instagram_handle' => '@fajarnugroho_dp',
                'address' => 'Jl. Ring Road Gagak Hitam No. 22, Medan Sunggal',
                'terms_accepted_at' => now()->subMonth(),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'personal',
                'is_corporate_verified' => false,
            ]
        );

        // 3. Hendra Wijaya (Personal dengan Klaim Kerusakan Open & Usulan Blacklist Pending)
        $hendraUser = User::updateOrCreate(
            ['email' => 'hendra.wijaya@gmail.com'],
            [
                'name' => 'Hendra Wijaya',
                'phone' => '081260010003',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $hendraProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $hendraUser->id],
            [
                'full_name' => 'Hendra Wijaya',
                'nik' => '1271041907920004',
                'phone_whatsapp' => '081260010003',
                'instagram_handle' => '@hendrawijaya.cam',
                'address' => 'Jl. Setia Budi Pasar 2 No. 9, Medan Selayang',
                'terms_accepted_at' => now()->subMonths(2),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'personal',
                'is_corporate_verified' => false,
            ]
        );

        // 4. Rizka Putri (Personal dengan riwayat usulan blacklist ditolak & incident refund)
        $rizkaUser = User::updateOrCreate(
            ['email' => 'rizka.putri@gmail.com'],
            [
                'name' => 'Rizka Putri Amanda',
                'phone' => '081260010004',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $rizkaProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $rizkaUser->id],
            [
                'full_name' => 'Rizka Putri Amanda',
                'nik' => '1271056103980005',
                'phone_whatsapp' => '081260010004',
                'instagram_handle' => '@rizkaputri.film',
                'address' => 'Jl. Iskandar Muda No. 110, Medan Petisah',
                'terms_accepted_at' => now()->subMonths(2),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'personal',
                'is_corporate_verified' => false,
            ]
        );

        // 5. PT Sinema Nusantara Films (Production House Verified)
        $phUser = User::updateOrCreate(
            ['email' => 'ph@sinemanusantara.co.id'],
            [
                'name' => 'Bagus Santoso (Sinema Nusantara)',
                'phone' => '081260020001',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $phProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $phUser->id],
            [
                'full_name' => 'Bagus Santoso',
                'nik' => '1271061501880006',
                'phone_whatsapp' => '081260020001',
                'instagram_handle' => '@sinemanusantara.films',
                'address' => 'Komp. Multatuli Indah Blok C No. 12, Medan Maimun',
                'terms_accepted_at' => now()->subMonths(4),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'production_house',
                'company_name' => 'PT Sinema Nusantara Films',
                'company_npwp' => '02.451.889.3-121.000',
                'pic_position' => 'Line Producer',
                'corporate_po_number' => 'PO/SNF/2026/XII-014',
                'corporate_doc_url' => 'corporate_docs/po-sinema-nusantara-2026.pdf',
                'is_corporate_verified' => true,
                'corporate_verified_by_user_id' => $this->ownerId,
            ]
        );

        // 6. PT Kreatif Digital Agency Medan (Corporate Agency Verified)
        $agencyUser = User::updateOrCreate(
            ['email' => 'agency@kreatifdigital.id'],
            [
                'name' => 'Nadia Kusuma (Kreatif Digital)',
                'phone' => '081260020002',
                'password' => $password,
                'role' => 'customer',
                'is_active' => true,
            ]
        );
        $agencyProfile = CustomerProfile::updateOrCreate(
            ['user_id' => $agencyUser->id],
            [
                'full_name' => 'Nadia Kusuma',
                'nik' => '1271075409910007',
                'phone_whatsapp' => '081260020002',
                'instagram_handle' => '@kreatifdigital.mdn',
                'address' => 'Jl. Diponegoro No. 30 Lt. 4, Medan Polonia',
                'terms_accepted_at' => now()->subMonths(2),
                'terms_version' => '1.0',
                'is_blacklisted' => false,
                'customer_type' => 'corporate_agency',
                'company_name' => 'PT Kreatif Digital Agency Medan',
                'company_npwp' => '03.712.440.1-122.000',
                'pic_position' => 'Production Manager',
                'corporate_po_number' => 'PO/KDA/2026/XII-088',
                'corporate_doc_url' => 'corporate_docs/po-kreatif-digital-2026.pdf',
                'is_corporate_verified' => true,
                'corporate_verified_by_user_id' => $this->ownerId,
            ]
        );

        // 7. Crew Nonaktif untuk uji tombol Toggle Aktif/Nonaktif di Owner Dashboard
        User::updateOrCreate(
            ['email' => 'crew5.inactive@revpicture.com'],
            [
                'name' => 'Eko Saputra (Crew Audio & Boom - Nonaktif)',
                'phone' => '081377001105',
                'password' => $password,
                'role' => 'crew',
                'is_active' => false,
            ]
        );

        return [
            'dina' => ['user' => $dinaUser, 'profile' => $dinaProfile],
            'fajar' => ['user' => $fajarUser, 'profile' => $fajarProfile],
            'hendra' => ['user' => $hendraUser, 'profile' => $hendraProfile],
            'rizka' => ['user' => $rizkaUser, 'profile' => $rizkaProfile],
            'ph' => ['user' => $phUser, 'profile' => $phProfile],
            'agency' => ['user' => $agencyUser, 'profile' => $agencyProfile],
        ];
    }

    /**
     * CASE 01: Unpaid Online Hold (pending_payment) — Customer bisa uji Bayar DP / Lunas atau Cancel
     */
    private function seedOrder01UnpaidHold(array $cust): void
    {
        $code = 'REV-TEST-01';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(1, 10, 0);
        $due = $start->copy()->addDay();

        $p = $this->findProductByName('Sony Alpha A7 Mark IV');
        $rate = $this->getRate($p->id, '1_day');

        DB::transaction(function () use ($code, $cust, $start, $due, $p, $rate) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'hold_expires_at' => now()->addHours(4),
                'payment_status' => 'unpaid',
                'subtotal' => $rate->price,
                'total_amount' => $rate->price,
                'dp_amount_required' => round($rate->price * 0.60, 2),
                'dp_paid_amount' => 0,
                'balance_due' => $rate->price,
                'notes' => '[TEST CASE 01] Menunggu pembayaran DP online (Hold masih aktif).',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $rate->price);
            $this->addItemAndAllocateUnits($rentalId, $p, $rate, 1, $start, $due, 'held');
        });
    }

    /**
     * CASE 02: DP 60% Paid, menunggu pelunasan 40% di kasir (muncul di Tagihan Pelunasan & Jadwal Harian)
     */
    private function seedOrder02DpPaidPendingSettlement(array $cust): void
    {
        $code = 'REV-TEST-02';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(0, 21, 0);
        $due = $start->copy()->addDay();

        $p1 = $this->findProductByName('Sony FX3 Cinema Line');
        $r1 = $this->getRate($p1->id, '1_day');
        $p2 = $this->findProductByName('Sony FE 24-70mm F2.8 GM');
        $r2 = $this->getRate($p2->id, '1_day');
        $total = $r1->price + $r2->price;
        $dp = round($total * 0.60, 2);

        DB::transaction(function () use ($code, $cust, $start, $due, $p1, $r1, $p2, $r2, $total, $dp) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'notes' => '[TEST CASE 02] DP 60% terverifikasi, siap uji Pelunasan 40% di kasir Admin.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $this->addItemAndAllocateUnits($rentalId, $p1, $r1, 1, $start, $due, 'held');
            $this->addItemAndAllocateUnits($rentalId, $p2, $r2, 1, $start, $due, 'held');

            // Insert verified DP payment -> trigger otomatis update dp_paid, balance_due, payment_status='dp_paid', rental='confirmed', allocations='confirmed', & ledger!
            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'qris', $dp, now()->subHours(2), 'DP 60% via QRIS Online');
        });
    }

    /**
     * CASE 03: Fully Paid, siap Pickup hari ini (muncul di Jadwal Harian untuk uji Konfirmasi Pickup + 4 Jaminan)
     */
    private function seedOrder03FullyPaidReadyForPickup(array $cust): void
    {
        $code = 'REV-TEST-03';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(0, 22, 0);
        $due = $start->copy()->addDay();

        $p1 = $this->findProductByName('DJI Ronin RS 4 Pro Combo');
        $r1 = $this->getRate($p1->id, '1_day');
        $p2 = $this->findProductByName('Nanlite PavoTube II 30X');
        $r2 = $this->getRate($p2->id, '1_day');
        $total = $r1->price + $r2->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $p1, $r1, $p2, $r2, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'notes' => '[TEST CASE 03] Lunas 100%, siap uji Konfirmasi Pickup & Input 4 Jaminan di Admin.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $this->addItemAndAllocateUnits($rentalId, $p1, $r1, 1, $start, $due, 'held');
            $this->addItemAndAllocateUnits($rentalId, $p2, $r2, 1, $start, $due, 'held');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, now()->subHours(5), 'DP 60% Transfer BCA');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'cash', $sisa, now()->subHour(), 'Pelunasan 40% Kasir');
            $this->insertReceipt($orderId, 'RCP-TEST-03', $code, $cust['profile']->full_name, $total);
        });
    }

    /**
     * CASE 04: Active Rented (Tepat Waktu, jatuh tempo besok) — siap uji Pengembalian Normal atau Kerusakan
     */
    private function seedOrder04ActiveRentedOnTime(array $cust): void
    {
        $code = 'REV-TEST-04';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(0, 10, 0);
        $due = $start->copy()->addDay();

        $p1 = $this->findProductByName('Sony Alpha A7 Mark III');
        $r1 = $this->getRate($p1->id, '1_day');
        $p2 = $this->findProductByName('Sony FE 70-200mm F2.8 GM OSS');
        $r2 = $this->getRate($p2->id, '1_day');
        $total = $r1->price + $r2->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $p1, $r1, $p2, $r2, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_04_fajar.jpg',
                'notes' => '[TEST CASE 04] Sedang disewa (tepat waktu), siap uji proses Pengembalian di Admin.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $alloc1 = $this->addItemAndAllocateUnits($rentalId, $p1, $r1, 1, $start, $due, 'held');
            $alloc2 = $this->addItemAndAllocateUnits($rentalId, $p2, $r2, 1, $start, $due, 'held');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDay(), 'DP 60% Transfer');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'qris', $sisa, $start->copy()->subMinutes(15), 'Pelunasan 40% saat pickup');
            $this->insertFourCollaterals($orderId, $cust['profile']->full_name, $cust['profile']->nik, 'held_at_store', $start);

            // Transition ke active_rented (melewati fn_validate_subrental_pickup!)
            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'active_rented',
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => now(),
            ]);
            DB::table('rental_unit_allocations')->whereIn('id', array_merge($alloc1, $alloc2))->update([
                'allocation_status' => 'picked_up',
                'updated_at' => now(),
            ]);

            foreach (array_merge($alloc1, $alloc2) as $allocId) {
                $this->insertChecklist($allocId, 'pickup', 'Body / Unit Utama & Kelengkapan Standar', 1, 1, true, 'Kondisi mulus saat serah terima', $start);
            }
            $this->insertReceipt($orderId, 'RCP-TEST-04', $code, $cust['profile']->full_name, $total);
        });
    }

    /**
     * CASE 05: Active Rented OVERDUE (terlambat ~5 jam dari due_at) — uji Denda Keterlambatan otomatis!
     */
    private function seedOrder05ActiveRentedOverdue(array $cust): void
    {
        $code = 'REV-TEST-05';
        if ($this->orderExists($code)) {
            return;
        }

        // Mulai kemarin 14:00 WIB (1_day) -> due_at hari ini 14:00 WIB (~5 jam lewat dari 19:00 WIB)
        $start = $this->jakartaTime(-1, 14, 0);
        $due = $start->copy()->addDay();

        $p1 = $this->findProductByName('Canon EOS R');
        $r1 = $this->getRate($p1->id, '1_day');
        $p2 = $this->findProductByName('DJI Ronin RS 3 Gimbal Stabilizer');
        $r2 = $this->getRate($p2->id, '1_day');
        $total = $r1->price + $r2->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $p1, $r1, $p2, $r2, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_05_dina.jpg',
                'notes' => '[TEST CASE 05] TERLAMBAT (Overdue ~5 jam), siap uji kalkulasi denda keterlambatan otomatis.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $alloc1 = $this->addItemAndAllocateUnits($rentalId, $p1, $r1, 1, $start, $due, 'held');
            $alloc2 = $this->addItemAndAllocateUnits($rentalId, $p2, $r2, 1, $start, $due, 'held');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDay(), 'DP 60% Transfer');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'cash', $sisa, $start, 'Pelunasan 40% Kasir');
            $this->insertFourCollaterals($orderId, $cust['profile']->full_name, $cust['profile']->nik, 'held_at_store', $start);

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'active_rented',
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => now(),
            ]);
            DB::table('rental_unit_allocations')->whereIn('id', array_merge($alloc1, $alloc2))->update([
                'allocation_status' => 'picked_up',
                'updated_at' => now(),
            ]);

            foreach (array_merge($alloc1, $alloc2) as $allocId) {
                $this->insertChecklist($allocId, 'pickup', 'Unit Utama & Aksesoris Lengkap', 1, 1, true, 'OK saat serah terima', $start);
            }
            $this->insertReceipt($orderId, 'RCP-TEST-05', $code, $cust['profile']->full_name, $total);
        });
    }

    /**
     * CASE 06: Corporate Production House (Verified) — Paket Cinema + Crew On Duty (DP 60% tanpa 4 dokumen fisik)
     */
    private function seedOrder06CorporatePhActiveWithCrew(array $cust): void
    {
        $code = 'REV-TEST-06';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(0, 9, 0);
        $due = $start->copy()->addDays(2);

        $pkg = $this->findProductByName('Paket FX-6 + Lens DZO Film Set');
        $rate = $this->getRate($pkg->id, '1_day');
        $total = $rate->price * 2; // 2 hari
        $dp = round($total * 0.60, 2);

        DB::transaction(function () use ($code, $cust, $start, $due, $pkg, $rate, $total, $dp) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_06_ph_sinema.jpg',
                'notes' => '[TEST CASE 06] Klien Production House terverifikasi (PO), aktif dengan 1 Crew Pengawal (Negosiasi Honor).',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", 'multi_days', 2, $start, $due, 'pending_payment', $total);
            $allocs = $this->addItemAndAllocateUnits($rentalId, $pkg, $rate, 1, $start, $due, 'held', 2);

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDay(), 'DP 60% Corporate Transfer (PO/SNF/2026/XII-014)');

            // Assign Crew 3 sebelum transition active_rented (wajib karena required_crew_count = 1)
            $crewId = $this->crewIds[2] ?? $this->crewIds[0];
            $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crewId,
                'crew_role_title' => 'Pengawal Kamera FX6 & DZO Cinema',
                'job_tier' => 'Camera Escort',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'assigned',
                'confirmation_status' => 'accepted',
                'billing_type' => 'custom_negotiated',
                'daily_fee_snapshot' => 350000,
                'total_fee_charged' => 700000,
                'customer_fee_charged' => 700000,
                'agreed_crew_honorarium' => 500000,
                'payout_status' => 'unpaid',
                'notes' => 'Shooting TVC di Danau Toba (2 hari), honor bisa dinegosiasi ulang oleh Owner.',
            ]);

            // Transition ke active_rented (otomatis ubah crew menjadi on_duty via trigger!)
            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'active_rented',
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => now(),
            ]);
            DB::table('rental_unit_allocations')->whereIn('id', $allocs)->update([
                'allocation_status' => 'picked_up',
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * CASE 07: Corporate Agency — Paket Grip 1 Ton (2 Crew PENDING konfirmasi agar Crew 1 & Crew 2 bisa uji Accept/Decline!)
     */
    private function seedOrder07CorporateAgencyPendingCrewConfirm(array $cust): void
    {
        $code = 'REV-TEST-07';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(2, 9, 0);
        $due = $start->copy()->addDay();

        $pkg = $this->findProductByName('Paket Grip 1 Ton Full Truck');
        $rate = $this->getRate($pkg->id, '1_day');
        $total = $rate->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $pkg, $rate, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'notes' => '[TEST CASE 07] Paket Grip 1 Ton (2 Crew PENDING konfirmasi) — uji login crew1 & crew2 untuk Accept/Decline.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $this->addItemAndAllocateUnits($rentalId, $pkg, $rate, 1, $start, $due, 'held');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, now()->subHours(6), 'DP 60% Agency Transfer');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'transfer', $sisa, now()->subHours(3), 'Pelunasan 40% Agency');

            // 2 Crew Pending Confirmation
            $crew1 = $this->crewIds[0];
            $crew2 = $this->crewIds[1] ?? $this->crewIds[0];

            $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crew1,
                'crew_role_title' => 'Lead Grip & Mobil Box',
                'job_tier' => 'Grip Master',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'assigned',
                'confirmation_status' => 'pending',
                'billing_type' => 'bundled_in_package',
                'daily_fee_snapshot' => 0,
                'total_fee_charged' => 0,
                'customer_fee_charged' => 0,
                'agreed_crew_honorarium' => 450000,
                'payout_status' => 'unpaid',
                'notes' => 'Menunggu konfirmasi kesiapan dari Andi Pratama (crew1).',
            ]);

            $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crew2,
                'crew_role_title' => 'Asisten Grip Lapangan',
                'job_tier' => 'Best Boy',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'assigned',
                'confirmation_status' => 'pending',
                'billing_type' => 'bundled_in_package',
                'daily_fee_snapshot' => 0,
                'total_fee_charged' => 0,
                'customer_fee_charged' => 0,
                'agreed_crew_honorarium' => 350000,
                'payout_status' => 'unpaid',
                'notes' => 'Menunggu konfirmasi kesiapan dari Rizky Ramadhan (crew2).',
            ]);
        });
    }

    /**
     * CASE 08: Completed Rental + Crew READY TO PAY — uji Owner mencairkan honor kru via sp_payout_crew_honorarium!
     */
    private function seedOrder08CompletedCrewReadyToPay(array $cust): void
    {
        $code = 'REV-TEST-08';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(-5, 9, 0);
        $due = $start->copy()->addDays(2);
        $returned = $due->copy()->subMinutes(20);

        $pkg = $this->findProductByName('Paket Grip 1/2 Ton');
        $rate = $this->getRate($pkg->id, '1_day');
        $total = $rate->price * 2;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $returned, $pkg, $rate, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_08_grip.jpg',
                'notes' => '[TEST CASE 08] Selesai tepat waktu — Honor Crew 4 berstatus READY_TO_PAY, siap dicairkan Owner.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", 'multi_days', 2, $start, $due, 'pending_payment', $total);
            $allocs = $this->addItemAndAllocateUnits($rentalId, $pkg, $rate, 1, $start, $due, 'returned', 2);

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDays(2), 'DP 60% PH');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'transfer', $sisa, $returned, 'Pelunasan 40% PH');

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'completed',
                'returned_at' => $returned,
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => $returned,
            ]);

            $crew4 = $this->crewIds[3] ?? $this->crewIds[0];
            $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crew4,
                'crew_role_title' => 'Lead Gaffer & Grip Crew',
                'job_tier' => 'Lead Gaffer',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'completed',
                'confirmation_status' => 'accepted',
                'billing_type' => 'bundled_in_package',
                'daily_fee_snapshot' => 0,
                'total_fee_charged' => 0,
                'customer_fee_charged' => 0,
                'agreed_crew_honorarium' => 650000,
                'payout_status' => 'ready_to_pay',
                'notes' => 'Tugas selesai dengan baik. Siap dicairkan honorarium oleh Owner.',
            ]);
            $this->insertReceipt($orderId, 'RCP-TEST-08', $code, $cust['profile']->full_name, $total);
        });
    }

    /**
     * CASE 09: Completed Rental (Nov 2026) + Crew PAID (via sp_payout_crew_honorarium) + 1 Declined History
     */
    private function seedOrder09CompletedCrewPaidAndDeclinedHistory(array $cust): void
    {
        $code = 'REV-TEST-09';
        if ($this->orderExists($code)) {
            return;
        }

        $start = Carbon::create(2026, 11, 15, 10, 0, 0, 'Asia/Jakarta');
        $due = $start->copy()->addDay();
        $returned = $due->copy()->subMinutes(10);

        $pkg = $this->findProductByName('Paket FX-3 + Lens G-Master 4 Set');
        $rate = $this->getRate($pkg->id, '1_day');
        $total = $rate->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $returned, $pkg, $rate, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_09_dina_nov.jpg',
                'created_at' => $start->copy()->subDays(2),
                'notes' => '[TEST CASE 09] Riwayat Nov 2026 — Selesai bersih, honor Crew 1 sudah PAID & riwayat Crew 2 declined.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $this->addItemAndAllocateUnits($rentalId, $pkg, $rate, 1, $start, $due, 'returned');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDays(2), 'DP 60% Nov 2026');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'qris', $sisa, $start, 'Pelunasan 40% Nov 2026');
            $this->insertFourCollaterals($orderId, $cust['profile']->full_name, $cust['profile']->nik, 'held_at_store', $start);

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'completed',
                'returned_at' => $returned,
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => $returned,
            ]);
            // Kembalikan 4 jaminan setelah completed
            DB::table('rental_collaterals')->where('rental_order_id', $orderId)->update([
                'status' => 'returned',
                'returned_at' => $returned,
            ]);

            // Crew 2 declined
            $crew2 = $this->crewIds[1] ?? $this->crewIds[0];
            $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crew2,
                'crew_role_title' => 'Pengawal Kamera FX3 (Pengganti)',
                'job_tier' => 'Camera Escort',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'released',
                'confirmation_status' => 'declined',
                'billing_type' => 'bundled_in_package',
                'daily_fee_snapshot' => 0,
                'total_fee_charged' => 0,
                'customer_fee_charged' => 0,
                'agreed_crew_honorarium' => 400000,
                'payout_status' => 'cancelled',
                'notes' => 'Catatan Crew: Berhalangan hadir karena urusan keluarga.',
            ]);

            // Crew 1 completed & PAID via sp_payout_crew_honorarium
            $crew1 = $this->crewIds[0];
            $assignId = $this->insertCrewAssignment([
                'rental_id' => $rentalId,
                'crew_user_id' => $crew1,
                'crew_role_title' => 'Pengawal Kamera FX3 & G-Master',
                'job_tier' => 'Camera Escort',
                'start_at' => $start,
                'due_at' => $due,
                'assignment_status' => 'completed',
                'confirmation_status' => 'accepted',
                'billing_type' => 'bundled_in_package',
                'daily_fee_snapshot' => 0,
                'total_fee_charged' => 0,
                'customer_fee_charged' => 0,
                'agreed_crew_honorarium' => 450000,
                'payout_status' => 'ready_to_pay',
                'notes' => 'Pengawalan sukses, semua lensa kembali bersih.',
            ]);

            DB::statement('CALL sp_payout_crew_honorarium(?, ?, ?)', [$assignId, $this->ownerId, 'transfer']);
            $this->insertReceipt($orderId, 'RCP-TEST-09', $code, $cust['profile']->full_name, $total);
        });
    }

    /**
     * CASE 10: Completed dengan KLAIM KERUSAKAN AIR (water_damage_actioncam) + Kompensasi Weekend + Jaminan Ditahan
     */
    private function seedOrder10CompletedWithOpenDamageClaim(array $cust): void
    {
        $code = 'REV-TEST-10';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(-4, 10, 0);
        $due = $start->copy()->addDay();
        $returned = $due->copy()->addMinutes(30);

        $p = $this->findProductByName('Insta360 X5');
        $rate = $this->getRate($p->id, '1_day');
        $total = $rate->price;
        $dp = round($total * 0.60, 2);
        $sisa = $total - $dp;

        DB::transaction(function () use ($code, $cust, $start, $due, $returned, $p, $rate, $total, $dp, $sisa) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_10_hendra.jpg',
                'notes' => '[TEST CASE 10] Kerusakan air Insta360 X5 (melanggar larangan air), klaim menunggu pelunasan & jaminan ditahan.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $allocs = $this->addItemAndAllocateUnits($rentalId, $p, $rate, 1, $start, $due, 'returned');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDay(), 'DP 60%');
            $this->insertPayment($orderId, $rentalId, 'final_settlement', 'cash', $sisa, $start, 'Pelunasan 40%');
            // 4 jaminan ditahan karena sengketa klaim (retained_dispute)
            $this->insertFourCollaterals($orderId, $cust['profile']->full_name, $cust['profile']->nik, 'retained_dispute', $start);

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'completed',
                'returned_at' => $returned,
                'damage_fee_amount' => 2400000,
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => $returned,
            ]);

            // Set unit menjadi damaged
            $alloc = DB::table('rental_unit_allocations')->where('id', $allocs[0])->first();
            DB::table('product_units')->where('id', $alloc->product_unit_id)->update([
                'condition_status' => 'damaged',
                'notes' => 'Masuk air laut saat digunakan pelanggan (CLM-TEST-WATER-01). Menunggu service resmi.',
                'updated_at' => now(),
            ]);

            // Checklist return gagal
            $this->insertChecklist($allocs[0], 'return', 'Body Kamera & Port USB-C Insta360 X5', 1, 1, false, 'Indikator air merah, kamera mati total terkena air', $returned);

            // Buat Damage Claim open / awaiting_payment + items (service_fee + weekend_compensation)
            $claimId = DB::table('damage_claims')->insertGetId([
                'rental_id' => $rentalId,
                'rental_unit_allocation_id' => $allocs[0],
                'claim_code' => 'CLM-TEST-WATER-01',
                'incident_type' => 'water_damage_actioncam',
                'payment_due_date' => now()->addDays(7)->toDateString(),
                'replacement_loan_provided' => false,
                'total_claim_amount' => 2400000,
                'paid_amount' => 0,
                'status' => 'awaiting_payment',
                'notes' => 'Pelanggan melanggar larangan penggunaan air pada Insta360 X5. Baru membayar cicilan pertama Rp 500.000.',
                'created_by_admin_id' => $this->adminId,
                'created_at' => $returned,
                'updated_at' => $returned,
            ]);

            DB::table('damage_claim_items')->insert([
                [
                    'damage_claim_id' => $claimId,
                    'charge_type' => 'service_fee',
                    'description' => 'Penggantian mainboard & modul lensa basah di service center resmi',
                    'weekend_period_start' => null,
                    'weekend_period_end' => null,
                    'amount' => 1800000,
                    'created_at' => $returned,
                ],
                [
                    'damage_claim_id' => $claimId,
                    'charge_type' => 'weekend_compensation',
                    'description' => 'Kompensasi kehilangan sewa 2 akhir pekan selama masa perbaikan',
                    'weekend_period_start' => now()->next(Carbon::SATURDAY)->toDateString(),
                    'weekend_period_end' => now()->next(Carbon::SATURDAY)->addDays(8)->toDateString(),
                    'amount' => 600000,
                    'created_at' => $returned,
                ],
            ]);

            // Cicilan klaim pertama Rp 500.000 (trigger otomatis update paid_amount = 500.000 & post ke ledger!)
            $this->insertPayment($orderId, $rentalId, 'claim_payment', 'transfer', 500000, now()->subDays(2), 'Cicilan 1 Klaim CLM-TEST-WATER-01', $claimId);
        });
    }

    /**
     * CASE 11: Store Internal Incident Refund (0% fee, 100% refund)
     */
    private function seedOrder11StoreIncidentRefund(array $cust): void
    {
        $code = 'REV-TEST-11';
        if ($this->orderExists($code)) {
            return;
        }

        $start = $this->jakartaTime(-6, 10, 0);
        $due = $start->copy()->addDay();

        $p = $this->findProductByName('Nanlux Evoke 2400B');
        $rate = $this->getRate($p->id, '1_day');
        $total = $rate->price;
        $dp = round($total * 0.60, 2);

        DB::transaction(function () use ($code, $cust, $start, $due, $p, $rate, $total, $dp) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'online',
                'customer_id' => $cust['user']->id,
                'customer_profile_id' => $cust['profile']->id,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => $dp,
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'created_at' => $start->copy()->subDays(3),
                'notes' => '[TEST CASE 11] Pembatalan insiden internal toko — Refund penuh 100% DP.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", '1_day', 1, $start, $due, 'pending_payment', $total);
            $allocs = $this->addItemAndAllocateUnits($rentalId, $p, $rate, 1, $start, $due, 'released');

            $this->insertPayment($orderId, $rentalId, 'down_payment_60', 'transfer', $dp, $start->copy()->subDays(3), 'DP 60%');
            $this->insertPayment($orderId, $rentalId, 'incident_refund', 'transfer', $dp, $start->copy()->subDay(), 'Refund penuh 100% karena ballast lampu bermasalah saat QC');

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'incident_refunded',
                'updated_at' => $start->copy()->subDay(),
            ]);
            DB::table('rental_orders')->where('id', $orderId)->update([
                'payment_status' => 'refunded',
                'balance_due' => 0,
                'updated_at' => $start->copy()->subDay(),
            ]);
            DB::table('rental_cancellations')->insert([
                'rental_order_id' => $orderId,
                'cancellation_type' => 'store_internal_incident',
                'cancelled_at' => $start->copy()->subDay(),
                'days_before_start' => 1,
                'fee_percentage' => 0,
                'fee_amount' => 0,
                'refund_amount' => $dp,
                'reason' => 'Unit mengalami kendala ballast saat QC pra-pengambilan, refund 100% ke pelanggan.',
                'processed_by_admin_id' => $this->adminId,
            ]);
        });
    }

    /**
     * CASE 12: Offline Walk-In Order (channel = offline, durasi 7_days mingguan, Okt 2026)
     */
    private function seedOrder12OfflineWalkInWeeklyOct(array $cust): void
    {
        $code = 'REV-TEST-12';
        if ($this->orderExists($code)) {
            return;
        }

        $start = Carbon::create(2026, 10, 12, 10, 0, 0, 'Asia/Jakarta');
        $due = $start->copy()->addDays(7);
        $returned = $due->copy()->subMinutes(30);

        $p = $this->findProductByName('Sony FX6 Cinema Line');
        $rate = $this->getRate($p->id, '7_days') ?? $this->getRate($p->id, '1_day');
        $durationType = $rate->rate_code === '7_days' ? '7_days' : 'multi_days';
        $total = $rate->rate_code === '7_days' ? $rate->price : ($rate->price * 7);

        DB::transaction(function () use ($code, $start, $due, $returned, $p, $rate, $durationType, $total) {
            $orderId = $this->insertOrder([
                'order_code' => $code,
                'channel' => 'offline',
                'customer_id' => null,
                'customer_profile_id' => null,
                'walkin_customer_name' => 'Reza Mahendra (Walk-In)',
                'walkin_customer_phone' => '081366554433',
                'walkin_instagram' => '@rezamahendra.doc',
                'created_by_admin_id' => $this->adminId,
                'payment_status' => 'unpaid',
                'subtotal' => $total,
                'total_amount' => $total,
                'dp_amount_required' => round($total * 0.60, 2),
                'dp_paid_amount' => 0,
                'balance_due' => $total,
                'pickup_photo_path' => 'pickup_photos/test_case_12_walkin_oct.jpg',
                'created_at' => $start,
                'notes' => '[TEST CASE 12] Walk-In Offline 7 Hari (Okt 2026) — mengisi tren finansial 3 bulan.',
            ]);

            $rentalId = $this->insertRental($orderId, "{$code}-A", $durationType, 7, $start, $due, 'pending_payment', $total);
            $this->addItemAndAllocateUnits($rentalId, $p, $rate, 1, $start, $due, 'returned');

            $this->insertPayment($orderId, $rentalId, 'full_payment', 'cash', $total, $start, 'Pembayaran Penuh Walk-In Kasir (Okt 2026)');
            $this->insertFourCollaterals($orderId, 'Reza Mahendra', '1271091102900009', 'held_at_store', $start);

            DB::table('rentals')->where('id', $rentalId)->update([
                'status' => 'completed',
                'returned_at' => $returned,
                'packing_slip_signed' => true,
                'packing_slip_signed_at' => $start,
                'updated_at' => $returned,
            ]);
            DB::table('rental_collaterals')->where('rental_order_id', $orderId)->update([
                'status' => 'returned',
                'returned_at' => $returned,
            ]);
            $this->insertReceipt($orderId, 'RCP-TEST-12', $code, 'Reza Mahendra (Walk-In)', $total);
        });
    }

    /**
     * Set 2 unit bebas ke status maintenance agar bisa diuji di Admin Dashboard (Restore) & Crew Dashboard
     */
    private function seedMaintenanceUnits(): void
    {
        $existingMaint = DB::table('product_units')->where('condition_status', 'maintenance')->count();
        if ($existingMaint >= 2) {
            return;
        }

        $candidates = DB::table('product_units as pu')
            ->where('pu.condition_status', 'available')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('rental_unit_allocations as rua')
                    ->whereColumn('rua.product_unit_id', 'pu.id')
                    ->whereIn('rua.allocation_status', ['held', 'confirmed', 'picked_up']);
            })
            ->orderByDesc('pu.id')
            ->limit(2 - $existingMaint)
            ->get();

        $notes = [
            'Kalibrasi sensor & pembersihan rutin berkala di workshop REV PICTURE.',
            'Penggantian karet grip & update firmware terbaru sebelum disewakan kembali.',
        ];

        foreach ($candidates as $idx => $u) {
            DB::table('product_units')->where('id', $u->id)->update([
                'condition_status' => 'maintenance',
                'notes' => $notes[$idx % count($notes)],
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Seed 1 Usulan Blacklist Pending Approval & 1 Rejected (agar Owner bisa uji Approve/Reject)
     */
    private function seedBlacklistProposals(array $hendra, array $rizka): void
    {
        $hasPending = DB::table('customer_blacklists')
            ->where('customer_profile_id', $hendra['profile']->id)
            ->where('status', 'pending_owner_approval')
            ->exists();

        if (! $hasPending) {
            DB::table('customer_blacklists')->insert([
                'customer_profile_id' => $hendra['profile']->id,
                'identifier_nik' => $hendra['profile']->nik,
                'identifier_phone' => $hendra['profile']->phone_whatsapp,
                'identifier_instagram' => $hendra['profile']->instagram_handle,
                'reason_category' => 'uncooperative_dispute',
                'description' => 'Pelanggan tidak kooperatif menyelesaikan sisa klaim kerusakan air Insta360 X5 (CLM-TEST-WATER-01) sebesar Rp 1.900.000.',
                'evidence_path' => 'blacklist_evidences/chat_hendra_clm_water.jpg',
                'status' => 'pending_owner_approval',
                'proposed_by_user_id' => $this->adminId,
                'created_at' => now()->subHours(6),
                'updated_at' => now()->subHours(6),
            ]);
        }

        $hasRejected = DB::table('customer_blacklists')
            ->where('customer_profile_id', $rizka['profile']->id)
            ->where('status', 'rejected')
            ->exists();

        if (! $hasRejected) {
            DB::table('customer_blacklists')->insert([
                'customer_profile_id' => $rizka['profile']->id,
                'identifier_nik' => $rizka['profile']->nik,
                'identifier_phone' => $rizka['profile']->phone_whatsapp,
                'identifier_instagram' => $rizka['profile']->instagram_handle,
                'reason_category' => 'non_technical_late',
                'description' => 'Usulan blacklist karena keterlambatan 2 jam (namun pelanggan sudah kooperatif dan melunasi denda).',
                'evidence_path' => null,
                'status' => 'rejected',
                'proposed_by_user_id' => $this->adminId,
                'approved_by_owner_id' => $this->ownerId,
                'approved_at' => now()->subDays(10),
                'created_at' => now()->subDays(11),
                'updated_at' => now()->subDays(10),
            ]);
        }
    }

    /**
     * Seed Pengeluaran Operasional Owner di Okt, Nov, Des 2026 agar grafik & ringkasan keuangan Owner lengkap
     */
    private function seedOwnerExpenses(): void
    {
        $expenses = [
            [
                'category' => 'utilities_rent',
                'amount' => 3500000,
                'date' => '2026-10-05 10:00:00+07',
                'desc' => '[Ruko Jl. Dr. Mansyur] Sewa Ruko & Listrik PLN Oktober 2026 (Sumber: Rekening BCA Bisnis)',
            ],
            [
                'category' => 'staff_salary',
                'amount' => 4200000,
                'date' => '2026-10-28 16:00:00+07',
                'desc' => '[Tim Front Office] Gaji Admin Kasir & QC Oktober 2026 (Sumber: Rekening BCA Bisnis)',
            ],
            [
                'category' => 'utilities_rent',
                'amount' => 3650000,
                'date' => '2026-11-05 10:00:00+07',
                'desc' => '[Ruko Jl. Dr. Mansyur] Sewa Ruko, Listrik & Internet November 2026 (Sumber: Rekening BCA Bisnis)',
            ],
            [
                'category' => 'equipment_maintenance',
                'amount' => 850000,
                'date' => '2026-11-18 14:30:00+07',
                'desc' => '[Sony Service Center Medan] Pembersihan sensor FX6 & kalibrasi gimbal RS4 (Sumber: Kas Tunai Toko)',
            ],
            [
                'category' => 'asset_purchase',
                'amount' => 1450000,
                'date' => '2026-12-03 11:15:00+07',
                'desc' => '[Toko Kamera Medan] Pembelian 4x Baterai NP-FZ100 & Dry Cabinet Silica (Sumber: Rekening BCA Bisnis)',
            ],
            [
                'category' => 'operational_misc',
                'amount' => 425000,
                'date' => '2026-12-08 15:00:00+07',
                'desc' => '[Operasional Toko] Kertas Struk Thermal 58/80mm, Lakban Gaffer & BBM Mobil Box (Sumber: Kas Tunai Toko)',
            ],
        ];

        foreach ($expenses as $e) {
            $exists = DB::table('financial_transactions')
                ->where('type', 'expense')
                ->where('description', $e['desc'])
                ->exists();

            if (! $exists) {
                DB::table('financial_transactions')->insert([
                    'type' => 'expense',
                    'category' => $e['category'],
                    'reference_type' => 'manual_expense',
                    'reference_id' => null,
                    'amount' => $e['amount'],
                    'description' => $e['desc'],
                    'transaction_date' => $e['date'],
                    'recorded_by_user_id' => $this->ownerId,
                    'created_at' => now(),
                ]);
            }
        }
    }

    // ==================== HELPER METHODS ====================

    private function orderExists(string $orderCode): bool
    {
        return DB::table('rental_orders')->where('order_code', $orderCode)->exists();
    }

    private function jakartaTime(int $dayOffset, int $hour, int $minute = 0): Carbon
    {
        return Carbon::now('Asia/Jakarta')
            ->startOfDay()
            ->addDays($dayOffset)
            ->setTime($hour, $minute, 0);
    }

    private function findProductByName(string $nameLike): object
    {
        $p = DB::table('products')
            ->where('name', 'ILIKE', "%{$nameLike}%")
            ->orderBy('id')
            ->first();

        if (! $p) {
            throw new \RuntimeException("Produk tidak ditemukan di katalog: {$nameLike}");
        }

        return $p;
    }

    private function getRate(int $productId, string $rateCode): ?object
    {
        return DB::table('product_rates')
            ->where('product_id', $productId)
            ->where('rate_code', $rateCode)
            ->where('is_active', true)
            ->first()
            ?? DB::table('product_rates')
                ->where('product_id', $productId)
                ->where('is_active', true)
                ->orderBy('duration_hours')
                ->first();
    }

    private function insertOrder(array $data): int
    {
        $now = now();
        return DB::table('rental_orders')->insertGetId(array_merge([
            'terms_accepted_at' => $now,
            'created_at' => $data['created_at'] ?? $now,
            'updated_at' => $now,
        ], $data));
    }

    private function insertRental(
        int $orderId,
        string $subCode,
        string $durationType,
        int $daysCount,
        Carbon $startAt,
        Carbon $dueAt,
        string $status,
        float $amount
    ): int {
        return DB::table('rentals')->insertGetId([
            'rental_order_id' => $orderId,
            'sub_booking_code' => $subCode,
            'duration_type' => $durationType,
            'rental_days_count' => $daysCount,
            'start_at' => $startAt,
            'due_at' => $dueAt,
            'status' => $status,
            'late_fee_hourly_rate_pct' => 10.00,
            'late_fee_amount' => 0,
            'damage_fee_amount' => 0,
            'subtotal' => $amount,
            'total_amount' => $amount,
            'packing_slip_signed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addItemAndAllocateUnits(
        int $rentalId,
        object $product,
        object $rate,
        int $qty,
        Carbon $startAt,
        Carbon $dueAt,
        string $allocationStatus,
        int $daysMultiplier = 1
    ): array {
        $lineTotal = (float) $rate->price * $qty * $daysMultiplier;
        $rentalItemId = DB::table('rental_items')->insertGetId([
            'rental_id' => $rentalId,
            'product_id' => $product->id,
            'product_rate_id' => $rate->id,
            'rate_label_snapshot' => $rate->rate_label,
            'unit_price_snapshot' => $rate->price,
            'quantity' => $qty,
            'line_total' => $lineTotal,
            'created_at' => now(),
        ]);

        // Tentukan daftar komponen produk fisik yang harus dialokasikan
        $components = [];
        if ($product->is_package) {
            $pkgItems = DB::table('package_items')
                ->where('package_product_id', $product->id)
                ->get();
            foreach ($pkgItems as $pi) {
                $components[] = [
                    'product_id' => (int) $pi->component_product_id,
                    'qty' => (int) $pi->quantity * $qty,
                ];
            }
        } else {
            $components[] = [
                'product_id' => (int) $product->id,
                'qty' => $qty,
            ];
        }

        $periodStr = '['.$startAt->copy()->subMinutes(60)->toIso8601String().','.$dueAt->copy()->addMinutes(60)->toIso8601String().')';
        $allocIds = [];

        foreach ($components as $comp) {
            $avail = DB::select(
                'SELECT unit_id AS product_unit_id FROM fn_get_available_units(?, ?, ?, 60) LIMIT ?',
                [$comp['product_id'], $startAt->toIso8601String(), $dueAt->toIso8601String(), $comp['qty']]
            );

            // Jika untuk histori lampau (returned/released) tidak ketemu via available, ambil unit pertama produk tsb
            if (count($avail) < $comp['qty'] && in_array($allocationStatus, ['returned', 'released'], true)) {
                $fallback = DB::table('product_units')
                    ->where('product_id', $comp['product_id'])
                    ->limit($comp['qty'])
                    ->get(['id as product_unit_id']);
                $avail = $fallback->all();
            }

            foreach ($avail as $u) {
                $allocIds[] = DB::table('rental_unit_allocations')->insertGetId([
                    'rental_item_id' => $rentalItemId,
                    'product_unit_id' => $u->product_unit_id,
                    'custom_buffer_minutes' => 60,
                    'rental_period' => $periodStr,
                    'allocation_status' => $allocationStatus,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $allocIds;
    }

    private function insertPayment(
        int $orderId,
        ?int $rentalId,
        string $type,
        string $method,
        float $amount,
        Carbon $paidAt,
        string $notes,
        ?int $damageClaimId = null
    ): int {
        return DB::table('payments')->insertGetId([
            'rental_order_id' => $orderId,
            'rental_id' => $rentalId,
            'damage_claim_id' => $damageClaimId,
            'payment_type' => $type,
            'method' => $method,
            'amount' => $amount,
            'status' => 'verified',
            'verified_by_admin_id' => $this->adminId,
            'paid_at' => $paidAt,
            'notes' => $notes,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);
    }

    private function insertFourCollaterals(int $orderId, string $holderName, string $nik, string $status, Carbon $receivedAt): void
    {
        $docs = [
            ['type' => 'ktp', 'num' => $nik],
            ['type' => 'sim', 'num' => 'SIM-A-'.substr($nik, -8)],
            ['type' => 'kk', 'num' => 'KK-'.substr($nik, 0, 12)],
            ['type' => 'stnk', 'num' => 'BK-'.substr($nik, -4).'-REV'],
        ];

        foreach ($docs as $d) {
            DB::table('rental_collaterals')->insert([
                'rental_order_id' => $orderId,
                'document_type' => $d['type'],
                'document_number' => $d['num'],
                'holder_name' => $holderName,
                'status' => $status,
                'received_at' => $receivedAt,
                'handled_by_admin_id' => $this->adminId,
            ]);
        }
    }

    private function insertChecklist(
        int $allocationId,
        string $phase,
        string $itemName,
        int $expectedQty,
        int $actualQty,
        bool $isOk,
        string $note,
        Carbon $checkedAt
    ): void {
        DB::table('unit_handover_checklists')->insert([
            'rental_unit_allocation_id' => $allocationId,
            'phase' => $phase,
            'inclusion_name' => $itemName,
            'expected_qty' => $expectedQty,
            'actual_qty' => $actualQty,
            'is_ok' => $isOk,
            'condition_note' => $note,
            'checked_by_admin_id' => $this->adminId,
            'checked_at' => $checkedAt,
        ]);
    }

    private function insertCrewAssignment(array $data): int
    {
        $period = '['.$data['start_at']->toIso8601String().','.$data['due_at']->toIso8601String().')';

        return DB::table('rental_crew_assignments')->insertGetId([
            'rental_id' => $data['rental_id'],
            'crew_user_id' => $data['crew_user_id'],
            'crew_role_title' => $data['crew_role_title'],
            'job_tier' => $data['job_tier'],
            'assignment_period' => $period,
            'assignment_status' => $data['assignment_status'],
            'confirmation_status' => $data['confirmation_status'],
            'assigned_by_owner_id' => $this->ownerId,
            'billing_type' => $data['billing_type'],
            'daily_fee_snapshot' => $data['daily_fee_snapshot'],
            'total_fee_charged' => $data['total_fee_charged'],
            'customer_fee_charged' => $data['customer_fee_charged'],
            'agreed_crew_honorarium' => $data['agreed_crew_honorarium'],
            'payout_status' => $data['payout_status'],
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertReceipt(int $orderId, string $receiptNumber, string $orderCode, string $customerName, float $total): void
    {
        if (DB::table('receipts')->where('receipt_number', $receiptNumber)->exists()) {
            return;
        }

        DB::table('receipts')->insert([
            'rental_order_id' => $orderId,
            'receipt_number' => $receiptNumber,
            'snapshot_payload' => json_encode([
                'order_code' => $orderCode,
                'customer_name' => $customerName,
                'total_amount' => $total,
                'store' => 'REV PICTURE MEDAN',
            ]),
            'print_count' => 1,
            'printed_by_user_id' => $this->adminId,
            'printed_at' => now(),
        ]);
    }
}
