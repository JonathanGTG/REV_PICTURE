<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OwnerDashboardController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mengakses Executive Dashboard.');
        }

        // 1. Laporan Finansial Bulanan (Omset, Denda, Klaim, Biaya Operasional, Laba Bersih)
        $financialSummaries = DB::table('v_owner_financial_summary_monthly')
            ->orderByDesc('month_period')
            ->get();

        // 2. Peringkat Produk Terlaris & Kontribusi Omset
        $topProducts = DB::table('v_top_rented_products')
            ->orderByDesc('gross_rental_revenue')
            ->limit(10)
            ->get();

        // 3. Tingkat Utilisasi & Produktivitas Aset Unit Fisik
        $equipmentUtilization = DB::table('v_equipment_utilization_rate')
            ->orderByDesc('total_rented_times')
            ->limit(15)
            ->get();

        // 4. Rekapitulasi Klaim Kerusakan & Kompensasi Weekend
        $damageClaims = DB::table('v_damage_claims_recap')
            ->orderByDesc('incident_reported_at')
            ->get();

        // 5. Timeline Audit Log Aktivitas Database (Audit Trail Terpadu)
        $auditTrail = DB::table('v_audit_trail_timeline')
            ->orderByDesc('created_at')
            ->limit(35)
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
            ->orderBy('name')
            ->get();

        $rentalsNeedingCrew = DB::table('rentals as r')
            ->join('rental_orders as ro', 'ro.id', '=', 'r.rental_order_id')
            ->join('rental_items as ri', 'ri.rental_id', '=', 'r.id')
            ->join('products as p', 'p.id', '=', 'ri.product_id')
            ->leftJoin('customer_profiles as cp', 'cp.id', '=', 'ro.customer_profile_id')
            ->where(function ($q) {
                $q->where('p.requires_operator', true)
                    ->orWhere('p.required_crew_count', '>', 0);
            })
            ->whereIn('r.status', ['confirmed', 'active_rented', 'ready_for_pickup'])
            ->select(
                'r.id as rental_id',
                'r.sub_booking_code',
                'ro.order_code',
                'r.start_at',
                'r.due_at',
                'p.name as product_name',
                'p.required_crew_count',
                DB::raw('COALESCE(cp.full_name, ro.walkin_customer_name) as customer_name'),
                DB::raw('COALESCE(cp.phone_whatsapp, ro.walkin_customer_phone) as customer_phone'),
                DB::raw("(SELECT count(*) FROM rental_crew_assignments rca WHERE rca.rental_id = r.id AND rca.assignment_status IN ('assigned', 'on_duty')) as current_assigned_crew_count")
            )
            ->groupBy('r.id', 'r.sub_booking_code', 'ro.order_code', 'r.start_at', 'r.due_at', 'p.name', 'p.required_crew_count', 'cp.full_name', 'ro.walkin_customer_name', 'cp.phone_whatsapp', 'ro.walkin_customer_phone')
            ->get();

        // Metrik Ringkasan Eksekutif (KPIs)
        $kpi = [
            'total_units' => DB::table('product_units')->count(),
            'active_rentals_count' => DB::table('rentals')->whereIn('status', ['active_rented', 'partial_return'])->count(),
            'total_customers' => DB::table('customer_profiles')->count(),
            'blacklisted_count' => DB::table('customer_profiles')->where('is_blacklisted', true)->count(),
            'total_packages' => DB::table('products')->where('is_package', true)->count(),
            'total_crews' => $crewRoster->count(),
            'pending_payouts' => $crewAssignments->where('payout_status', 'ready_to_pay')->count(),
            'active_on_duty_crews' => $crewAssignments->where('assignment_status', 'on_duty')->count(),
        ];

        // 8. Portofolio Klien Institusi, Production House & Agensi (View v_corporate_client_portfolio)
        $corporatePortfolio = DB::table('v_corporate_client_portfolio')
            ->orderByDesc('total_business_volume')
            ->get();

        return view('owner.dashboard', compact(
            'financialSummaries',
            'topProducts',
            'equipmentUtilization',
            'damageClaims',
            'auditTrail',
            'customerReputations',
            'crewAssignments',
            'crewRoster',
            'rentalsNeedingCrew',
            'kpi',
            'corporatePortfolio'
        ));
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
            DB::table('rental_crew_assignments')->insert([
                'rental_id' => $validated['rental_id'],
                'crew_user_id' => $validated['crew_user_id'],
                'crew_role_title' => $validated['job_tier'],
                'job_tier' => $validated['job_tier'],
                'billing_type' => $validated['billing_type'],
                'customer_fee_charged' => $validated['customer_fee_charged'],
                'agreed_crew_honorarium' => $validated['agreed_crew_honorarium'],
                'assignment_period' => DB::raw("tstzrange('{$rental->start_at}', '{$rental->due_at}')"),
                'assignment_status' => 'assigned',
                'confirmation_status' => 'pending',
                'payout_status' => 'unpaid',
                'assigned_by_owner_id' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return back()->with('success', 'Kru freelance berhasil ditugaskan oleh Owner! Menunggu konfirmasi ketersediaan dari kru.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menugaskan kru: '.$e->getMessage());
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

        DB::table('rental_crew_assignments')
            ->where('id', $id)
            ->update([
                'job_tier' => $validated['job_tier'],
                'agreed_crew_honorarium' => $validated['agreed_crew_honorarium'],
                'notes' => $validated['notes'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Kesepakatan rate honorarium kru berhasil diperbarui oleh Owner!');
    }

    public function payoutCrew(Request $request, int $id)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Akses Ditolak: Hanya Owner yang berhak mencairkan honorarium kru.');
        }

        $method = $request->input('payment_method', 'transfer');

        try {
            DB::statement('CALL sp_payout_crew_honorarium(?, ?, ?)', [
                $id,
                Auth::id(),
                $method,
            ]);

            return back()->with('success', 'Honorarium kru berhasil dicairkan oleh Owner dan otomatis tercatat di Buku Kas Pengeluaran!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mencairkan honorarium: '.$e->getMessage());
        }
    }
}
