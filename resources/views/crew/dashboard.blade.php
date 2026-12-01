@extends('layouts.app')

@section('title', 'Portal Crew Freelance & Operator Lapangan — REVPICTURES')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
    <!-- Header Banner -->
    <div class="bg-revDark text-white rounded-2xl p-6 sm:p-8 border border-neutral-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30 text-[11px] font-extrabold uppercase tracking-wider">
                🎬 Role Ke-4: Mitra Kru Freelance On-Call &amp; Influencer
            </span>
            <h1 class="text-2xl sm:text-3xl font-black mt-2">Call Sheet &amp; Jadwal Tugas Kru</h1>
            <p class="text-xs sm:text-sm text-neutral-400 mt-1">
                Selamat datang, <strong class="text-white">{{ $user->name }}</strong>. Anda berstatus mitra on-call tidak terikat. Pantau jadwal panggilan tugas, konfirmasi kesiapan job, dan status honorarium langsung dari Owner.
            </p>
        </div>
        <div class="flex gap-3 text-xs">
            <div class="px-4 py-3 rounded-xl bg-neutral-900 border border-neutral-800 text-center">
                <span class="text-neutral-400 block text-[10px] uppercase font-bold">Panggilan Tugas</span>
                <span class="text-xl font-black text-amber-400">{{ $myAssignments->count() }}</span>
            </div>
            <div class="px-4 py-3 rounded-xl bg-neutral-900 border border-neutral-800 text-center">
                <span class="text-neutral-400 block text-[10px] uppercase font-bold">Siap Bertugas</span>
                <span class="text-xl font-black text-emerald-400">{{ $myAssignments->where('confirmation_status', 'accepted')->count() }}</span>
            </div>
            <div class="px-4 py-3 rounded-xl bg-neutral-900 border border-neutral-800 text-center">
                <span class="text-neutral-400 block text-[10px] uppercase font-bold">Honor Lunas</span>
                <span class="text-xl font-black text-sky-400">{{ $myAssignments->where('payout_status', 'paid')->count() }}</span>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Section 1: Call Sheet Tugas Saya (Konfirmasi Hadir / Tolak Job) -->
    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">1. Panggilan Tugas &amp; Call Sheet Saya (Otoritas Penugasan Owner)</h2>
                <p class="text-xs text-slate-500">Kru dipanggil saat ada orderan paket atau permintaan custom. Silakan konfirmasi kesiapan Anda sebelum jadwal tugas dimulai.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 font-bold text-xs border border-amber-200">
                Total Panggilan: {{ $myAssignments->count() }}
            </span>
        </div>

        @if($myAssignments->isEmpty())
            <div class="p-12 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                <span class="text-3xl block mb-2">🏖️</span>
                <p class="font-bold text-slate-700">Belum ada panggilan tugas untuk Anda saat ini.</p>
                <p class="text-[11px] text-slate-500 mt-0.5">Owner akan menghubungi Anda ketika ada pesanan paket yang membutuhkan keahlian Anda.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($myAssignments as $asg)
                    <div class="p-5 rounded-xl border {{ $asg->confirmation_status === 'accepted' ? 'border-emerald-200 bg-emerald-50/20' : ($asg->confirmation_status === 'declined' ? 'border-slate-200 bg-slate-50/50 opacity-60' : 'border-amber-200 bg-amber-50/30') }} flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-black font-mono text-sm text-slate-900">{{ $asg->sub_booking_code }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800 text-white">
                                    {{ $asg->job_tier ?? 'Operator' }}
                                </span>
                                @if(($asg->billing_type ?? 'bundled_in_package') === 'bundled_in_package')
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                        All-In Paket Katalog
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">
                                        Custom Order
                                    </span>
                                @endif
                                <span class="text-[10px] font-bold text-slate-500">Order: {{ $asg->order_code }}</span>
                            </div>

                            <p class="text-xs font-bold text-slate-800">
                                Paket / Unit Dikawal: <span class="text-slate-600 font-medium">{{ $asg->assigned_products_summary }}</span>
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 text-[11px] text-slate-600 pt-1">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Jadwal Syuting / Panggilan</span>
                                    <span class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($asg->start_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
                                    <span class="text-slate-500"> s/d {{ \Carbon\Carbon::parse($asg->due_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Penyewa / Kontak Lapangan</span>
                                    <span class="font-bold text-slate-800">{{ $asg->customer_name }}</span>
                                    <span class="text-slate-500 block font-mono">{{ $asg->customer_phone }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-slate-400">Honorarium Kesepakatan</span>
                                    <span class="font-extrabold text-sm text-slate-900">
                                        Rp {{ number_format($asg->agreed_crew_honorarium ?? $asg->total_fee_charged, 0, ',', '.') }}
                                    </span>
                                    <span class="block text-[10px] {{ ($asg->payout_status ?? 'unpaid') === 'paid' ? 'text-emerald-600 font-bold' : 'text-amber-600 font-semibold' }}">
                                        Status: {{ ($asg->payout_status ?? 'unpaid') === 'paid' ? '✓ Sudah Ditransfer' : '⏳ Menunggu Pencairan' }}
                                    </span>
                                </div>
                            </div>

                            @if($asg->notes)
                                <p class="text-[11px] text-slate-500 bg-white/80 p-2 rounded border border-slate-100">
                                    <strong>Catatan Tugas:</strong> {{ $asg->notes }}
                                </p>
                            @endif
                        </div>

                        <!-- Action Button Respon Kesiapan -->
                        <div class="flex flex-col sm:flex-row items-center gap-2 border-t lg:border-t-0 pt-3 lg:pt-0">
                            @if(($asg->confirmation_status ?? 'pending') === 'pending')
                                <form action="{{ route('crew.assignments.respond', $asg->assignment_id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                                        <span>✅</span> Siap Bertugas
                                    </button>
                                </form>
                                <form action="{{ route('crew.assignments.respond', $asg->assignment_id) }}" method="POST" onsubmit="return confirm('Tolak tawaran job ini? Owner akan menugaskan kru lain.');">
                                    @csrf
                                    <input type="hidden" name="action" value="decline">
                                    <button type="submit" class="w-full sm:w-auto px-3 py-2 rounded-xl bg-slate-200 hover:bg-red-100 hover:text-red-700 text-slate-700 font-semibold text-xs transition">
                                        Tolak Job
                                    </button>
                                </form>
                            @elseif($asg->confirmation_status === 'accepted')
                                <div class="px-4 py-2 rounded-xl bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    Telah Dikonfirmasi Siap
                                </div>
                            @else
                                <div class="px-4 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold">
                                    Tawaran Ditolak
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Section 2: Jadwal Operasional Keseluruhan Toko -->
    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">2. Jadwal Panggilan Kru Lapangan (Keseluruhan Roster)</h2>
                <p class="text-xs text-slate-500">Dilindungi PostgreSQL GiST Constraint <code>no_overlapping_crew_assignments</code> agar tidak bentrok.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 uppercase text-[10px]">
                        <th class="py-2.5 px-3 font-extrabold">Kode Sub-Rental</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Kru &amp; Peran</th>
                        <th class="py-2.5 px-3 font-extrabold">Pelanggan</th>
                        <th class="py-2.5 px-3 font-extrabold">Jadwal Tugas</th>
                        <th class="py-2.5 px-3 font-extrabold">Tingkatan (Tier)</th>
                        <th class="py-2.5 px-3 font-extrabold">Status Tugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($allCrewSchedule as $asg)
                        <tr class="hover:bg-slate-50/80 {{ $asg->crew_user_id === $user->id ? 'bg-amber-50/30 font-semibold' : '' }}">
                            <td class="py-2.5 px-3 font-mono text-slate-900">{{ $asg->sub_booking_code }}</td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $asg->crew_name }}</td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $asg->customer_name }}</td>
                            <td class="py-2.5 px-3 whitespace-nowrap text-slate-600">
                                {{ \Carbon\Carbon::parse($asg->start_at)->timezone('Asia/Jakarta')->format('d M H:i') }} - {{ \Carbon\Carbon::parse($asg->due_at)->timezone('Asia/Jakarta')->format('d M H:i') }}
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                    {{ $asg->job_tier ?? 'Operator' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase
                                    {{ $asg->assignment_status === 'on_duty' ? 'bg-emerald-100 text-emerald-800' : ($asg->assignment_status === 'assigned' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $asg->assignment_status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 3: Manajemen Kondisi Fisik Unit (QC Gudang & Trigger trg_log_unit_inventory) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900">3. Pemeriksaan Kondisi Fisik Unit (QC Lapangan)</h2>
                <p class="text-xs text-slate-500">Memicu Trigger PostgreSQL <code>trg_log_unit_inventory</code> &amp; <code>trg_audit_unit_condition</code>.</p>
            </div>
            <div class="overflow-y-auto max-h-[360px]">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-600">
                        <tr>
                            <th class="py-2.5 px-3">Kode Unit</th>
                            <th class="py-2.5 px-3">Nama Alat</th>
                            <th class="py-2.5 px-3">Kondisi</th>
                            <th class="py-2.5 px-3">Update QC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($units as $u)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $u->unit_code }}</td>
                                <td class="py-2 px-3 font-medium text-slate-800">{{ $u->product_name }}</td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] uppercase
                                        {{ $u->condition_status === 'available' ? 'bg-emerald-100 text-emerald-800' : ($u->condition_status === 'maintenance' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $u->condition_status }}
                                    </span>
                                </td>
                                <td class="py-2 px-3">
                                    <form action="{{ route('crew.units.update', $u->id) }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        <select name="condition_status" class="p-1 rounded border border-slate-200 text-[10px] font-semibold">
                                            <option value="available" {{ $u->condition_status === 'available' ? 'selected' : '' }}>Available</option>
                                            <option value="maintenance" {{ $u->condition_status === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                                            <option value="damaged" {{ $u->condition_status === 'damaged' ? 'selected' : '' }}>Damaged</option>
                                        </select>
                                        <button type="submit" class="px-2 py-1 rounded bg-slate-900 hover:bg-revRed text-white font-bold text-[10px] transition">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 4: Log Audit Fisik Unit -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900">4. Log Audit Fisik Unit (<code>inventory_logs</code>)</h2>
                <p class="text-xs text-slate-500">Rekam jejak otomatis oleh trigger audit.</p>
            </div>
            <div class="space-y-2 overflow-y-auto max-h-[360px] pr-1">
                @foreach($inventoryLogs as $log)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-slate-900">{{ $log->unit_code }}</span>
                            <span class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-600">{{ $log->action_note }}</p>
                        <div class="text-[10px] text-slate-400 flex items-center justify-between">
                            <span>{{ $log->old_status ?? 'BARU' }} &rarr; {{ $log->new_status }}</span>
                            <span>Oleh: {{ $log->actor_name ?? 'Trigger' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
