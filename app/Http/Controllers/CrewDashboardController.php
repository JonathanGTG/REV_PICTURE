<?php

namespace App\Http\Controllers;

use App\Models\ProductUnit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CrewDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['crew', 'admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak: Hanya Crew, Admin, atau Owner yang berhak mengakses halaman ini.');
        }

        // 1. Jadwal Penugasan Lapangan (Field Crew Assignment) dari SQL View v_crew_assignments_schedule
        $myAssignments = DB::table('v_crew_assignments_schedule')
            ->when($user->role === 'crew', fn ($q) => $q->where('crew_user_id', $user->id))
            ->orderByDesc('start_at')
            ->get();

        $allCrewSchedule = DB::table('v_crew_assignments_schedule')
            ->orderByDesc('start_at')
            ->limit(25)
            ->get();

        // 2. Jadwal Serah Terima Hari Ini dari v_daily_operational_schedule
        $dailyHandover = DB::table('v_daily_operational_schedule')
            ->orderBy('scheduled_time')
            ->get();

        return view('crew.dashboard', compact(
            'user',
            'myAssignments',
            'allCrewSchedule',
            'dailyHandover'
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

        try {
            DB::transaction(function () use ($assignmentId, $confirmationStatus, $assignmentStatus, $notes) {
                $actorId = (int) Auth::id();
                if ($actorId > 0) {
                    DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
                }

                DB::table('rental_crew_assignments')
                    ->where('id', $assignmentId)
                    ->update([
                        'confirmation_status' => $confirmationStatus,
                        'assignment_status' => $assignmentStatus,
                        'notes' => $notes,
                        'updated_at' => now(),
                    ]);
            });
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            if ($sqlState === '23P01') {
                return back()->withErrors([
                    'assignment' => 'Jadwal penugasan ini berbenturan dengan jadwal tugas aktif Anda yang lain.',
                ]);
            }

            throw $e;
        }

        $msg = $validated['action'] === 'accept'
            ? 'Terima kasih! Anda berhasil mengonfirmasi kesiapan bertugas untuk job ini.'
            : 'Anda telah menolak tawaran job ini. Owner akan menunjuk kru pengganti.';

        return back()->with('success', $msg);
    }

    public function updateUnitCondition(Request $request, int $unitId)
    {
        if (! in_array(Auth::user()?->role, ['crew', 'admin', 'owner'], true)) {
            abort(403, 'Akses Ditolak.');
        }

        $validated = $request->validate([
            'condition_status' => 'required|in:available,maintenance,damaged,retired',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($unitId, $validated) {
            $actorId = (int) Auth::id();
            if ($actorId > 0) {
                DB::statement("SET LOCAL app.current_user_id = '{$actorId}'");
            }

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
