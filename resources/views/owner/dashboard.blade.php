@extends('layouts.app')

@section('title', 'Owner Panel — Dashboard Keuangan & Eksekutif — REVPICTURES')

@section('content')
@php
    $pendingBlCount = $blacklistProposals->where('status', 'pending_owner_approval')->count();
    $approvedBlCount = $blacklistProposals->filter(fn ($bl) => $bl->status === 'approved' && empty($bl->resolved_at))->count();
    $rejectedBlCount = $blacklistProposals->where('status', 'rejected')->count();

    $totalGrossIncome = (float) $financialSummaries->sum('total_gross_income');
    $totalExpenseAll = (float) $financialSummaries->sum('total_operating_expense');
    $totalNetProfit = (float) $financialSummaries->sum('net_profit');
    $totalRentalRev = (float) $financialSummaries->sum('rental_revenue');
    $totalLateRev = (float) $financialSummaries->sum('late_fee_revenue');
    $totalClaimRev = (float) $financialSummaries->sum('claim_revenue');

    $expenseCatLabels = [
        'utilities_rent' => 'Sewa Ruko, Listrik & Utilitas',
        'staff_salary' => 'Gaji Staf Toko',
        'equipment_maintenance' => 'Servis & Perawatan Alat',
        'asset_purchase' => 'Pembelian Aset Baru',
        'crew_honorarium' => 'Honorarium Kru Freelance',
        'cancellation_refund' => 'Refund Pembatalan Pesanan',
        'incident_refund' => 'Refund Insiden Internal',
        'operational_misc' => 'Operasional Lainnya',
    ];

    $ownerBlReasons = [
        'non_technical_late' => 'Terlambat / Tidak Dapat Dihubungi',
        'technical_return' => 'Kerusakan Alat / Klaim Belum Lunas',
        'uncooperative_dispute' => 'Sengketa / Tidak Kooperatif',
        'general_attitude' => 'Pelanggaran Etika',
        'external_vendor' => 'Blacklist Vendor Eksternal',
    ];
@endphp

<div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 w-full flex flex-col md:flex-row gap-6 lg:gap-8 items-start">
    <!-- Left Sidebar -->
    <aside class="w-full md:w-56 lg:w-60 shrink-0 sticky top-20 space-y-6">
        <div>
            <p class="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-2.5 px-2">PENGAWASAN BISNIS</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchOwnerTab('finance')" id="owner-nav-btn-finance" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition text-left cursor-pointer bg-red-50 text-revRed">
                    <span>Keuangan</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('expenses')" id="owner-nav-btn-expenses" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Pengeluaran kas</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('blacklist')" id="owner-nav-btn-blacklist" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Blacklist pelanggan</span>
                        @if($pendingBlCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full bg-rose-100 text-revRed text-[10px] font-bold">{{ $pendingBlCount }}</span>
                        @endif
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('corporate')" id="owner-nav-btn-corporate" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Klien B2B &amp; PH</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">{{ count($corporatePortfolio) }}</span>
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('crews')" id="owner-nav-btn-crews" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Penugasan &amp; Honor Kru</span>
                        @if($kpi['pending_payouts'] > 0)
                            <span class="px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">{{ $kpi['pending_payouts'] }}</span>
                        @endif
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('utilization')" id="owner-nav-btn-utilization" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Utilisasi aset</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('audit')" id="owner-nav-btn-audit" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Audit aktivitas</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div>
            <p class="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-2.5 px-2">LAPORAN LAINNYA</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchOwnerTab('topproducts')" id="owner-nav-btn-topproducts" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Produk Terlaris &amp; Omset</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('claims')" id="owner-nav-btn-claims" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Klaim Kerusakan ({{ count($damageClaims) }})</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div class="p-4 rounded-2xl bg-neutral-100 border border-neutral-200 text-xs">
            <p class="font-bold text-neutral-900">Otoritas Penuh Owner</p>
            <p class="text-neutral-500 text-[11px] mt-1 leading-relaxed">Penugasan kru, pengaturan honor, pencairan kas, dan persetujuan blacklist dijaga langsung oleh Trigger PostgreSQL.</p>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 w-full">

        <!-- ========================================== -->
        <!-- 1. KEUANGAN & ARUS KAS (LIVE POSTGRESQL)   -->
        <!-- ========================================== -->
        <section id="owner-tab-finance" class="owner-tab-pane space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Ringkasan Keuangan &amp; Arus Kas</h1>
                </div>
                <button type="button" onclick="switchOwnerTab('expenses')" class="px-4 py-2 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold transition cursor-pointer whitespace-nowrap shrink-0 self-start sm:self-auto">
                    + Catat Pengeluaran Kas
                </button>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Kas Masuk (Gross)</p>
                    <p class="text-2xl font-black text-emerald-700 font-heading mt-1">Rp {{ number_format($totalGrossIncome, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Sewa: Rp {{ number_format($totalRentalRev, 0, ',', '.') }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Kas Keluar</p>
                    <p class="text-2xl font-black text-revRed font-heading mt-1">Rp {{ number_format($totalExpenseAll, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Operasional, honor kru &amp; refund</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Laba / Arus Kas Bersih</p>
                    <p class="text-2xl font-black {{ $totalNetProfit >= 0 ? 'text-neutral-900' : 'text-revRed' }} font-heading mt-1">Rp {{ number_format($totalNetProfit, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Masuk dikurangi keluar</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Denda &amp; Klaim Masuk</p>
                    <p class="text-2xl font-black text-amber-700 font-heading mt-1">Rp {{ number_format($totalLateRev + $totalClaimRev, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Denda: Rp {{ number_format($totalLateRev, 0, ',', '.') }} &bull; Klaim: Rp {{ number_format($totalClaimRev, 0, ',', '.') }}</p>
                </div>
            </div>

            <!-- Tabel Arus Kas Bulanan -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 border-b border-neutral-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Rekapitulasi Keuangan per Bulan</h2>
                    <span class="text-[11px] font-mono text-neutral-400">v_owner_financial_summary_monthly</span>
                </div>
                @if($financialSummaries->isEmpty())
                    <div class="py-10 text-center text-xs text-neutral-400">Belum ada transaksi keuangan tercatat.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4">Periode</th>
                                    <th class="py-3 px-4 text-right">Omset Sewa</th>
                                    <th class="py-3 px-4 text-right">Denda Terlambat</th>
                                    <th class="py-3 px-4 text-right">Klaim Rusak</th>
                                    <th class="py-3 px-4 text-right">Total Masuk</th>
                                    <th class="py-3 px-4 text-right">Total Keluar</th>
                                    <th class="py-3 px-4 text-right">Laba Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($financialSummaries as $fs)
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-neutral-900">{{ $fs->month_period }}</td>
                                        <td class="py-3 px-4 text-right font-semibold text-neutral-800">Rp {{ number_format($fs->rental_revenue, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right text-neutral-600">Rp {{ number_format($fs->late_fee_revenue, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right text-neutral-600">Rp {{ number_format($fs->claim_revenue, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right font-bold text-emerald-700">Rp {{ number_format($fs->total_gross_income, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right font-bold text-revRed">Rp {{ number_format($fs->total_operating_expense, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right font-black text-neutral-900">Rp {{ number_format($fs->net_profit, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Bottom 2 Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-sm font-extrabold text-neutral-900 font-heading">Komposisi Kas Keluar</h3>
                    @if($expenseBreakdown->isEmpty())
                        <p class="text-xs text-neutral-400 py-4">Belum ada pengeluaran kas yang tercatat.</p>
                    @else
                        <div class="space-y-2.5 text-xs">
                            @foreach($expenseBreakdown as $eb)
                                <div class="flex items-center justify-between py-1.5 border-b border-neutral-100 last:border-b-0">
                                    <span class="text-neutral-700">{{ $expenseCatLabels[$eb->category] ?? $eb->category }} <span class="text-neutral-400">({{ $eb->tx_count }}x)</span></span>
                                    <span class="font-bold text-revRed">Rp {{ number_format($eb->total_amount, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4 flex flex-col justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-neutral-900 font-heading mb-3">Butuh Keputusan Owner</h3>
                        <div class="space-y-3 text-xs">
                            <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-200 flex items-center justify-between">
                                <div>
                                    <p class="font-extrabold {{ $pendingBlCount > 0 ? 'text-revRed' : 'text-neutral-700' }}">{{ $pendingBlCount }} pengajuan blacklist menunggu</p>
                                    <p class="text-neutral-500 text-[11px]">Tinjau kronologi dari Admin sebelum menyetujui.</p>
                                </div>
                                <button type="button" onclick="switchOwnerTab('blacklist')" class="px-3.5 py-1.5 rounded-full border border-neutral-300 text-neutral-800 text-[11px] font-bold hover:bg-white cursor-pointer">Tinjau</button>
                            </div>
                            <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-200 flex items-center justify-between">
                                <div>
                                    <p class="font-extrabold {{ $kpi['pending_payouts'] > 0 ? 'text-revRed' : 'text-neutral-700' }}">{{ $kpi['pending_payouts'] }} honor kru belum dicairkan (Rp {{ number_format($kpi['pending_payout_amount'], 0, ',', '.') }})</p>
                                    <p class="text-neutral-500 text-[11px]">Atur kesepakatan rate atau cairkan honor kru.</p>
                                </div>
                                <button type="button" onclick="switchOwnerTab('crews')" class="px-3.5 py-1.5 rounded-full bg-revRed text-white text-[11px] font-bold hover:bg-revRedHover cursor-pointer">Kelola Kru</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 2. PENGELUARAN KAS TOKO (LIVE FORM + DB)   -->
        <!-- ========================================== -->
        <section id="owner-tab-expenses" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pengeluaran Kas Toko</h1>
            </div>

            <form action="{{ route('owner.expenses.store') }}" method="POST" class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Catat Pengeluaran Baru (Khusus Owner)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Akun Owner Terverifikasi</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Tanggal Pengeluaran *</label>
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs font-semibold text-neutral-900">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Kategori Pengeluaran *</label>
                        <select name="category" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                            <option value="utilities_rent">Sewa Ruko, Listrik &amp; Utilitas</option>
                            <option value="staff_salary">Gaji Staf Toko</option>
                            <option value="equipment_maintenance">Servis &amp; Perawatan Alat</option>
                            <option value="asset_purchase">Pembelian Aset Baru</option>
                            <option value="operational_misc">Operasional Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Nominal (Rp) *</label>
                        <input type="number" name="amount" min="1000" step="5000" required placeholder="Contoh: 750000" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs font-black text-revRed">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Sumber Dana *</label>
                        <select name="funding_source" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                            <option value="Bank BCA Toko">Bank BCA Toko</option>
                            <option value="Kas Tunai Toko">Kas Tunai Toko</option>
                            <option value="Bank Mandiri Toko">Bank Mandiri Toko</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Penerima / Vendor (Opsional)</label>
                        <input type="text" name="recipient" placeholder="Contoh: PLN / Service Center Sony Medan" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Keterangan Pengeluaran *</label>
                    <input type="text" name="description" required minlength="5" placeholder="Contoh: Pembayaran listrik studio & cleaning sensor Sony FX6..." class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                </div>

                <div class="flex justify-end pt-2 border-t border-neutral-100">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Simpan Pengeluaran ke Buku Kas
                    </button>
                </div>
            </form>

            <!-- Tabel Pengeluaran Terbaru (LIVE DB) -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Riwayat Pengeluaran Kas Toko</h2>
                    <span class="text-xs text-neutral-400">{{ count($recentExpenses) }} transaksi terakhir</span>
                </div>
                @if($recentExpenses->isEmpty())
                    <div class="py-10 text-center text-xs text-neutral-400">Belum ada catatan pengeluaran kas di database.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Kategori</th>
                                    <th class="py-3 px-4">Keterangan</th>
                                    <th class="py-3 px-4">Dicatat Oleh</th>
                                    <th class="py-3 px-4 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($recentExpenses as $exp)
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="py-3 px-4 font-mono text-neutral-600 whitespace-nowrap">{{ \Carbon\Carbon::parse($exp->transaction_date)->format('d M Y, H:i') }}</td>
                                        <td class="py-3 px-4 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 text-[10px] font-bold">{{ $expenseCatLabels[$exp->category] ?? $exp->category }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-neutral-800">{{ $exp->description }}</td>
                                        <td class="py-3 px-4 text-neutral-500 whitespace-nowrap">{{ $exp->recorder_name ?? 'Owner' }}</td>
                                        <td class="py-3 px-4 text-right font-black text-revRed whitespace-nowrap">- Rp {{ number_format($exp->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 3. BLACKLIST PELANGGAN (TERHUBUNG SP DB)   -->
        <!-- ========================================== -->
        <section id="owner-tab-blacklist" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Otorisasi Blacklist Pelanggan</h1>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Menunggu keputusan</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">{{ $pendingBlCount }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Menunggu otorisasi Owner</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Approved (Aktif Blacklist)</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $approvedBlCount }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Sanksi telah disetujui Owner</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Rejected (Ditolak)</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $rejectedBlCount }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pengajuan ditolak Owner</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Daftar Usulan Sanksi Blacklist</h2>
                    <span class="text-xs text-neutral-400">Total {{ count($blacklistProposals) }} usulan tercatat</span>
                </div>

                @if($blacklistProposals->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">Belum ada usulan blacklist dari Admin.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4 font-mono">ID</th>
                                    <th class="py-3 px-4">Pelanggan &amp; Identitas</th>
                                    <th class="py-3 px-4">Alasan &amp; Kronologi</th>
                                    <th class="py-3 px-4">Pengaju</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                    <th class="py-3 px-4 text-center">Keputusan Owner</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($blacklistProposals as $bl)
                                    <tr class="{{ $bl->status === 'pending_owner_approval' ? 'bg-amber-50/30' : '' }} hover:bg-neutral-50/70 transition align-top">
                                        <td class="py-3.5 px-4 font-mono font-bold text-neutral-700 whitespace-nowrap">#BL-{{ str_pad((string) $bl->id, 4, '0', STR_PAD_LEFT) }}</td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-neutral-900">{{ $bl->customer_name ?? 'Pelanggan Non-Terdaftar' }}</div>
                                            <div class="text-[11px] font-mono text-neutral-500">NIK: {{ $bl->identifier_nik ?? '-' }}</div>
                                            <div class="text-[11px] font-mono text-neutral-500">WA: {{ $bl->identifier_phone ?? '-' }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-md">
                                            <span class="inline-block px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 text-[10px] font-bold mb-1">
                                                {{ $ownerBlReasons[$bl->reason_category] ?? $bl->reason_category }}
                                            </span>
                                            <p class="text-neutral-600 leading-relaxed">{{ $bl->description }}</p>
                                            <p class="text-[10px] text-neutral-400 mt-1">Diajukan: {{ \Carbon\Carbon::parse($bl->created_at)->format('d M Y, H:i') }} WIB</p>
                                        </td>
                                        <td class="py-3.5 px-4 text-neutral-700 font-semibold whitespace-nowrap">{{ $bl->proposer_name ?? '-' }}</td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if($bl->status === 'approved' && !empty($bl->resolved_at))
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">Dicabut (Aktif Kembali)</span>
                                            @elseif($bl->status === 'approved')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-revRed">Approved (Blacklist)</span>
                                            @elseif($bl->status === 'rejected')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-neutral-100 text-neutral-600">Rejected</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">Pending</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if($bl->status === 'pending_owner_approval')
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <form action="{{ route('owner.blacklist.verify', $bl->id) }}" method="POST" onsubmit="return confirm('Setujui blacklist untuk pelanggan ini? Akun akan otomatis diblokir dari pemesanan baru.');">
                                                        @csrf
                                                        <input type="hidden" name="decision" value="approved">
                                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-revRed hover:bg-revRedHover text-white text-[11px] font-bold transition cursor-pointer">&check; Setujui</button>
                                                    </form>
                                                    <form action="{{ route('owner.blacklist.verify', $bl->id) }}" method="POST" onsubmit="return confirm('Tolak usulan blacklist ini?');">
                                                        @csrf
                                                        <input type="hidden" name="decision" value="rejected">
                                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-[11px] font-bold transition cursor-pointer">&times; Tolak</button>
                                                    </form>
                                                </div>
                                            @elseif($bl->status === 'approved' && empty($bl->resolved_at))
                                                <div class="flex flex-col items-center gap-1.5">
                                                    <span class="text-[10px] text-neutral-400">Disetujui {{ $bl->approver_name ?? 'Owner' }}</span>
                                                    <form action="{{ route('owner.blacklist.resolve', $bl->id) }}" method="POST" onsubmit="return confirm('Cabut sanksi blacklist untuk pelanggan ini? Akun akan dipulihkan dan dapat melakukan pemesanan kembali.');">
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer">Cabut Blacklist</button>
                                                    </form>
                                                </div>
                                            @elseif($bl->status === 'approved' && !empty($bl->resolved_at))
                                                <div class="text-[11px] text-emerald-700 font-semibold">Dicabut</div>
                                                <div class="text-[10px] text-neutral-400">{{ \Carbon\Carbon::parse($bl->resolved_at)->format('d M Y, H:i') }} WIB</div>
                                            @else
                                                <span class="text-[11px] text-neutral-500">Oleh {{ $bl->approver_name ?? 'Owner' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 4. PORTOFOLIO KLIEN B2B & PH (LIVE VIEW)   -->
        <!-- ========================================== -->
        <section id="owner-tab-corporate" class="owner-tab-pane space-y-6 hidden">
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-neutral-100 gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-neutral-900 flex items-center gap-2">
                            <span>Portofolio Klien Rekanan B2B &amp; Production House</span>
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Monitoring volume transaksi dan status legalitas PO klien institusi / PH.</p>
                    </div>
                </div>

                @if($corporatePortfolio->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">Belum ada profil klien kategori Production House / Corporate yang terdaftar.</div>
                @else
                    <div class="overflow-x-auto mt-4">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">Instansi / PH</th>
                                    <th class="py-3 px-3">Kategori</th>
                                    <th class="py-3 px-3">PIC &amp; Kontak</th>
                                    <th class="py-3 px-3">No. PO Standar</th>
                                    <th class="py-3 px-3 text-center">Status Legalitas</th>
                                    <th class="py-3 px-3 text-center">Total Order</th>
                                    <th class="py-3 px-3 text-right">Volume Bisnis</th>
                                    <th class="py-3 px-3 text-right">Piutang Berjalan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($corporatePortfolio as $corp)
                                    <tr class="hover:bg-neutral-50/80 transition">
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-neutral-900 text-sm">{{ $corp->company_name ?? 'Tanpa Nama PT' }}</div>
                                            <div class="text-[10px] text-neutral-500 font-mono">NPWP: {{ $corp->company_npwp ?? '-' }}</div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $corp->customer_type === 'production_house' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                                {{ $corp->customer_type === 'production_house' ? 'Production House' : 'Corporate / Agensi' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-neutral-900">{{ $corp->pic_name }}</div>
                                            <div class="text-[11px] text-neutral-500">{{ $corp->pic_position ?? 'PIC' }} &bull; {{ $corp->phone_whatsapp }}</div>
                                        </td>
                                        <td class="py-3 px-3 font-mono text-neutral-600">{{ $corp->corporate_po_number ?? '-' }}</td>
                                        <td class="py-3 px-3 text-center">
                                            @if($corp->is_corporate_verified)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">&check; Terverifikasi</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Menunggu Review</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-center font-bold text-neutral-900">{{ $corp->total_orders }}x</td>
                                        <td class="py-3 px-3 text-right font-black text-emerald-700">Rp {{ number_format($corp->total_business_volume, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-right font-black {{ $corp->outstanding_balance > 0 ? 'text-amber-700' : 'text-neutral-400' }}">Rp {{ number_format($corp->outstanding_balance, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 5. PENUGASAN, ATUR HONOR & PENCAIRAN KRU   -->
        <!-- ========================================== -->
        <section id="owner-tab-crews" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Penugasan &amp; Pencairan Honor Kru</h1>
            </div>

            <!-- 3 Live Stat Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Honor Belum Dicairkan</p>
                    <p class="text-2xl font-black text-revRed font-heading mt-1">Rp {{ number_format($kpi['pending_payout_amount'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">{{ $kpi['pending_payouts'] }} penugasan menunggu pencairan</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Honor Sudah Dicairkan</p>
                    <p class="text-2xl font-black text-emerald-700 font-heading mt-1">Rp {{ number_format($kpi['paid_payout_amount'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Otomatis tercatat di buku kas pengeluaran</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Kru Aktif &amp; Penugasan</p>
                    <p class="text-2xl font-black text-neutral-900 font-heading mt-1">{{ $kpi['total_crews'] }} Kru &bull; {{ count($crewAssignments) }} Job</p>
                    <p class="text-[11px] text-neutral-400 mt-1">{{ $kpi['active_on_duty_crews'] }} sedang terjadwal / bertugas</p>
                </div>
            </div>

            <!-- Manajemen Akun Kru: Tambah Kru Baru + Daftar Kru Terdaftar -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Form Tambah Kru Baru (5 cols) -->
                <form action="{{ route('owner.crews.store') }}" method="POST" class="lg:col-span-5 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3.5">
                    @csrf
                    <div class="pb-2.5 border-b border-neutral-100">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">+ Tambah Akun Kru Baru</h2>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Kru baru langsung bisa login ke Portal Crew &amp; dipilih untuk penugasan.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Nama Lengkap Kru *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Hendra Wijaya" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>
                    <div>
                        <label for="specialty" class="block text-xs font-semibold text-neutral-700 mb-1">Spesialisasi / Divisi *</label>
                        <select id="specialty" name="specialty" required class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-900">
                            <option value="" disabled @selected(! in_array(old('specialty'), $crewSpecialties, true))>Pilih spesialisasi / divisi</option>
                            @foreach($crewSpecialties as $crewSpecialty)
                                <option value="{{ $crewSpecialty }}" @selected(old('specialty') === $crewSpecialty)>{{ $crewSpecialty }}</option>
                            @endforeach
                        </select>
                        @error('specialty')
                            <p class="mt-1 text-xs text-revRed" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Email Login *</label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="kru5@revpicture.com" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">No. HP / WA *</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0813..." class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 font-mono text-xs text-neutral-900">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Kata Sandi Awal *</label>
                        <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>
                    <div class="pt-1">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-neutral-900 hover:bg-revRed text-white text-xs font-bold transition cursor-pointer">
                            Simpan Akun Kru Baru
                        </button>
                    </div>
                </form>

                <!-- Daftar Kru Terdaftar (7 cols) -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                    <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Daftar Kru Terdaftar ({{ count($allCrews) }} Orang)</h2>
                        <span class="text-[11px] text-neutral-400">Aktif: {{ $allCrews->where('is_active', true)->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-2.5 px-4">Nama Kru</th>
                                    <th class="py-2.5 px-4">Email &amp; WA</th>
                                    <th class="py-2.5 px-4 text-center">Status</th>
                                    <th class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($allCrews as $c)
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="py-3 px-4 font-bold text-neutral-900">{{ $c->name }}</td>
                                        <td class="py-3 px-4">
                                            <div class="font-mono text-[11px] text-neutral-700">{{ $c->email }}</div>
                                            <div class="font-mono text-[10px] text-neutral-400">{{ $c->phone }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($c->is_active)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Aktif</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-neutral-200 text-neutral-600 text-[10px] font-bold">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <form action="{{ route('owner.crews.toggle', $c->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border border-neutral-300 hover:bg-neutral-100 text-[11px] font-semibold text-neutral-700 cursor-pointer">
                                                    {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Form Penugasan Kru Baru oleh Owner -->
            <form action="{{ route('owner.crews.assign') }}" method="POST" class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">+ Tugaskan Kru &amp; Tetapkan Honorarium</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Anti-Bentrok Jadwal GiST</span>
                </div>

                @if($rentalsNeedingCrew->isEmpty())
                    <p class="text-xs text-neutral-500">Saat ini tidak ada pesanan berstatus <em>confirmed / active_rented</em> yang perlu ditugaskan kru.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Pilih Pesanan / Sub-Rental *</label>
                            <select name="rental_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                @foreach($rentalsNeedingCrew as $rn)
                                    <option value="{{ $rn->rental_id }}">
                                        {{ $rn->sub_booking_code }} &bull; {{ $rn->customer_name }} &bull; {{ \Illuminate\Support\Str::limit($rn->product_name, 40) }} ({{ \Carbon\Carbon::parse($rn->start_at)->format('d M H:i') }})
                                        {{ $rn->required_crew_count > 0 ? ' [WAJIB KRU: ' . $rn->current_assigned_crew_count . '/' . $rn->required_crew_count . ']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Pilih Kru Freelance *</label>
                            <select name="crew_user_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                @foreach($crewRoster as $cr)
                                    <option value="{{ $cr->id }}">{{ $cr->name }} ({{ $cr->phone ?? $cr->email }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Peran / Job Tier *</label>
                            <select name="job_tier" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                <option value="Operator">Operator</option>
                                <option value="Camera Escort">Camera Escort</option>
                                <option value="Lead Gaffer">Lead Gaffer</option>
                                <option value="Grip Master">Grip Master</option>
                                <option value="DOP Assistant">DOP Assistant</option>
                                <option value="Best Boy">Best Boy</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Skema Tagihan *</label>
                            <select name="billing_type" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                <option value="bundled_in_package">Termasuk Paket Alat</option>
                                <option value="custom_negotiated">Negosiasi Khusus (Custom)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Biaya ke Pelanggan (Rp) *</label>
                            <input type="number" name="customer_fee_charged" value="0" min="0" step="50000" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-200 text-xs font-bold text-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Honor Kru Disepakati (Rp) *</label>
                            <input type="number" name="agreed_crew_honorarium" value="350000" min="0" step="25000" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-200 text-xs font-black text-revRed">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Tugas / Call Sheet (Opsional)</label>
                        <input type="text" name="notes" placeholder="Contoh: Standby di lokasi 30 menit sebelum acara, bawa kabel SDI cadangan..." class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>

                    <div class="flex justify-end pt-2 border-t border-neutral-100">
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            Tugaskan Kru Sekarang &rarr;
                        </button>
                    </div>
                @endif
            </form>

            <!-- Tabel Daftar Penugasan, Atur Honor & Pencairan -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Daftar Penugasan &amp; Pencairan Honor Kru</h2>
                    <span class="text-xs text-neutral-400">{{ count($crewAssignments) }} penugasan</span>
                </div>

                @if($crewAssignments->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">Belum ada penugasan kru yang dibuat oleh Owner.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4">Kru &amp; Peran</th>
                                    <th class="py-3 px-4">Pesanan &amp; Jadwal</th>
                                    <th class="py-3 px-4 text-center">Konfirmasi &amp; Tugas</th>
                                    <th class="py-3 px-4">Atur Honorarium (Owner)</th>
                                    <th class="py-3 px-4 text-center">Status &amp; Pencairan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($crewAssignments as $ca)
                                    <tr class="hover:bg-neutral-50/70 transition align-top">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-neutral-900">{{ $ca->crew_name }}</div>
                                            <div class="text-[11px] text-neutral-500">{{ $ca->job_tier }} &bull; {{ $ca->crew_phone }}</div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-mono font-bold text-revText">{{ $ca->sub_booking_code }}</div>
                                            <div class="text-[11px] text-neutral-600">{{ $ca->customer_name }} &bull; {{ \Illuminate\Support\Str::limit($ca->assigned_products_summary ?? '-', 45) }}</div>
                                            <div class="text-[10px] text-neutral-400 mt-0.5">{{ \Carbon\Carbon::parse($ca->start_at)->format('d M Y H:i') }} s/d {{ \Carbon\Carbon::parse($ca->due_at)->format('d M Y H:i') }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 text-center space-y-1 whitespace-nowrap">
                                            <div>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ca->confirmation_status === 'accepted' ? 'bg-emerald-100 text-emerald-800' : ($ca->confirmation_status === 'declined' ? 'bg-rose-100 text-revRed' : 'bg-amber-100 text-amber-800') }}">
                                                    Kru: {{ strtoupper($ca->confirmation_status) }}
                                                </span>
                                            </div>
                                            <div>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800">
                                                    Tugas: {{ strtoupper($ca->assignment_status) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 min-w-[230px]">
                                            @if($ca->payout_status === 'paid')
                                                <div class="font-black text-emerald-700 text-sm">Rp {{ number_format($ca->agreed_crew_honorarium, 0, ',', '.') }}</div>
                                                <div class="text-[10px] text-neutral-400">Honor terkunci (Lunas)</div>
                                            @else
                                                <form action="{{ route('owner.crews.negotiate', $ca->assignment_id) }}" method="POST" class="flex items-center gap-1.5">
                                                    @csrf
                                                    <input type="hidden" name="job_tier" value="{{ $ca->job_tier }}">
                                                    <input type="hidden" name="notes" value="{{ $ca->notes }}">
                                                    <input type="number" name="agreed_crew_honorarium" value="{{ (int) $ca->agreed_crew_honorarium }}" min="0" step="25000" class="w-28 px-2.5 py-1.5 rounded-lg border border-neutral-300 text-xs font-bold text-neutral-900">
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-[11px] font-bold cursor-pointer">Ubah</button>
                                                </form>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if($ca->payout_status === 'paid')
                                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">&check; LUNAS DICAIRKAN</span>
                                                @if($ca->payout_date)
                                                    <div class="text-[10px] text-neutral-400 mt-1">{{ \Carbon\Carbon::parse($ca->payout_date)->format('d M Y, H:i') }}</div>
                                                @endif
                                            @else
                                                <form action="{{ route('owner.crews.payout', $ca->assignment_id) }}" method="POST" onsubmit="return confirm('Cairkan honor Rp {{ number_format($ca->agreed_crew_honorarium, 0, ',', '.') }} untuk {{ $ca->crew_name }}? Dana otomatis masuk buku kas pengeluaran.');" class="flex items-center justify-center gap-1.5">
                                                    @csrf
                                                    <select name="payment_method" class="px-2 py-1.5 rounded-lg border border-neutral-200 bg-white text-[11px] font-semibold">
                                                        <option value="transfer">Transfer</option>
                                                        <option value="cash">Tunai</option>
                                                    </select>
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-revRed hover:bg-revRedHover text-white text-[11px] font-bold transition cursor-pointer">
                                                        Cairkan Honor
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 6. UTILISASI ASET (LIVE VIEW)              -->
        <!-- ========================================== -->
        <section id="owner-tab-utilization" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Produktivitas &amp; Utilisasi Aset</h1>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Unit Fisik</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $kpi['total_units'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Ready di Toko</p>
                    <p class="text-3xl font-extrabold text-emerald-700 font-heading mt-1">{{ $kpi['available_units'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Sedang Disewa</p>
                    <p class="text-3xl font-extrabold text-sky-700 font-heading mt-1">{{ $kpi['rented_units'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Perawatan / Rusak</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">{{ $kpi['maintenance_units'] }}</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 border-b border-neutral-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Top 25 Utilisasi Unit Fisik</h2>
                    <span class="text-xs text-neutral-400">{{ count($equipmentUtilization) }} unit ditampilkan</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-4">Kode Unit</th>
                                <th class="py-3 px-4">Nama Produk &amp; Kategori</th>
                                <th class="py-3 px-4 text-center">Kondisi</th>
                                <th class="py-3 px-4 text-center">Frekuensi Sewa</th>
                                <th class="py-3 px-4 text-center">Total Hari Sewa</th>
                                <th class="py-3 px-4 text-right">Pendapatan Dihasilkan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @foreach($equipmentUtilization as $eu)
                                <tr class="hover:bg-neutral-50/70 transition">
                                    <td class="py-3 px-4 font-mono font-bold text-neutral-900">{{ $eu->unit_code }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-neutral-900">{{ $eu->product_name }}</div>
                                        <div class="text-[11px] text-neutral-400">{{ $eu->category_name }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $eu->condition_status === 'available' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-revRed' }}">
                                            {{ $eu->condition_status }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold">{{ $eu->total_rented_times }}x</td>
                                    <td class="py-3 px-4 text-center">{{ $eu->total_rented_days }} hari</td>
                                    <td class="py-3 px-4 text-right font-bold text-emerald-700">Rp {{ number_format($eu->total_revenue_generated, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 7. AUDIT AKTIVITAS (LIVE VIEW)             -->
        <!-- ========================================== -->
        <section id="owner-tab-audit" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Audit Trail Explorer</h1>
            </div>

            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex flex-wrap items-center justify-between gap-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Log Aktivitas Terbaru ({{ count($auditTrail) }} entri)</h2>
                    <input type="text" id="owner-audit-search" oninput="filterOwnerAudit()" placeholder="Cari deskripsi, pelaku, tabel..." class="px-3.5 py-1.5 rounded-xl border border-neutral-200 text-xs w-64">
                </div>
                @if($auditTrail->isEmpty())
                    <div class="py-10 text-center text-xs text-neutral-400">Belum ada jejak audit tercatat.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4">Waktu (WIB)</th>
                                    <th class="py-3 px-4">Pelaku / Peran</th>
                                    <th class="py-3 px-4">Tabel &amp; Aksi</th>
                                    <th class="py-3 px-4">Deskripsi Perubahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($auditTrail as $at)
                                    <tr class="owner-audit-row hover:bg-neutral-50/70 transition align-top" data-search="{{ strtolower(($at->description ?? '') . ' ' . ($at->actor_name ?? '') . ' ' . ($at->table_name ?? '')) }}">
                                        <td class="py-3 px-4 font-mono text-[11px] text-neutral-600 whitespace-nowrap">{{ $at->formatted_timestamp }}</td>
                                        <td class="py-3 px-4 whitespace-nowrap">
                                            <div class="font-bold text-neutral-900">{{ $at->actor_name }}</div>
                                            <span class="px-1.5 py-0.2 rounded bg-neutral-100 text-neutral-600 text-[10px] uppercase font-bold">{{ $at->actor_role }}</span>
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px] whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-bold">{{ $at->table_name }}</span>
                                            <span class="text-neutral-400 ml-1">{{ $at->action }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-neutral-700 leading-relaxed">{{ $at->description }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 8. PRODUK TERLARIS & OMSET (LIVE VIEW)     -->
        <!-- ========================================== -->
        <section id="owner-tab-topproducts" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Peringkat Alat Terlaris &amp; Kontribusi Omset</h1>
            </div>
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-4">#</th>
                                <th class="py-3 px-4">Nama Alat &amp; Kategori</th>
                                <th class="py-3 px-4 text-center">Total Order</th>
                                <th class="py-3 px-4 text-center">Total Unit Disewa</th>
                                <th class="py-3 px-4 text-center">8 Jam / 1 Hari</th>
                                <th class="py-3 px-4 text-right">Omset Bruto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @foreach($topProducts as $idx => $tp)
                                <tr class="hover:bg-neutral-50/70 transition">
                                    <td class="py-3 px-4 font-bold text-neutral-400">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-neutral-900">{{ $tp->product_name }}</div>
                                        <div class="text-[11px] text-neutral-400">{{ $tp->category_name }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold">{{ $tp->total_rental_orders }}x</td>
                                    <td class="py-3 px-4 text-center">{{ $tp->total_units_rented ?? 0 }} unit</td>
                                    <td class="py-3 px-4 text-center text-neutral-500">{{ $tp->count_8_hours }} / {{ $tp->count_1_day }}</td>
                                    <td class="py-3 px-4 text-right font-black text-emerald-700">Rp {{ number_format($tp->gross_rental_revenue, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 9. KLAIM KERUSAKAN S&K (LIVE VIEW)         -->
        <!-- ========================================== -->
        <section id="owner-tab-claims" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Rekapitulasi Klaim Kerusakan &amp; Kehilangan</h1>
            </div>
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                @if($damageClaims->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">Belum ada klaim kerusakan atau kehilangan unit yang tercatat.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4">Kode Klaim</th>
                                    <th class="py-3 px-4">Booking &amp; Penyewa</th>
                                    <th class="py-3 px-4">Alat &amp; Kode Unit</th>
                                    <th class="py-3 px-4">Jenis Insiden</th>
                                    <th class="py-3 px-4 text-right">Total Klaim</th>
                                    <th class="py-3 px-4 text-right">Terbayar</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($damageClaims as $dc)
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-neutral-800">{{ $dc->claim_code }}</td>
                                        <td class="py-3 px-4">
                                            <div class="font-bold text-neutral-900">{{ $dc->customer_name }}</div>
                                            <div class="text-[11px] font-mono text-neutral-400">{{ $dc->order_code }}</div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-neutral-900">{{ $dc->damaged_product }}</div>
                                            <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-neutral-900 text-white">{{ $dc->unit_code }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-neutral-600">{{ strtoupper(str_replace('_', ' ', $dc->incident_type)) }}</td>
                                        <td class="py-3 px-4 text-right font-bold text-revRed">Rp {{ number_format($dc->total_claim_amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right font-bold text-emerald-700">Rp {{ number_format($dc->paid_amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $dc->claim_status === 'settled' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $dc->claim_status }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>

<script>
    function switchOwnerTab(tabName) {
        document.querySelectorAll('.owner-tab-pane').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.owner-nav-btn').forEach(b => {
            b.classList.remove('bg-red-50', 'text-revRed', 'font-bold');
            b.classList.add('text-neutral-700', 'font-semibold');
        });

        const targetPane = document.getElementById('owner-tab-' + tabName);
        if (targetPane) {
            targetPane.classList.remove('hidden');
        }

        const targetBtn = document.getElementById('owner-nav-btn-' + tabName);
        if (targetBtn) {
            targetBtn.classList.remove('text-neutral-700', 'font-semibold');
            targetBtn.classList.add('bg-red-50', 'text-revRed', 'font-bold');
        }
    }

    function filterOwnerAudit() {
        const q = (document.getElementById('owner-audit-search')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.owner-audit-row').forEach(row => {
            const match = !q || (row.dataset.search || '').includes(q);
            row.classList.toggle('hidden', !match);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const requestedTab = new URLSearchParams(window.location.search).get('tab');
        if (requestedTab) {
            switchOwnerTab(requestedTab);
        }
    });
</script>
@endsection
