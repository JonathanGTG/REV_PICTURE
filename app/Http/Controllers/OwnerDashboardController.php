<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class OwnerDashboardController extends Controller
{
    private const CREW_SPECIALTIES = [
        'Camera Assistant & Lens Tech',
        'Lighting & Grip Crew (Gaffer Team)',
        'Power & Genset Technician',
        'Broadcast & Live Streaming Crew',
        'Cameraman / DOP (Director of Photography)',
    ];

    public function index(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mengakses Executive Dashboard.');
        }

        // 1. Laporan Finansial Bulanan (Omset, Denda, Klaim, Biaya Operasional, Laba Bersih)
        $financialSummaries = DB::table('v_owner_financial_summary_monthly')
            ->orderByDesc('month_period')
            ->get();

        // 1b. Riwayat & Komposisi Pengeluaran Kas Toko (financial_transactions type = expense)
        $recentExpenses = DB::table('financial_transactions as ft')
            ->leftJoin('users as u', 'u.id', '=', 'ft.recorded_by_user_id')
            ->where('ft.type', 'expense')
            ->select('ft.*', 'u.name as recorder_name')
            ->orderByDesc('ft.transaction_date')
            ->orderByDesc('ft.id')
            ->limit(30)
            ->get();

        $expenseBreakdown = DB::table('financial_transactions')
            ->where('type', 'expense')
            ->select('category', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as total_amount'))
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->get();

        // 2. Peringkat Produk Terlaris & Kontribusi Omset
        $topProducts = DB::table('v_top_rented_products')
            ->orderByDesc('gross_rental_revenue')
            ->orderByDesc('total_rental_orders')
            ->limit(15)
            ->get();

        // 3. Tingkat Utilisasi & Produktivitas Aset Unit Fisik
        $equipmentUtilization = DB::table('v_equipment_utilization_rate')
            ->orderByDesc('total_rented_times')
            ->orderByDesc('total_revenue_generated')
            ->limit(25)
            ->get();

        // 4. Rekapitulasi Klaim Kerusakan & Kompensasi Weekend
        $damageClaims = DB::table('v_damage_claims_recap')
            ->orderByDesc('incident_reported_at')
            ->get();

        // 5. Timeline Audit Log Aktivitas Database (Audit Trail Terpadu)
        $auditTrail = DB::table('v_audit_trail_timeline')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        // 6. Analisis Reputasi Pelanggan (CRM & Loyalitas)
        $customerReputations = DB::table('v_customer_rental_reputation')
            ->orderByDesc('lifetime_spending')
            ->limit(15)
            ->get();

        // 7. Data Khusus Manajemen Kru Freelance (Otoritas Penuh Owner)
        $crewAssignments = DB::table('v_crew_assignments_schedule')
            ->orderByDesc('start_at')
            ->get();

        $crewRoster = DB::table('users')
            ->where('role', 'crew')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $allCrews = DB::table('users')
            ->where('role', 'crew')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        // Seluruh sub-rental confirmed/active agar Owner dapat menugaskan kru (prioritas yang butuh operator)
        $rentalsNeedingCrew = DB::table('rentals as r')
            ->join('rental_orders as ro', 'ro.id', '=', 'r.rental_order_id')
            ->join('rental_items as ri', 'ri.rental_id', '=', 'r.id')
            ->join('products as p', 'p.id', '=', 'ri.product_id')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'ro.customer_profile_id')
            ->whereIn('r.status', ['confirmed', 'active_rented', 'partial_return'])
            ->select(
                'r.id as rental_id',
                'r.sub_booking_code',
                'ro.order_code',
                'r.start_at',
                'r.due_at',
                'r.status as rental_status',
                DB::raw("STRING_AGG(DISTINCT p.name, ', ') as product_name"),
                DB::raw('MAX(p.required_crew_count) as required_crew_count'),
                DB::raw("COALESCE(cp.full_name, ro.walkin_customer_name, 'Pelanggan') as customer_name"),
                DB::raw("COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone, '-') as customer_phone"),
                DB::raw("(SELECT count(*) FROM rental_crew_assignments rca WHERE rca.rental_id = r.id AND rca.assignment_status IN ('assigned', 'on_duty')) as current_assigned_crew_count")
            )
            ->groupBy('r.id', 'r.sub_booking_code', 'ro.order_code', 'r.start_at', 'r.due_at', 'r.status', 'cp.full_name', 'ro.walkin_customer_name', 'cp.phone_whatsapp', 'ro.walkin_customer_phone')
            ->orderByDesc(DB::raw('MAX(p.required_crew_count)'))
            ->orderByDesc('r.start_at')
            ->limit(30)
            ->get();

        // Metrik Ringkasan Eksekutif (KPIs)
        $rentedUnitCount = DB::table('rental_unit_allocations')->where('allocation_status', 'picked_up')->distinct('product_unit_id')->count('product_unit_id');
        $availableConditionCount = DB::table('product_units')->where('condition_status', 'available')->count();

        $kpi = [
            'total_units' => DB::table('product_units')->count(),
            'available_units' => max(0, $availableConditionCount - $rentedUnitCount),
            'rented_units' => $rentedUnitCount,
            'maintenance_units' => DB::table('product_units')->whereIn('condition_status', ['maintenance', 'damaged'])->count(),
            'active_rentals_count' => DB::table('rentals')->whereIn('status', ['active_rented', 'partial_return'])->count(),
            'total_customers' => DB::table('customer_profiles')->count(),
            'blacklisted_count' => DB::table('customer_profiles')->where('is_blacklisted', true)->count(),
            'total_packages' => DB::table('products')->where('is_package', true)->count(),
            'total_crews' => $crewRoster->count(),
            'pending_payouts' => $crewAssignments->whereIn('payout_status', ['unpaid', 'ready_to_pay'])->where('agreed_crew_honorarium', '>', 0)->count(),
            'pending_payout_amount' => $crewAssignments->whereIn('payout_status', ['unpaid', 'ready_to_pay'])->sum('agreed_crew_honorarium'),
            'paid_payout_amount' => $crewAssignments->where('payout_status', 'paid')->sum('agreed_crew_honorarium'),
            'active_on_duty_crews' => $crewAssignments->whereIn('assignment_status', ['assigned', 'on_duty'])->count(),
        ];

        // 8. Portofolio Klien Institusi, Production House & Agensi (View v_corporate_client_portfolio)
        $corporatePortfolio = DB::table('v_corporate_client_portfolio')
            ->orderByDesc('total_business_volume')
            ->get();

        // 9. Daftar Usulan & Otorisasi Blacklist Pelanggan (customer_blacklists)
        $blacklistProposals = DB::table('customer_blacklists as cb')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'cb.customer_profile_id')
            ->leftJoin('users as proposer', 'proposer.id', '=', 'cb.proposed_by_user_id')
            ->leftJoin('users as approver', 'approver.id', '=', 'cb.approved_by_owner_id')
            ->select(
                'cb.*',
                'cp.full_name as customer_name',
                'proposer.name as proposer_name',
                'approver.name as approver_name'
            )
            ->orderByRaw("CASE WHEN cb.status = 'pending_owner_approval' THEN 0 ELSE 1 END")
            ->orderByDesc('cb.created_at')
            ->get();

        $crewSpecialties = self::CREW_SPECIALTIES;

        return view('owner.dashboard', compact(
            'financialSummaries',
            'recentExpenses',
            'expenseBreakdown',
            'topProducts',
            'equipmentUtilization',
            'damageClaims',
            'auditTrail',
            'customerReputations',
            'crewAssignments',
            'crewRoster',
            'allCrews',
            'rentalsNeedingCrew',
            'kpi',
            'corporatePortfolio',
            'blacklistProposals',
            'crewSpecialties'
        ));
    }

    public function storeExpense(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mencatat pengeluaran kas.');
        }

        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'category' => ['required', 'string', 'in:utilities_rent,staff_salary,equipment_maintenance,asset_purchase,operational_misc'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'funding_source' => ['required', 'string', 'max:60'],
            'recipient' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.000.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
        ]);

        $desc = trim($validated['description']);
        if (! empty($validated['recipient'])) {
            $desc = '['.trim($validated['recipient']).'] '.$desc;
        }
        $desc .= ' (Sumber: '.$validated['funding_source'].')';

        try {
            DB::transaction(function () use ($validated, $desc) {
                $ownerId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");

                DB::table('financial_transactions')->insert([
                    'type' => 'expense',
                    'category' => $validated['category'],
                    'reference_type' => 'manual_expense',
                    'reference_id' => null,
                    'amount' => $validated['amount'],
                    'description' => $desc,
                    'transaction_date' => $validated['transaction_date'].' '.now()->format('H:i:s'),
                    'recorded_by_user_id' => $ownerId,
                    'created_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            return redirect()->route('owner.dashboard', ['tab' => 'expenses'])
                ->withErrors(['expense' => $e->getMessage()]);
        }

        $fmt = number_format((float) $validated['amount'], 0, ',', '.');

        return redirect()->route('owner.dashboard', ['tab' => 'expenses'])
            ->with('success', "Pengeluaran kas Rp {$fmt} berhasil dicatat dan langsung diperhitungkan pada laporan arus kas bulanan!");
    }

    public function storeCrew(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak menambahkan akun kru baru.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'specialty' => ['required', 'string', 'max:60', Rule::in(self::CREW_SPECIALTIES)],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'phone.unique' => 'Nomor HP/WA tersebut sudah terdaftar pada akun lain.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'specialty.required' => 'Spesialisasi / divisi wajib dipilih.',
            'specialty.in' => 'Pilih salah satu spesialisasi / divisi yang tersedia.',
        ]);

        $fullName = trim($validated['name']);
        if (! empty($validated['specialty'])) {
            $fullName .= ' (Crew '.trim($validated['specialty']).')';
        }

        DB::transaction(function () use ($validated, $fullName) {
            $ownerId = Auth::id();
            $crew = User::create([
                'name' => $fullName,
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'password' => Hash::make($validated['password']),
                'role' => 'crew',
                'is_active' => true,
            ]);

            DB::table('activity_logs')->insert([
                'table_name' => 'users',
                'record_id' => $crew->id,
                'action' => 'INSERT',
                'new_data' => json_encode(['name' => $crew->name, 'email' => $crew->email, 'role' => 'crew']),
                'description' => "Owner menambahkan akun kru baru: {$crew->name} ({$crew->email})",
                'performed_by_user_id' => $ownerId,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('owner.dashboard', ['tab' => 'crews'])
            ->with('success', "Akun kru baru {$fullName} berhasil ditambahkan! Kru kini bisa langsung login di halaman /login dan dipilih untuk penugasan.");
    }

    public function toggleCrewStatus(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak.');
        }

        $crew = User::where('role', 'crew')->findOrFail($id);
        $nextState = ! $crew->is_active;

        DB::transaction(function () use ($crew, $nextState) {
            $ownerId = Auth::id();
            $crew->update(['is_active' => $nextState]);

            DB::table('activity_logs')->insert([
                'table_name' => 'users',
                'record_id' => $crew->id,
                'action' => 'UPDATE',
                'old_data' => json_encode(['is_active' => ! $nextState]),
                'new_data' => json_encode(['is_active' => $nextState]),
                'description' => 'Owner '.($nextState ? 'mengaktifkan' : 'menonaktifkan')." akun kru: {$crew->name}",
                'performed_by_user_id' => $ownerId,
                'created_at' => now(),
            ]);
        });

        $label = $nextState ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()->route('owner.dashboard', ['tab' => 'crews'])
            ->with('success', "Akun kru {$crew->name} berhasil {$label}.");
    }

    public function assignCrew(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak menugaskan dan menegosiasikan rate kru.');
        }

        $validated = $request->validate([
            'rental_id' => 'required|exists:rentals,id',
            'crew_user_id' => 'required|exists:users,id',
            'job_tier' => 'required|in:Lead Gaffer,Grip Master,DOP Assistant,Operator,Camera Escort,Best Boy',
            'billing_type' => 'required|in:bundled_in_package,custom_negotiated',
            'customer_fee_charged' => 'required|numeric|min:0',
            'agreed_crew_honorarium' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $rental = DB::table('rentals')->where('id', $validated['rental_id'])->first();

        try {
            DB::transaction(function () use ($validated, $rental) {
                $ownerId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");

                DB::table('rental_crew_assignments')->insert([
                    'rental_id' => $validated['rental_id'],
                    'crew_user_id' => $validated['crew_user_id'],
                    'crew_role_title' => $validated['job_tier'],
                    'job_tier' => $validated['job_tier'],
                    'billing_type' => $validated['billing_type'],
                    'customer_fee_charged' => $validated['customer_fee_charged'],
                    'agreed_crew_honorarium' => $validated['agreed_crew_honorarium'],
                    'assignment_period' => DB::raw("tstzrange('{$rental->start_at}', '{$rental->due_at}', '[)')"),
                    'assignment_status' => 'assigned',
                    'confirmation_status' => 'pending',
                    'payout_status' => 'unpaid',
                    'assigned_by_owner_id' => $ownerId,
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                ->with('success', 'Kru freelance berhasil ditugaskan oleh Owner! Menunggu konfirmasi ketersediaan dari kru di Portal Crew.');
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            if ($sqlState === '23P01') {
                return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                    ->withErrors(['crew' => 'Penugasan ditolak: Kru yang dipilih sudah memiliki jadwal tugas lain yang berbenturan pada rentang waktu tersebut.']);
            }

            return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                ->withErrors(['crew' => 'Gagal menugaskan kru: '.$e->getMessage()]);
        } catch (\Throwable $e) {
            return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                ->withErrors(['crew' => 'Gagal menugaskan kru: '.$e->getMessage()]);
        }
    }

    public function updateCrewNegotiation(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak memperbarui kesepakatan honor kru.');
        }

        $validated = $request->validate([
            'job_tier' => 'required|in:Lead Gaffer,Grip Master,DOP Assistant,Operator,Camera Escort,Best Boy',
            'agreed_crew_honorarium' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($id, $validated) {
            $ownerId = Auth::id();
            DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");

            DB::table('rental_crew_assignments')
                ->where('id', $id)
                ->update([
                    'job_tier' => $validated['job_tier'],
                    'crew_role_title' => $validated['job_tier'],
                    'agreed_crew_honorarium' => $validated['agreed_crew_honorarium'],
                    'assigned_by_owner_id' => $ownerId,
                    'notes' => $validated['notes'],
                    'updated_at' => now(),
                ]);
        });

        return redirect()->route('owner.dashboard', ['tab' => 'crews'])
            ->with('success', 'Kesepakatan rate honorarium kru berhasil diperbarui oleh Owner!');
    }

    public function payoutCrew(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mencairkan honorarium kru.');
        }

        $method = $request->input('payment_method', 'transfer');

        try {
            DB::transaction(function () use ($id, $method) {
                $ownerId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");
                DB::statement('CALL sp_payout_crew_honorarium(?, ?, ?)', [
                    $id,
                    $ownerId,
                    $method,
                ]);
            });

            return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                ->with('success', 'Honorarium kru berhasil dicairkan oleh Owner dan otomatis tercatat di Buku Kas Pengeluaran!');
        } catch (\Throwable $e) {
            return redirect()->route('owner.dashboard', ['tab' => 'crews'])
                ->withErrors(['crew' => 'Gagal mencairkan honorarium: '.$e->getMessage()]);
        }
    }

    public function verifyBlacklist(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak memverifikasi usulan blacklist.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
        ]);

        try {
            DB::transaction(function () use ($id, $validated) {
                $ownerId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");
                DB::statement('CALL sp_verify_customer_blacklist(?, ?, ?)', [
                    $id,
                    $ownerId,
                    $validated['decision'],
                ]);
            });
        } catch (\Throwable $e) {
            return redirect()->route('owner.dashboard', ['tab' => 'blacklist'])
                ->withErrors(['blacklist' => $e->getMessage()]);
        }

        $label = $validated['decision'] === 'approved' ? 'DISETUJUI (Pelanggan resmi masuk Blacklist)' : 'DITOLAK';

        return redirect()->route('owner.dashboard', ['tab' => 'blacklist'])
            ->with('success', "Keputusan otorisasi blacklist #{$id} berhasil disimpan: {$label}.");
    }

    public function resolveBlacklist(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mencabut status blacklist pelanggan.');
        }

        try {
            $updated = DB::transaction(function () use ($id) {
                $ownerId = Auth::id();
                DB::statement("SET LOCAL app.current_user_id = '{$ownerId}'");

                return DB::table('customer_blacklists')
                    ->where('id', $id)
                    ->where('status', 'approved')
                    ->whereNull('resolved_at')
                    ->update([
                        'resolved_at' => now(),
                        'updated_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            return redirect()->route('owner.dashboard', ['tab' => 'blacklist'])
                ->withErrors(['blacklist' => 'Gagal mencabut blacklist: '.$e->getMessage()]);
        }

        if ($updated === 0) {
            return redirect()->route('owner.dashboard', ['tab' => 'blacklist'])
                ->withErrors(['blacklist' => "Data blacklist #{$id} tidak ditemukan atau sudah dicabut sebelumnya."]);
        }

        return redirect()->route('owner.dashboard', ['tab' => 'blacklist'])
            ->with('success', "Status blacklist #{$id} berhasil dicabut (Unblacklisted). Akun pelanggan otomatis dipulihkan oleh Trigger PostgreSQL.");
    }
}
