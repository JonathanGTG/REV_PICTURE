<?php

namespace App\Http\Controllers;

use App\Models\ProductUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CrewDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Jadwal Penugasan Lapangan (Field Crew Assignment) dari SQL View v_crew_assignments_schedule
        $myAssignments = DB::table('v_crew_assignments_schedule')
            ->when($user->role === 'crew', fn ($q) => $q->where('crew_user_id', $user->id))
            ->orderByDesc('start_at')
            ->get();

        $allCrewSchedule = DB::table('v_crew_assignments_schedule')
            ->orderByDesc('start_at')
            ->limit(25)
            ->get();

        // 2. Jadwal Serah Terima & Pemeriksaan Alat Hari Ini (Store Crew QC) dari v_daily_operational_schedule
        $dailyHandover = DB::table('v_daily_operational_schedule')
            ->orderBy('scheduled_time')
            ->get();

        // 3. Daftar Unit Fisik & Status Kondisi Teknis (QC Gudang Alat)
        $units = DB::table('product_units as pu')
            ->join('products as p', 'p.id', '=', 'pu.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->select(
                'pu.id',
                'pu.unit_code',
                'pu.serial_number',
                'pu.condition_status',
                'pu.notes',
                'pu.updated_at',
                'p.name as product_name',
                'c.name as category_name'
            )
            ->orderByRaw("CASE WHEN pu.condition_status IN ('damaged', 'maintenance') THEN 0 ELSE 1 END")
            ->orderBy('pu.unit_code')
            ->get();

        // 4. Riwayat Audit Kondisi Unit dari inventory_logs
        $inventoryLogs = DB::table('inventory_logs as il')
            ->join('product_units as pu', 'pu.id', '=', 'il.product_unit_id')
            ->leftJoin('users as u', 'u.id', '=', 'il.actor_id')
            ->select('il.*', 'pu.unit_code', 'u.name as actor_name')
            ->orderByDesc('il.created_at')
            ->limit(25)
            ->get();

        return view('crew.dashboard', compact(
            'user',
            'myAssignments',
            'allCrewSchedule',
            'dailyHandover',
            'units',
            'inventoryLogs'
        ));
    }

    public function respondAssignment(Request $request, int $assignmentId)
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,decline',
            'reason' => 'nullable|string|max:255',
        ]);

        $assignment = DB::table('rental_crew_assignments')
            ->where('id', $assignmentId)
            ->where('crew_user_id', Auth::id())
            ->first();

        if (! $assignment) {
            return back()->with('error', 'Penugasan tidak ditemukan atau bukan milik Anda.');
        }

        $confirmationStatus = $validated['action'] === 'accept' ? 'accepted' : 'declined';
        $assignmentStatus = $validated['action'] === 'accept' ? 'assigned' : 'released';

        $notes = $assignment->notes;
        if (! empty($validated['reason'])) {
            $notes = ($notes ? $notes.' | ' : '').'Catatan Crew: '.$validated['reason'];
        }

        DB::table('rental_crew_assignments')
            ->where('id', $assignmentId)
            ->update([
                'confirmation_status' => $confirmationStatus,
                'assignment_status' => $assignmentStatus,
                'notes' => $notes,
                'updated_at' => now(),
            ]);

        $msg = $validated['action'] === 'accept'
            ? 'Terima kasih! Anda berhasil mengonfirmasi kesiapan bertugas untuk job ini.'
            : 'Anda telah menolak tawaran job ini. Owner akan menunjuk kru pengganti.';

        return back()->with('success', $msg);
    }

    public function updateUnitCondition(Request $request, int $unitId)
    {
        $validated = $request->validate([
            'condition_status' => 'required|in:available,maintenance,damaged,retired',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($unitId, $validated) {
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [(string) Auth::id()]);

            $unit = ProductUnit::findOrFail($unitId);
            $unit->update([
                'condition_status' => $validated['condition_status'],
                'notes' => $validated['notes'] ?? $unit->notes,
            ]);
        });

        return redirect()->route('crew.dashboard')
            ->with('success', 'Status kondisi fisik unit berhasil diperbarui dan tercatat otomatis oleh Trigger Audit!');
    }
}
