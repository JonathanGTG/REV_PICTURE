@extends('layouts.app')

@section('title', 'Admin Panel — REVPICTURES')

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 w-full flex flex-col md:flex-row gap-6 lg:gap-8 items-start">
    <!-- Left Sidebar (Figma Desktop - Admin Frames 117:2, 117:30, 173:1117 s/d 173:1332) -->
    <aside class="w-full md:w-56 lg:w-60 shrink-0 sticky top-20 space-y-6">
        <div>
            <p class="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-2.5 px-2">KELOLA RENTAL</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('orders')" id="nav-btn-orders" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition text-left cursor-pointer bg-red-50 text-revRed">
                    <span>Pesanan</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('stock')" id="nav-btn-stock" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Stok produk</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div>
            <p class="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-2.5 px-2">OPERASIONAL TOKO</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('settlements')" id="nav-btn-settlements" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Tagihan pelunasan</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">{{ count($pendingSettlements) }}</span>
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('return')" id="nav-btn-return" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Pengembalian</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">{{ count($pendingReturns) }}</span>
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('print')" id="nav-btn-print" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Pusat cetak</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('blacklist_proposal')" id="nav-btn-blacklist_proposal" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Usulan blacklist</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div>
            <p class="text-[11px] font-bold text-neutral-400 uppercase tracking-wider mb-2.5 px-2">DATABASE & LOG</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('packages')" id="nav-btn-packages" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Paket Bundling ({{ count($packageDetails) }})</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('schedule')" id="nav-btn-schedule" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Agenda Harian ({{ count($dailySchedule) }})</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('logs')" id="nav-btn-logs" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Log Aktivitas ({{ count($activityLogs) }})</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <!-- Info Card (Figma Style) -->
        <div class="p-4 rounded-2xl bg-neutral-100 border border-neutral-200 text-xs">
            <p class="font-bold text-neutral-900">Cek sebelum serah</p>
            <p class="text-neutral-500 text-[11px] mt-1 leading-relaxed">Lunas, 4 dokumen asli, uji fungsi dan foto pelanggan wajib lengkap.</p>
        </div>

        <!-- Logout Action -->
        <form action="{{ route('logout') }}" method="POST" class="pt-2">
            @csrf
            <button type="submit" class="text-xs font-bold text-revRed hover:underline cursor-pointer flex items-center gap-1.5">
                <span>Keluar akun</span>
            </button>
        </form>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 w-full">

        <!-- ========================================== -->
        <!-- 1. PESANAN PELANGGAN (SELURUHNYA DARI WEB) -->
        <!-- ========================================== -->
        <section id="tab-orders" class="admin-tab-pane space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pesanan pelanggan</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Seluruh pemesanan wajib melalui website resmi REVPICTURES. Buka detail pesanan untuk ceklis dokumen & verifikasi pelunasan.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3.5 py-1.5 rounded-full bg-neutral-900 text-white text-[11px] font-bold">Khusus Booking Website</span>
                </div>
            </div>

            <!-- 4 Stat KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total pesanan</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['total_orders'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pesanan masuk dari website</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Perlu pelunasan / verifikasi</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">{{ $adminKpi['pending_orders'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Sudah DP 60% / menunggu kasir</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Siap diambil</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['ready_orders'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Unit fisik terkunci jadwal</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Sedang disewa</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['rented_orders'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pantau jadwal pengembalian</p>
                </div>
            </div>

            <!-- Filter & Table Card -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 border-b border-neutral-100 text-xs">
                    <div class="flex-1 max-w-md relative">
                        <input type="text" id="admin-order-search" oninput="filterAdminOrdersTable()" placeholder="Cari nomor pesanan atau nama pelanggan..." class="w-full pl-4 pr-4 py-2 rounded-xl border border-neutral-200 text-xs placeholder-neutral-400 focus:outline-none focus:border-revRed">
                    </div>
                    <div class="flex items-center gap-3">
                        <select id="admin-order-pay-filter" onchange="filterAdminOrdersTable()" class="px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-700">
                            <option value="">Semua pembayaran</option>
                            <option value="dp_paid">DP 60% Masuk (Perlu Pelunasan)</option>
                            <option value="fully_paid">Lunas 100%</option>
                            <option value="unpaid">Belum Bayar DP</option>
                        </select>
                        <span id="admin-orders-visible-count" class="text-neutral-400 text-xs hidden sm:inline">{{ count($ordersList) }} pesanan</span>
                    </div>
                </div>

                @if($ordersList->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Belum ada pesanan yang masuk dari website.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-5">No. Booking</th>
                                    <th class="py-3 px-5">Pelanggan</th>
                                    <th class="py-3 px-5">Periode Sewa</th>
                                    <th class="py-3 px-5">Total & Sisa</th>
                                    <th class="py-3 px-5">Pembayaran</th>
                                    <th class="py-3 px-5">Status Sewa</th>
                                    <th class="py-3 px-5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($ordersList as $ord)
                                    @php
                                        $isPaidFull = in_array($ord->payment_status, ['paid', 'fully_paid'], true);
                                        $payFilterKey = $isPaidFull ? 'fully_paid' : $ord->payment_status;
                                    @endphp
                                    <tr
                                        class="admin-order-row {{ $ord->payment_status === 'dp_paid' ? 'bg-amber-50/30 hover:bg-amber-50/60' : 'hover:bg-neutral-50/60' }} transition"
                                        data-search="{{ strtolower($ord->order_code . ' ' . $ord->customer_name . ' ' . ($ord->customer_phone ?? '')) }}"
                                        data-pay="{{ $payFilterKey }}"
                                    >
                                        <td class="py-3.5 px-5 font-bold text-revText font-mono">{{ $ord->order_code }}</td>
                                        <td class="py-3.5 px-5">
                                            <p class="font-bold text-neutral-900">{{ $ord->customer_name }}</p>
                                            <p class="text-[11px] text-neutral-400">{{ $ord->total_items_count }} item &bull; {{ $ord->customer_phone }}</p>
                                        </td>
                                        <td class="py-3.5 px-5">
                                            @if($ord->start_at)
                                                <p class="font-medium text-neutral-900">{{ \Carbon\Carbon::parse($ord->start_at)->format('d M Y, H:i') }}</p>
                                                <p class="text-[11px] text-neutral-400">s/d {{ \Carbon\Carbon::parse($ord->due_at)->format('d M Y, H:i') }}</p>
                                            @else
                                                <span class="text-neutral-400">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-5">
                                            <p class="font-bold text-neutral-900">Rp{{ number_format($ord->total_amount, 0, ',', '.') }}</p>
                                            @if(($ord->balance_due ?? 0) > 0)
                                                <p class="text-[10px] font-bold text-revRed">Sisa: Rp{{ number_format($ord->balance_due, 0, ',', '.') }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-5">
                                            @if($isPaidFull)
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Lunas 100%</span>
                                            @elseif($ord->payment_status === 'dp_paid')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">DP 60% Masuk</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-neutral-100 text-neutral-600">Menunggu DP</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-5">
                                            @if($ord->rental_status === 'active_rented')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">Aktif Disewa</span>
                                            @elseif($ord->rental_status === 'confirmed')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Booked / Siap Ambil</span>
                                            @elseif($ord->rental_status === 'completed')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Selesai</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-neutral-100 text-neutral-600">{{ strtoupper($ord->rental_status ?? 'PENDING') }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-5 text-right">
                                            <a href="{{ route('orders.show', $ord->order_code) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg {{ $ord->payment_status === 'dp_paid' ? 'bg-revRed hover:bg-revRedHover text-white' : 'bg-neutral-900 hover:bg-revRed text-white' }} font-bold text-[11px] transition whitespace-nowrap">
                                                <span>{{ $isPaidFull ? 'Detail & Invoice' : 'Detail Pembayaran' }} &rarr;</span>
                                            </a>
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
        <!-- 2. STOK PRODUK (Figma Frame 117:30)        -->
        <!-- ========================================== -->
        <section id="tab-stock" class="admin-tab-pane space-y-6 hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Stok produk</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Jaga ketersediaan dan kondisi peralatan untuk setiap penyewaan.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" class="px-5 py-2 rounded-full border border-neutral-300 hover:border-neutral-400 bg-white text-neutral-800 text-xs font-semibold shadow-xs transition">Ekspor stok</button>
                    <button type="button" onclick="switchAdminTab('packages')" class="px-5 py-2 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition">+ Tambah produk</button>
                </div>
            </div>

            <!-- 4 Stat KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total unit</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['total_units'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">{{ $stockProducts->count() }} produk dalam katalog</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Tersedia</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">{{ $adminKpi['available_units'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Siap untuk disewakan</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Sedang disewa</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['rented_units'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Tersebar di pesanan aktif</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Dalam perawatan</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ $adminKpi['maintenance_units'] }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Tidak dapat disewakan</p>
                </div>
            </div>

            @php
                $singleUnitProductsCount = $stockProducts->filter(fn($p) => $p->units->where('condition_status', 'available')->count() <= 1)->count();
                $parentCatOptions = $stockProducts->map(fn($p) => $p->category?->parent?->name ?? $p->category?->name)->filter()->unique()->values();
            @endphp

            <!-- Warning Notice Banner -->
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-amber-950">{{ $singleUnitProductsCount }} produk stok tunggal (1 unit)</span>
                    <span class="text-amber-800">Periksa jadwal ketersediaan sebelum menerima pemesanan ganda di tanggal yang sama.</span>
                </div>
                <button type="button" onclick="document.getElementById('stock-status-filter').value='single'; filterAdminStockTable();" class="font-bold text-amber-900 hover:underline text-left cursor-pointer">Filter stok 1 unit &rarr;</button>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 border-b border-neutral-100 text-xs">
                    <div class="flex-1 max-w-md relative">
                        <input type="text" id="stock-search-input" oninput="filterAdminStockTable()" placeholder="Cari nama produk, merek, atau kode unit..." class="w-full pl-4 pr-4 py-2 rounded-xl border border-neutral-200 text-xs placeholder-neutral-400 focus:outline-none focus:border-revRed">
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <select id="stock-category-filter" onchange="filterAdminStockTable()" class="px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-700">
                            <option value="">Semua kategori</option>
                            @foreach($parentCatOptions as $pCatName)
                                <option value="{{ strtolower($pCatName) }}">{{ $pCatName }}</option>
                            @endforeach
                        </select>
                        <select id="stock-status-filter" onchange="filterAdminStockTable()" class="px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-700">
                            <option value="">Semua stok</option>
                            <option value="available">Tersedia (&ge; 2 unit)</option>
                            <option value="single">Stok tunggal (1 unit)</option>
                        </select>
                        <span id="stock-visible-count" class="text-neutral-400 text-xs hidden sm:inline">{{ $stockProducts->count() }} produk</span>
                    </div>
                </div>

                @if(isset($damagedOrMaintUnits) && $damagedOrMaintUnits->isNotEmpty())
                    <div class="mx-4 mt-4 p-4 rounded-2xl bg-rose-50/70 border border-rose-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-extrabold text-revRed">Daftar Unit Sedang Rusak / Perawatan ({{ $damagedOrMaintUnits->count() }} Unit Ditarik dari Katalog)</p>
                                <p class="text-[11px] text-neutral-600">Unit di bawah ini sedang tidak dihitung sebagai stok <em>Ready</em> di Katalog publik. Klik <strong>Pulihkan ke Ready</strong> apabila sudah selesai diperbaiki/diganti.</p>
                            </div>
                        </div>
                        <div class="divide-y divide-rose-200/70 bg-white rounded-xl border border-rose-200 px-4">
                            @foreach($damagedOrMaintUnits as $du)
                                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div>
                                        <span class="font-bold text-neutral-900">{{ $du->product_name }}</span>
                                        <span class="ml-1.5 px-2 py-0.5 rounded bg-neutral-900 text-white font-mono text-[10px] font-bold">{{ $du->unit_code }}</span>
                                        <span class="ml-1.5 px-2 py-0.5 rounded-full bg-rose-100 text-revRed text-[10px] font-bold uppercase">{{ $du->condition_status }}</span>
                                        @if($du->notes)
                                            <p class="text-[11px] text-neutral-500 mt-0.5">Catatan: {{ $du->notes }}</p>
                                        @endif
                                    </div>
                                    <form action="{{ route('admin.units.restore', $du->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer whitespace-nowrap">
                                            &check; Pulihkan ke Ready
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="overflow-x-auto max-h-[640px] overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50 text-neutral-500 font-semibold border-b border-neutral-100 sticky top-0 z-10">
                            <tr>
                                <th class="py-3 px-5">Produk / Kode Unit</th>
                                <th class="py-3 px-5">Kategori</th>
                                <th class="py-3 px-5">Harga (8 Jam / 1 Hari)</th>
                                <th class="py-3 px-5 text-center">Total</th>
                                <th class="py-3 px-5 text-center">Tersedia</th>
                                <th class="py-3 px-5 text-center">Disewa</th>
                                <th class="py-3 px-5 text-center">Perawatan</th>
                                <th class="py-3 px-5">Status</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="admin-stock-tbody" class="divide-y divide-neutral-100">
                            @foreach($stockProducts as $sp)
                                @php
                                    $totalUnits = $sp->units->count();
                                    $rentedCount = $sp->units->whereIn('id', $rentedUnitIds ?? collect())->count();
                                    $maintCount = $sp->units->whereIn('condition_status', ['maintenance', 'damaged'])->count();
                                    $availCount = max(0, $sp->units->where('condition_status', 'available')->count() - $rentedCount);
                                    $rate8h = $sp->rates->firstWhere('rate_code', '8_hours')?->price;
                                    $rate1d = $sp->rates->firstWhere('rate_code', '1_day')?->price ?? $sp->rates->min('price') ?? 0;
                                    $firstCode = $sp->units->sortBy('unit_code')->first()?->unit_code ?? '-';
                                    $lastCode = $sp->units->sortByDesc('unit_code')->first()?->unit_code ?? '-';
                                    $skuDisplay = $totalUnits > 1 ? "{$firstCode} s/d {$lastCode}" : $firstCode;
                                    $parentCat = $sp->category?->parent?->name ?? $sp->category?->name ?? 'Lainnya';
                                    $subCat = $sp->category?->name ?? '-';
                                @endphp
                                <tr
                                    class="admin-stock-row hover:bg-neutral-50/70 transition"
                                    data-search="{{ strtolower($sp->name . ' ' . $sp->brand . ' ' . $subCat . ' ' . $firstCode . ' ' . ($sp->description ?? '')) }}"
                                    data-parent-cat="{{ strtolower($parentCat) }}"
                                    data-stock-tier="{{ $availCount <= 1 ? 'single' : 'available' }}"
                                >
                                    <td class="py-3.5 px-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-lg bg-neutral-100 border border-neutral-200 overflow-hidden flex items-center justify-center shrink-0">
                                                <img src="{{ $sp->imageUrl(120) }}" alt="{{ $sp->name }}" loading="lazy" class="w-full h-full object-cover">
                                            </div>
                                            <div>
                                                <p class="font-bold text-neutral-900">{{ $sp->name }}</p>
                                                <p class="text-[10px] text-neutral-400 font-mono">{{ $skuDisplay }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-5">
                                        <span class="font-semibold text-neutral-800 block">{{ $subCat }}</span>
                                        <span class="text-[10px] text-neutral-400">{{ $parentCat }}</span>
                                    </td>
                                    <td class="py-3.5 px-5 font-semibold text-neutral-900">
                                        @if($rate8h)
                                            <span class="text-neutral-500 font-normal text-[11px]">Rp{{ number_format($rate8h, 0, ',', '.') }} /</span>
                                        @endif
                                        <span>Rp{{ number_format($rate1d, 0, ',', '.') }}</span>
                                    </td>
                                    <td class="py-3.5 px-5 text-center font-bold text-neutral-800">{{ $totalUnits }}</td>
                                    <td class="py-3.5 px-5 text-center font-extrabold text-emerald-700">{{ $availCount }}</td>
                                    <td class="py-3.5 px-5 text-center font-medium text-neutral-700">{{ $rentedCount }}</td>
                                    <td class="py-3.5 px-5 text-center font-medium text-neutral-700">{{ $maintCount }}</td>
                                    <td class="py-3.5 px-5">
                                        @if($availCount > 0)
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Tersedia</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Habis Disewa</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 text-right">
                                        <button
                                            type="button"
                                            onclick="selectStockProductForAdjust(@js($sp->name), @js($firstCode), @js($subCat), {{ $totalUnits }}, {{ $availCount }}, {{ $rentedCount }}, {{ $maintCount }})"
                                            class="font-semibold text-neutral-600 hover:text-revRed cursor-pointer"
                                        >
                                            Atur stok
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Penyesuaian Stok Drawer Card -->
            @php
                $firstStockItem = $stockProducts->first();
                $firstItemTotal = $firstStockItem ? $firstStockItem->units->count() : 0;
                $firstItemCode = $firstStockItem?->units->sortBy('unit_code')->first()?->unit_code ?? '-';
                $firstItemCat = $firstStockItem?->category?->name ?? '-';
            @endphp
            <div id="stock-adjust-drawer" class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-neutral-100">
                    <div class="flex items-center gap-3">
                        <h2 class="text-base sm:text-lg font-extrabold text-neutral-900 font-heading">Penyesuaian stok</h2>
                        <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Draf perubahan</span>
                    </div>
                    <span class="text-xs text-neutral-400">Pilih produk pada tabel di atas untuk melihat simulasi</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-4 space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-neutral-900 text-white flex items-center justify-center shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                            </div>
                            <div>
                                <p id="adj-product-name" class="text-sm font-bold text-neutral-900">{{ $firstStockItem->name ?? '-' }}</p>
                                <p id="adj-product-meta" class="text-xs text-neutral-400 font-mono">{{ $firstItemCode }} &bull; {{ $firstItemCat }}</p>
                            </div>
                        </div>
                        <div class="pt-2 text-xs text-neutral-600 space-y-1">
                            <p class="font-bold text-neutral-800">Stok saat ini</p>
                            <p>Total <strong id="adj-cur-total" class="text-neutral-900">{{ $firstItemTotal }}</strong> &bull; Tersedia <strong id="adj-cur-avail" class="text-revRed">{{ $firstItemTotal }}</strong> &bull; Disewa <strong id="adj-cur-rented" class="text-neutral-900">0</strong></p>
                            <p id="adj-cur-maint" class="text-neutral-400 text-[11px]">Perawatan 0 unit</p>
                        </div>
                    </div>

                    <div class="lg:col-span-4 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-600 mb-1.5">Jenis penyesuaian</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" id="btn-adj-add" onclick="setAdjustType('add')" class="py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs">Tambah stok</button>
                                <button type="button" id="btn-adj-sub" onclick="setAdjustType('sub')" class="py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center">Kurangi stok</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-600 mb-1.5">Jumlah unit</label>
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="changeQty(-1)" class="w-9 h-9 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-bold flex items-center justify-center text-sm">&minus;</button>
                                <input type="number" id="adj-qty" value="1" min="1" oninput="syncAdjustPreview()" class="w-16 text-center py-1.5 border border-neutral-200 rounded-xl text-xs font-bold text-neutral-900">
                                <button type="button" onclick="changeQty(1)" class="w-9 h-9 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-bold flex items-center justify-center text-sm">&plus;</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-600 mb-1.5">Alasan</label>
                            <input type="text" value="Pembelian baru" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900 placeholder-neutral-400">
                        </div>
                    </div>

                    <div class="lg:col-span-4 space-y-4">
                        <div class="p-4 rounded-xl bg-neutral-50 border border-neutral-200 text-xs space-y-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">PRATINJAU SETELAH DISIMPAN</p>
                            <div class="flex items-center justify-between text-neutral-700">
                                <span>Total unit</span>
                                <span id="adj-preview-total" class="font-bold text-neutral-900">{{ $firstItemTotal }} &rarr; <strong class="text-neutral-900 font-extrabold">{{ $firstItemTotal + 1 }}</strong></span>
                            </div>
                            <div class="flex items-center justify-between text-neutral-700">
                                <span>Tersedia</span>
                                <span id="adj-preview-avail" class="font-bold text-revRed">{{ $firstItemTotal }} &rarr; <strong class="text-revRed font-black">{{ $firstItemTotal + 1 }}</strong></span>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button" class="px-5 py-2.5 rounded-full border border-neutral-300 text-neutral-800 text-xs font-bold hover:bg-neutral-50 transition">Batal</button>
                            <button type="button" onclick="alert('Penyesuaian stok berhasil disimpan!')" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition">Simpan perubahan</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 3. KASIR WALK-IN (Figma Frame 173:1117)   -->
        <!-- ========================================== -->
        <!-- Tab Content: Tagihan Pelunasan Kasir (View v_pending_settlement_rentals) -->
        <section id="tab-settlements" class="admin-tab-pane space-y-6 hidden">
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-neutral-100 gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-neutral-900 flex items-center gap-2">
                            <span>Tagihan Sisa Pelunasan Kasir (Sisa 40% dari DP 60%)</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold font-mono">SQL View: v_pending_settlement_rentals</span>
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Daftar pelanggan yang telah membayar Booking Fee (DP 60%) secara online dan wajib melunasi sisa 40% langsung di kasir sebelum serah terima alat.</p>
                    </div>
                </div>

                @if($pendingSettlements->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Tidak ada tagihan sisa pelunasan yang tertunda. Seluruh pesanan aktif telah lunas 100%.
                    </div>
                @else
                    <div class="overflow-x-auto mt-4">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">No. Booking</th>
                                    <th class="py-3 px-3">Pelanggan & Kategori</th>
                                    <th class="py-3 px-3">Kontak WA</th>
                                    <th class="py-3 px-3 text-right">Total Sewa</th>
                                    <th class="py-3 px-3 text-right">DP Dibayar</th>
                                    <th class="py-3 px-3 text-right">Sisa Pelunasan</th>
                                    <th class="py-3 px-3 text-center">Status</th>
                                    <th class="py-3 px-3">Jadwal Ambil</th>
                                    <th class="py-3 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($pendingSettlements as $st)
                                    <tr class="hover:bg-neutral-50/80 transition">
                                        <td class="py-3 px-3 font-mono font-bold text-revText">{{ $st->order_code }}</td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-neutral-900">{{ $st->client_name }}</div>
                                            <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded {{ $st->customer_type !== 'personal' ? 'bg-purple-100 text-purple-800' : 'bg-neutral-100 text-neutral-600' }}">
                                                {{ $st->customer_type }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 font-mono">{{ $st->phone_whatsapp }}</td>
                                        <td class="py-3 px-3 text-right font-semibold">Rp {{ number_format($st->total_amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-right font-bold text-emerald-700">Rp {{ number_format($st->dp_paid_amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-right font-black text-revRed">Rp {{ number_format($st->balance_due, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $st->payment_status === 'dp_paid' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ strtoupper($st->payment_status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-neutral-600 text-[11px]">{{ \Carbon\Carbon::parse($st->earliest_pickup_time)->format('d M, H:i') }} WIB</td>
                                        <td class="py-3 px-3 text-center">
                                            <a href="{{ route('orders.show', $st->order_code) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-revRed hover:bg-revRedHover text-white text-[11px] font-bold transition shadow-2xs whitespace-nowrap">
                                                <span>Buka Detail Pembayaran &rarr;</span>
                                            </a>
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
        <!-- 6. DAFTAR PENGEMBALIAN UNIT SEWA           -->
        <!-- ========================================== -->
        <section id="tab-return" class="admin-tab-pane space-y-6 hidden">
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-neutral-100">
                    <div>
                        <h2 class="text-base font-extrabold text-revText font-heading flex items-center gap-2">
                            <span>Daftar Pengembalian Unit Sewa Aktif</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-xs font-bold">{{ count($pendingReturns) }} Aktif</span>
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Daftar penyewa yang sedang membawa unit peralatan. Buka detail pengembalian untuk ceklis dokumen kembali, kondisi barang (Bagus/Rusak), dan pencatatan denda terlambat.</p>
                    </div>
                </div>

                @if($pendingReturns->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Belum ada unit sewa aktif yang menunggu pengembalian saat ini.
                    </div>
                @else
                    <div class="overflow-x-auto mt-4">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">No. Booking</th>
                                    <th class="py-3 px-3">Pelanggan & Kategori</th>
                                    <th class="py-3 px-3">Kontak WA</th>
                                    <th class="py-3 px-3">Barang Disewa</th>
                                    <th class="py-3 px-3 text-center">Jaminan Ditahan</th>
                                    <th class="py-3 px-3">Batas Kembali</th>
                                    <th class="py-3 px-3 text-center">Status Waktu & Denda</th>
                                    <th class="py-3 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($pendingReturns as $ret)
                                    @php
                                        $isOverdue = (int) $ret->hours_late > 0;
                                    @endphp
                                    <tr class="hover:bg-neutral-50/80 transition">
                                        <td class="py-3 px-3 font-mono font-bold text-revText">{{ $ret->order_code }}</td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-neutral-900">{{ $ret->customer_name }}</div>
                                            <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded {{ $ret->customer_type !== 'personal' ? 'bg-purple-100 text-purple-800' : 'bg-neutral-100 text-neutral-600' }}">
                                                {{ $ret->customer_type }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 font-mono">{{ $ret->customer_phone }}</td>
                                        <td class="py-3 px-3 max-w-[230px]">
                                            <p class="font-semibold text-neutral-800 truncate" title="{{ $ret->items_summary }}">{{ $ret->items_summary ?: '-' }}</p>
                                            <p class="text-[10px] text-neutral-400">{{ $ret->total_units_out }} unit fisik keluar</p>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            @if($ret->held_docs_count > 0)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                                    {{ $ret->held_docs_count }} Dokumen
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-neutral-100 text-neutral-600 text-[10px] font-semibold">
                                                    PO Korporat
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-neutral-700 text-[11px] whitespace-nowrap font-semibold">
                                            {{ \Carbon\Carbon::parse($ret->due_at)->format('d M Y, H:i') }} WIB
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            @if($isOverdue)
                                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-100 text-revRed text-[10px] font-extrabold">
                                                    Terlambat {{ $ret->hours_late }} Jam
                                                </span>
                                                <div class="text-[10px] font-bold text-revRed mt-0.5">
                                                    Est. Rp {{ number_format($ret->estimated_late_fee, 0, ',', '.') }}
                                                </div>
                                            @else
                                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                                                    Tepat Waktu
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <a href="{{ route('admin.returns.show', $ret->order_code) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-revRed hover:bg-revRedHover text-white text-[11px] font-bold transition shadow-2xs whitespace-nowrap">
                                                <span>Detail Pengembalian &rarr;</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Riwayat Pengembalian Selesai -->
            @if($completedReturns->isNotEmpty())
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                    <div class="pb-3 border-b border-neutral-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-neutral-900 font-heading">Riwayat Pengembalian Selesai Terbaru</h3>
                            <p class="text-[11px] text-neutral-500">Daftar pesanan yang barang & dokumen jaminannya telah diproses kembali.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto mt-3">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-2.5 px-3">No. Booking</th>
                                    <th class="py-2.5 px-3">Pelanggan</th>
                                    <th class="py-2.5 px-3">Barang Kembali</th>
                                    <th class="py-2.5 px-3">Waktu Kembali</th>
                                    <th class="py-2.5 px-3 text-center">Kondisi</th>
                                    <th class="py-2.5 px-3 text-right">Denda Tercatat</th>
                                    <th class="py-2.5 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($completedReturns as $done)
                                    <tr class="hover:bg-neutral-50/60 transition">
                                        <td class="py-2.5 px-3 font-mono font-bold text-neutral-800">{{ $done->order_code }}</td>
                                        <td class="py-2.5 px-3 font-semibold text-neutral-900">{{ $done->customer_name }}</td>
                                        <td class="py-2.5 px-3 max-w-[220px] truncate text-neutral-600" title="{{ $done->items_summary }}">{{ $done->items_summary }}</td>
                                        <td class="py-2.5 px-3 text-[11px] text-neutral-600 whitespace-nowrap">
                                            {{ $done->returned_at ? \Carbon\Carbon::parse($done->returned_at)->format('d M Y, H:i') . ' WIB' : '-' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            @if($done->damaged_count > 0)
                                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-revRed text-[10px] font-bold">{{ $done->damaged_count }} Unit Rusak</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Semua Bagus</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-bold {{ $done->late_fee_total > 0 ? 'text-revRed' : 'text-neutral-600' }}">
                                            Rp {{ number_format($done->late_fee_total, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <a href="{{ route('admin.returns.show', $done->order_code) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-neutral-300 hover:bg-neutral-50 text-neutral-700 text-[11px] font-semibold transition">
                                                <span>Lihat Detail</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        <!-- ========================================== -->
        <!-- 7. PUSAT CETAK DOKUMEN (Frame 173:1289)    -->
        <!-- ========================================== -->
        <section id="tab-print" class="admin-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pusat cetak dokumen</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Cetak struk pembayaran dan surat serah terima alat untuk tanda tangan basah.</p>
            </div>

            <!-- Order Header Strip -->
            <div class="bg-white rounded-2xl border border-revBorder p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="font-bold text-base text-neutral-900 font-heading">#RP-1056 &bull; Nabila Putri</span>
                    <p class="text-xs text-neutral-400 mt-0.5">Pembayaran tunai lunas &bull; 20 November 2026, 10.04 WIB</p>
                </div>
                <button type="button" class="px-4 py-2 rounded-full border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">Ganti pesanan</button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Document Select & Printer settings (5 cols) -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Pilih dokumen</h2>
                        <div class="space-y-2 text-xs">
                            <label class="p-3.5 rounded-xl border border-neutral-200 flex items-center justify-between cursor-pointer hover:bg-neutral-50">
                                <div><p class="font-bold text-neutral-900">Struk thermal 58 mm</p><p class="text-[11px] text-neutral-400">Printer kasir &bull; Kertas gulung</p></div>
                                <input type="radio" name="print_doc_choice" value="58" onchange="updatePrintDoc(this.value)" class="text-revRed focus:ring-revRed">
                            </label>
                            <label class="p-3.5 rounded-xl border border-red-200 bg-red-50/40 flex items-center justify-between cursor-pointer">
                                <div><p class="font-bold text-revRed">Struk thermal 80 mm</p><p class="text-[11px] text-neutral-500">Printer kasir &bull; Kertas gulung</p></div>
                                <input type="radio" name="print_doc_choice" value="80" checked onchange="updatePrintDoc(this.value)" class="text-revRed focus:ring-revRed">
                            </label>
                            <label class="p-3.5 rounded-xl border border-neutral-200 flex items-center justify-between cursor-pointer hover:bg-neutral-50">
                                <div><p class="font-bold text-neutral-900">Packing Slip A4</p><p class="text-[11px] text-neutral-400">Surat serah terima &bull; Tanda tangan basah</p></div>
                                <input type="radio" name="print_doc_choice" value="a4" onchange="updatePrintDoc(this.value)" class="text-revRed focus:ring-revRed">
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-600 mb-1">Printer tujuan</label>
                            <select class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-800">
                                <option>Kasir Medan &bull; Thermal 80</option>
                                <option>Kasir Medan &bull; Thermal 58</option>
                                <option>Office Laser &bull; HP LaserJet A4</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div><label class="block text-neutral-400 mb-1">Salinan</label><input type="number" value="1" class="w-full px-3 py-2 border rounded-xl font-bold"></div>
                            <div><label class="block text-neutral-400 mb-1">Skala</label><input type="text" value="100%" class="w-full px-3 py-2 border rounded-xl font-bold"></div>
                        </div>

                        <a id="btn-main-print" href="{{ route('admin.print.receipt_80') }}" target="_blank" class="w-full py-3 rounded-xl bg-revRed hover:bg-revRedHover text-white font-bold text-xs shadow-xs transition block text-center">
                            Cetak Struk 80 mm
                        </a>
                    </div>

                    <!-- Packing Slip A4 Box -->
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Packing Slip A4</h2>
                        <p class="text-xs text-neutral-500 leading-relaxed">Memuat kode unit, aksesori, kondisi awal, waktu kembali dan kolom tanda tangan penyewa serta petugas.</p>
                        <a href="{{ route('admin.print.packing_slip') }}" target="_blank" class="px-5 py-2 rounded-full border border-neutral-300 text-xs font-bold text-neutral-800 hover:bg-neutral-50 inline-block">
                            Cetak Packing Slip A4
                        </a>
                    </div>
                </div>

                <!-- Right: Visual Receipt Preview (7 cols) -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-revBorder p-6 sm:p-8 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                        <h2 id="print-preview-title" class="text-sm font-bold text-neutral-900 font-heading">Pratinjau struk 80 mm</h2>
                        <span class="text-xs text-neutral-400">1 salinan</span>
                    </div>

                    <!-- Receipt Paper Frame (Figma Frame 173:2050 Style) -->
                    <div id="print-receipt-wrapper" class="bg-neutral-100 p-6 sm:p-10 rounded-2xl flex justify-center">
                        <div id="print-receipt-paper" class="w-full max-w-[340px] bg-white p-6 shadow-md rounded border border-neutral-200 font-mono text-[11px] leading-relaxed text-neutral-900 space-y-3 transition-all">
                            <div class="text-center space-y-0.5">
                                <p class="text-base font-black tracking-wide font-heading">REVPICTURES</p>
                                <p class="text-[10px] text-neutral-500">RENTAL MULTIMEDIA</p>
                                <p class="text-[10px] text-neutral-500">Jl. Sei Belutu, Medan</p>
                                <p class="font-bold text-xs pt-1">STRUK PEMBAYARAN</p>
                            </div>

                            <div class="border-t border-b border-dashed border-neutral-300 py-2 space-y-0.5 text-[10px]">
                                <p><strong>#RP-1056</strong></p>
                                <p>20 Nov 2026 &bull; 10.04 WIB</p>
                                <p>Kasir: Dina &bull; Booking Website</p>
                            </div>

                            <div class="space-y-1 text-[11px]">
                                <p>Penyewa: <strong>Nabila Putri</strong></p>
                                <p>Sony A6400 + kit 16–50 mm</p>
                                <p class="text-neutral-500">Unit: CAM-A6400-01</p>
                                <p class="text-[10px]">20 Nov 10.00 &ndash; 22 Nov 10.00 WIB</p>
                                <p class="text-[10px]">Rp250.000 &times; 2 hari</p>
                            </div>

                            <div class="border-t border-neutral-300 pt-2 space-y-1 text-[11px]">
                                <div class="flex justify-between"><span>Total sewa</span><span>Rp500.000</span></div>
                                <div class="flex justify-between"><span>Tunai diterima</span><span>Rp600.000</span></div>
                                <div class="flex justify-between"><span>Kembalian</span><span>Rp100.000</span></div>
                                <div class="flex justify-between font-bold"><span>Sisa tagihan</span><span>Rp0</span></div>
                            </div>

                            <div class="text-center pt-2">
                                <span class="text-base font-black tracking-wider">LUNAS</span>
                            </div>

                            <div class="text-center text-[10px] text-neutral-500 pt-2 border-t border-dashed border-neutral-300 space-y-1">
                                <p>Batas kembali: 22 Nov 2026, 10.00 WIB</p>
                                <p>Denda/jam: 10% tarif sewa per 24 jam.</p>
                                <p class="pt-1">Simpan struk ini sebagai bukti bayar.<br>Terima kasih telah menyewa.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 8. USULAN BLACKLIST (Frame 173:1332)       -->
        <!-- ========================================== -->
        <section id="tab-blacklist_proposal" class="admin-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pengusulan blacklist pelanggan</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Ajukan sanksi dengan dasar transaksi dan bukti. Keputusan akhir ada pada Owner.</p>
            </div>

            <!-- Warning Notice Banner -->
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <span class="font-bold">Kasir hanya mengajukan, bukan menyetujui blacklist.</span> Pengajuan baru berstatus Pending. Pembatasan penyewaan baru berlaku setelah disetujui Owner.
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Form Pengajuan Baru (8 cols) -->
                <div class="lg:col-span-8 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Pengajuan baru</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Draf &bull; Belum dikirim</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Pesanan terkait *</label>
                            <input type="text" value="#RP-1040" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 font-mono text-xs font-bold text-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Nama pelanggan *</label>
                            <input type="text" value="Rizky Akbar" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs font-bold text-neutral-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-neutral-600 mb-1">Alasan pengajuan *</label>
                        <select class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                            <option selected>Terlambat berhari-hari</option>
                            <option>Pelanggan kabur / tidak dapat dihubungi</option>
                            <option>Tidak membayar denda / klaim kerusakan</option>
                            <option>Identitas jaminan bermasalah</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs text-neutral-600 mb-1">Kronologi & upaya penagihan *</label>
                        <textarea rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900 leading-relaxed">Unit belum kembali sejak 17 Nov pukul 12.00. Tiga kali dihubungi pada 18–20 Nov tanpa respons. Denda keterlambatan belum dibayar.</textarea>
                    </div>

                    <div class="space-y-2 text-xs">
                        <p class="font-bold text-neutral-800">Bukti pendukung</p>
                        <p class="text-neutral-500 text-[11px]">&check; Referensi transaksi & batas pengembalian #RP-1040</p>
                        <p class="text-neutral-500 text-[11px]">&check; Catatan kontak pelanggan 18–20 November</p>
                        <button type="button" class="px-4 py-1.5 rounded-full border border-neutral-300 text-xs font-semibold hover:bg-neutral-50">+ Tambah bukti pendukung</button>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-neutral-600 cursor-pointer pt-2">
                        <input type="checkbox" checked class="rounded text-revRed focus:ring-revRed">
                        <span>Saya memastikan kronologi dan bukti sesuai kejadian di toko.</span>
                    </label>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-neutral-100">
                        <button type="button" class="px-5 py-2.5 rounded-full border border-neutral-300 text-neutral-800 text-xs font-bold hover:bg-neutral-50">Simpan draf</button>
                        <button type="button" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs">Ajukan Blacklist</button>
                    </div>
                </div>

                <!-- Right: Ringkasan Kasus (4 cols) -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Ringkasan kasus</h2>
                    <div>
                        <p class="text-base font-black text-neutral-900">Rizky Akbar</p>
                        <p class="text-xs text-neutral-400 font-mono">Sony A6400 &bull; CAM-A6400-04</p>
                    </div>

                    <div class="space-y-1 text-xs text-neutral-600 border-t border-neutral-100 pt-3">
                        <p><span class="text-neutral-400">Batas kembali:</span> 17 Nov 2026 &bull; 12.00 WIB</p>
                        <p><span class="text-neutral-400">Diperiksa pada:</span> 20 Nov 2026 &bull; 12.00 WIB</p>
                        <p class="font-bold text-revRed">Keterlambatan: 72 jam &bull; 3 hari</p>
                        <p class="font-bold text-neutral-900">Status unit: Belum dikembalikan</p>
                    </div>

                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-revRed">DENDA BELUM DIBAYAR</p>
                        <p class="text-2xl font-black text-revRed font-heading">Rp1.800.000</p>
                        <p class="text-[10px] text-neutral-500">72 jam &times; Rp25.000/jam &bull; Tarif dasar: Rp250.000 / 24 jam</p>
                    </div>

                    <div class="text-[11px] text-neutral-400 pt-1 space-y-0.5">
                        <p>Pengaju: Dina / Kasir</p>
                        <p>Penerima keputusan: Owner REV PICTURE</p>
                    </div>
                </div>
            </div>

            <!-- Riwayat Pengajuan Toko Table -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Riwayat pengajuan toko</h2>
                    <span class="text-xs text-neutral-400">3 Pending &bull; 1 Approved &bull; 1 Rejected</span>
                </div>
                <table class="w-full text-left text-xs">
                    <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                        <tr>
                            <th class="py-3 px-5 font-mono">Pengajuan</th>
                            <th class="py-3 px-5">Pelanggan</th>
                            <th class="py-3 px-5">Alasan</th>
                            <th class="py-3 px-5">Diajukan</th>
                            <th class="py-3 px-5">Status</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr>
                            <td class="py-3.5 px-5 font-bold font-mono text-neutral-700">#BL-0021</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900">Aditya Saputra <span class="text-neutral-400 font-normal">#RP-1038</span></td>
                            <td class="py-3.5 px-5 text-neutral-600">Kerusakan alat; klaim belum lunas</td>
                            <td class="py-3.5 px-5 text-neutral-500">20 Nov, 09.15</td>
                            <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span></td>
                            <td class="py-3.5 px-5 text-right text-revRed font-semibold cursor-pointer">Lihat detail</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 px-5 font-bold font-mono text-neutral-700">#BL-0018</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900">Yoga Pranata <span class="text-neutral-400 font-normal">#RP-1022</span></td>
                            <td class="py-3.5 px-5 text-neutral-600">Unit belum kembali setelah tenggat</td>
                            <td class="py-3.5 px-5 text-neutral-500">17 Nov, 14.10</td>
                            <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Approved</span></td>
                            <td class="py-3.5 px-5 text-right text-neutral-600 font-semibold cursor-pointer">Lihat keputusan</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 9. PAKET BUNDLING & AGENDA                 -->
        <!-- ========================================== -->
        <section id="tab-packages" class="admin-tab-pane space-y-6 hidden">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h2 class="text-lg font-bold text-revText font-heading">Perakitan & Manajemen Paket Bundling Multi-Alat</h2>
                    <p class="text-xs text-neutral-500">Kalkulasi ketersediaan stok riil ditarik dari View <code class="bg-neutral-100 text-revRed px-1.5 py-0.5 rounded text-[11px]">v_package_stock_availability</code></p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <h3 class="text-sm font-bold text-neutral-900 mb-4 flex items-center gap-2"><span>➕</span> Buat Paket Bundling Baru</h3>
                <form action="{{ route('admin.packages.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Nama Paket Bundling</label>
                            <input type="text" name="name" required placeholder="Contoh: PAKET SONY FX3 CINEMA KIT" class="w-full text-xs rounded-xl border-revBorder py-2 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Kategori</label>
                            <select name="category_id" required class="w-full text-xs rounded-xl border-revBorder py-2 px-3 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Deskripsi Paket</label>
                        <textarea name="description" rows="2" required placeholder="Rincian kelebihan paket..." class="w-full text-xs rounded-xl border-revBorder py-2 px-3"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-xs font-semibold text-neutral-700 mb-1">Tarif 8 Jam (Rp)</label><input type="number" name="price_8h" required min="0" step="5000" class="w-full text-xs rounded-xl border-revBorder py-2 px-3"></div>
                        <div><label class="block text-xs font-semibold text-neutral-700 mb-1">Tarif 24 Jam (Rp)</label><input type="number" name="price_24h" required min="0" step="5000" class="w-full text-xs rounded-xl border-revBorder py-2 px-3"></div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs">Simpan Paket Bundling</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 10. AGENDA OPERASIONAL HARIAN RINCI        -->
        <!-- ========================================== -->
        <section id="tab-schedule" class="admin-tab-pane space-y-6 hidden">
            @php
                $pickupTodayCount = $dailySchedule->filter(fn($s) => str_contains($s->schedule_type, 'PICKUP'))->count();
                $returnTodayCount = $dailySchedule->filter(fn($s) => str_contains($s->schedule_type, 'RETURN'))->count();
            @endphp

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Agenda Operasional Kasir (Hari Ini)</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Rincian jadwal keluar-masuk unit peralatan pada hari ini ({{ now()->format('d M Y') }}) beserta ringkasan log aktivitas terbaru.</p>
                </div>
                <button type="button" onclick="switchAdminTab('logs')" class="px-4 py-2 rounded-full bg-neutral-900 hover:bg-revRed text-white text-xs font-bold transition cursor-pointer self-start sm:self-auto">
                    Buka Log Aktivitas Lengkap &rarr;
                </button>
            </div>

            <!-- KPI Ringkas Agenda Hari Ini -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total Unit Terjadwal Hari Ini</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">{{ count($dailySchedule) }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Akumulasi jadwal ambil &amp; kembali</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Jadwal Pengambilan (Pickup)</p>
                    <p class="text-3xl font-extrabold text-emerald-700 font-heading mt-1">{{ $pickupTodayCount }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Unit terjadwal diambil pelanggan hari ini</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Jadwal Pengembalian (Return)</p>
                    <p class="text-3xl font-extrabold text-sky-700 font-heading mt-1">{{ $returnTodayCount }}</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Unit jatuh tempo kembali hari ini</p>
                </div>
            </div>

            <!-- Tabel Rincian Agenda Harian per Unit -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <div class="pb-4 border-b border-neutral-100 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-revText font-heading">Rincian Jadwal Serah Terima &amp; Pengembalian Hari Ini</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Menampilkan setiap unit fisik yang dijadwalkan keluar atau kembali di kasir hari ini.</p>
                    </div>
                </div>

                @if($dailySchedule->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Tidak ada jadwal pengambilan maupun pengembalian unit pada tanggal hari ini ({{ now()->format('d M Y') }}).
                    </div>
                @else
                    <div class="overflow-x-auto mt-4">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">Jam</th>
                                    <th class="py-3 px-3">Jenis Agenda</th>
                                    <th class="py-3 px-3">No. Booking</th>
                                    <th class="py-3 px-3">Pelanggan &amp; Kontak</th>
                                    <th class="py-3 px-3">Nama Alat &amp; Kode Unit</th>
                                    <th class="py-3 px-3 text-center">Pembayaran</th>
                                    <th class="py-3 px-3 text-center">Status Sewa</th>
                                    <th class="py-3 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($dailySchedule as $ag)
                                    @php
                                        $isPickup = str_contains($ag->schedule_type, 'PICKUP');
                                        $opStatusLabel = match($ag->operational_status) {
                                            'pending_payment' => ['Menunggu DP', 'bg-amber-100 text-amber-800'],
                                            'confirmed' => ['Siap Diambil', 'bg-amber-100 text-amber-800'],
                                            'active_rented' => ['Sedang Disewa', 'bg-sky-100 text-sky-800'],
                                            'completed' => ['Selesai Kembali', 'bg-emerald-100 text-emerald-800'],
                                            default => [strtoupper($ag->operational_status), 'bg-neutral-100 text-neutral-700'],
                                        };
                                    @endphp
                                    <tr class="hover:bg-neutral-50/80 transition">
                                        <td class="py-3 px-3 font-mono font-bold text-neutral-900 whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($ag->scheduled_time)->format('H:i') }} WIB
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            @if($isPickup)
                                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-extrabold">
                                                    &uarr; PENGAMBILAN ALAT
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-extrabold">
                                                    &darr; PENGEMBALIAN ALAT
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 font-mono font-bold text-revText whitespace-nowrap">{{ $ag->order_code }}</td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-neutral-900">{{ $ag->customer_name }}</div>
                                            <div class="text-[11px] font-mono text-neutral-500">{{ $ag->phone_whatsapp }}</div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="font-semibold text-neutral-900">{{ $ag->product_name }}</div>
                                            @if($ag->unit_code)
                                                <span class="inline-block mt-0.5 px-2 py-0.2 rounded bg-neutral-900 text-white font-mono text-[10px] font-bold">
                                                    {{ $ag->unit_code }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ in_array($ag->payment_status, ['paid', 'fully_paid'], true) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ in_array($ag->payment_status, ['paid', 'fully_paid'], true) ? 'LUNAS 100%' : strtoupper($ag->payment_status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $opStatusLabel[1] }}">
                                                {{ $opStatusLabel[0] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            @if(in_array($ag->operational_status, ['active_rented', 'partial_return'], true))
                                                <a href="{{ route('admin.returns.show', $ag->order_code) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-revRed hover:bg-revRedHover text-white text-[11px] font-bold transition">
                                                    <span>Proses Kembali &rarr;</span>
                                                </a>
                                            @else
                                                <a href="{{ route('orders.show', $ag->order_code) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-neutral-300 hover:bg-neutral-50 text-neutral-800 text-[11px] font-bold transition">
                                                    <span>Detail Booking &rarr;</span>
                                                </a>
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
        <!-- 11. LOG AKTIVITAS & AUDIT OPERASIONAL RINCI -->
        <!-- ========================================== -->
        <section id="tab-logs" class="admin-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Log Aktivitas &amp; Riwayat Sistem</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Catatan audit otomatis secara rinci untuk setiap transaksi pembayaran, perubahan status sewa, serah terima, pengembalian, serta perubahan kondisi fisik unit.</p>
            </div>

            <!-- Filter & Pencarian Log -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-neutral-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-extrabold text-revText font-heading">Daftar Log Aktivitas Transaksi &amp; Sewa</h2>
                        <span id="admin-logs-visible-count" class="px-2.5 py-0.5 rounded-full bg-neutral-100 text-neutral-700 text-xs font-bold">{{ count($activityLogs) }} aktivitas</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="text"
                            id="admin-log-search"
                            oninput="filterAdminActivityLogs()"
                            placeholder="Cari kode booking, aktor, status..."
                            class="px-3.5 py-2 rounded-xl border border-neutral-200 text-xs w-56 focus:border-revRed focus:ring-revRed"
                        >
                        <select id="admin-log-table-filter" onchange="filterAdminActivityLogs()" class="px-3 py-2 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-700">
                            <option value="">Semua Kategori Log</option>
                            <option value="financial_transactions">Pembayaran &amp; Kas Masuk</option>
                            <option value="rentals">Perubahan Status Sewa &amp; Retur</option>
                            <option value="product_units">Kondisi Fisik Unit Alat</option>
                        </select>
                    </div>
                </div>

                @if($activityLogs->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Belum ada catatan log aktivitas pada database.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">Waktu Kejadian</th>
                                    <th class="py-3 px-3">Kategori &amp; Aksi</th>
                                    <th class="py-3 px-3">Pelaksana (Aktor)</th>
                                    <th class="py-3 px-3">Deskripsi Rinci</th>
                                    <th class="py-3 px-3">Perubahan Data (Sebelum &rarr; Sesudah)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($activityLogs as $log)
                                    @php
                                        $oldArr = $log->old_data ? json_decode($log->old_data, true) : null;
                                        $newArr = $log->new_data ? json_decode($log->new_data, true) : null;
                                        $catBadge = match($log->table_name) {
                                            'financial_transactions' => ['TRANSAKSI KAS', 'bg-emerald-100 text-emerald-800'],
                                            'rentals' => ['STATUS SEWA', 'bg-sky-100 text-sky-800'],
                                            'product_units' => ['KONDISI UNIT', 'bg-amber-100 text-amber-800'],
                                            default => [strtoupper($log->table_name), 'bg-neutral-100 text-neutral-700'],
                                        };
                                        $searchBlob = strtolower(($log->description ?? '') . ' ' . ($log->actor_name ?? 'sistem') . ' ' . ($log->table_name ?? '') . ' ' . ($log->old_data ?? '') . ' ' . ($log->new_data ?? ''));
                                    @endphp
                                    <tr class="admin-log-row hover:bg-neutral-50/80 transition align-top" data-table="{{ $log->table_name }}" data-search="{{ $searchBlob }}">
                                        <td class="py-3.5 px-3 whitespace-nowrap font-mono text-[11px] text-neutral-700">
                                            <div class="font-bold text-neutral-900">{{ \Carbon\Carbon::parse($log->created_at)->format('d M Y') }}</div>
                                            <div class="text-neutral-500">{{ \Carbon\Carbon::parse($log->created_at)->format('H:i:s') }} WIB</div>
                                        </td>
                                        <td class="py-3.5 px-3 whitespace-nowrap">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $catBadge[1] }}">
                                                {{ $catBadge[0] }}
                                            </span>
                                            <div class="text-[10px] font-mono text-neutral-400 mt-1">{{ $log->action }} #{{ $log->record_id }}</div>
                                        </td>
                                        <td class="py-3.5 px-3 whitespace-nowrap">
                                            @if($log->actor_name)
                                                <div class="font-bold text-neutral-900">{{ $log->actor_name }}</div>
                                                <span class="px-1.5 py-0.2 rounded bg-neutral-100 text-neutral-600 text-[10px] uppercase font-bold">{{ $log->actor_role }}</span>
                                            @else
                                                <div class="font-semibold text-neutral-600">Sistem Otomatis</div>
                                                <span class="px-1.5 py-0.2 rounded bg-neutral-100 text-neutral-500 text-[10px] font-mono">DB Trigger</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3 text-neutral-800 font-medium leading-relaxed max-w-md">
                                            {{ $log->description }}
                                        </td>
                                        <td class="py-3.5 px-3 text-[11px] space-y-1 min-w-[230px]">
                                            @if($log->table_name === 'rentals' && is_array($newArr))
                                                <div class="flex items-center gap-1.5 flex-wrap font-mono">
                                                    <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-600">{{ $oldArr['status'] ?? '-' }}</span>
                                                    <span class="text-neutral-400">&rarr;</span>
                                                    <span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-bold">{{ $newArr['status'] ?? '-' }}</span>
                                                </div>
                                                @if(isset($newArr['late_fee']) && (float) $newArr['late_fee'] > 0)
                                                    <div class="text-revRed font-bold">Denda Terlambat: Rp {{ number_format((float) $newArr['late_fee'], 0, ',', '.') }}</div>
                                                @endif
                                                @if(!empty($newArr['returned_at']))
                                                    <div class="text-emerald-700 text-[10px]">Waktu Kembali: {{ \Carbon\Carbon::parse($newArr['returned_at'])->format('d M Y H:i') }}</div>
                                                @endif
                                            @elseif($log->table_name === 'financial_transactions' && is_array($newArr))
                                                <div class="font-extrabold text-emerald-700">
                                                    + Rp {{ number_format((float) ($newArr['amount'] ?? 0), 0, ',', '.') }}
                                                </div>
                                                <div class="text-[10px] font-mono text-neutral-500">
                                                    Kategori: {{ $newArr['category'] ?? '-' }} ({{ strtoupper($newArr['type'] ?? 'income') }})
                                                </div>
                                            @elseif($log->table_name === 'product_units' && is_array($newArr))
                                                <div class="flex items-center gap-1.5 flex-wrap font-mono">
                                                    <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-700">{{ $oldArr['old_condition'] ?? '-' }}</span>
                                                    <span class="text-neutral-400">&rarr;</span>
                                                    <span class="px-2 py-0.5 rounded {{ ($newArr['new_condition'] ?? '') === 'damaged' ? 'bg-rose-100 text-revRed' : 'bg-emerald-100 text-emerald-800' }} font-bold">
                                                        {{ $newArr['new_condition'] ?? '-' }}
                                                    </span>
                                                </div>
                                            @else
                                                <span class="text-neutral-400 font-mono text-[10px]">{{ Str::limit($log->new_data ?? '-', 80) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Riwayat Perubahan Kondisi Fisik Unit (Inventory Logs) -->
            @if($inventoryLogs->isNotEmpty())
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold text-revText font-heading">Log Perubahan Kondisi Fisik Unit Alat</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Riwayat perpindahan status fisik unit (mis. dari <em>Available</em> menjadi <em>Damaged / Maintenance</em> saat pengembalian).</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-2.5 px-3">Waktu</th>
                                    <th class="py-2.5 px-3">Alat &amp; Kode Unit</th>
                                    <th class="py-2.5 px-3">Perubahan Kondisi</th>
                                    <th class="py-2.5 px-3">Pelaksana</th>
                                    <th class="py-2.5 px-3">Catatan Pemeriksaan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($inventoryLogs as $ilog)
                                    <tr class="hover:bg-neutral-50/70 transition">
                                        <td class="py-2.5 px-3 font-mono text-[11px] text-neutral-600 whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($ilog->created_at)->format('d M Y, H:i') }} WIB
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-bold text-neutral-900">{{ $ilog->product_name }}</div>
                                            <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-neutral-900 text-white font-bold">{{ $ilog->unit_code }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-[11px] whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-700">{{ $ilog->old_status }}</span>
                                            &rarr;
                                            <span class="px-2 py-0.5 rounded font-bold {{ $ilog->new_status === 'damaged' ? 'bg-rose-100 text-revRed' : 'bg-emerald-100 text-emerald-800' }}">{{ $ilog->new_status }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 font-semibold text-neutral-800">{{ $ilog->actor_name ?? 'Sistem' }}</td>
                                        <td class="py-2.5 px-3 text-neutral-600">{{ $ilog->action_note }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    </main>
</div>

<script>
    function switchAdminTab(tabName) {
        document.querySelectorAll('.admin-tab-pane').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.admin-nav-btn').forEach(b => {
            b.classList.remove('bg-red-50', 'text-revRed', 'font-bold');
            b.classList.add('text-neutral-700', 'font-semibold');
        });

        const targetPane = document.getElementById('tab-' + tabName);
        if (targetPane) {
            targetPane.classList.remove('hidden');
        }

        const targetBtn = document.getElementById('nav-btn-' + tabName);
        if (targetBtn) {
            targetBtn.classList.remove('text-neutral-700', 'font-semibold');
            targetBtn.classList.add('bg-red-50', 'text-revRed', 'font-bold');
        }
    }

    let currentQty = 1;
    let currentAdjType = 'add';
    let selectedAdjBaseTotal = {{ $firstItemTotal ?? 0 }};
    let selectedAdjBaseAvail = {{ $firstItemTotal ?? 0 }};

    function syncAdjustPreview() {
        const qtyInput = document.getElementById('adj-qty');
        currentQty = Math.max(1, parseInt(qtyInput?.value || '1', 10));
        const delta = currentAdjType === 'add' ? currentQty : -currentQty;
        const nextTotal = Math.max(0, selectedAdjBaseTotal + delta);
        const nextAvail = Math.max(0, selectedAdjBaseAvail + delta);

        const prevTotalEl = document.getElementById('adj-preview-total');
        const prevAvailEl = document.getElementById('adj-preview-avail');
        if (prevTotalEl) {
            prevTotalEl.innerHTML = `${selectedAdjBaseTotal} &rarr; <strong class="text-neutral-900 font-extrabold">${nextTotal}</strong>`;
        }
        if (prevAvailEl) {
            prevAvailEl.innerHTML = `${selectedAdjBaseAvail} &rarr; <strong class="text-revRed font-black">${nextAvail}</strong>`;
        }
    }

    function selectStockProductForAdjust(name, sku, cat, total, avail, rented, maint) {
        selectedAdjBaseTotal = total;
        selectedAdjBaseAvail = avail;
        document.getElementById('adj-product-name').innerText = name;
        document.getElementById('adj-product-meta').innerHTML = `${sku} &bull; ${cat}`;
        document.getElementById('adj-cur-total').innerText = total;
        document.getElementById('adj-cur-avail').innerText = avail;
        document.getElementById('adj-cur-rented').innerText = rented;
        document.getElementById('adj-cur-maint').innerText = `Perawatan ${maint} unit`;
        syncAdjustPreview();
        document.getElementById('stock-adjust-drawer')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function filterAdminOrdersTable() {
        const q = (document.getElementById('admin-order-search')?.value || '').trim().toLowerCase();
        const pay = (document.getElementById('admin-order-pay-filter')?.value || '').toLowerCase();
        let visible = 0;

        document.querySelectorAll('.admin-order-row').forEach(row => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchPay = !pay || (row.dataset.pay || '') === pay;
            const show = matchQ && matchPay;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        const countEl = document.getElementById('admin-orders-visible-count');
        if (countEl) countEl.innerText = `${visible} pesanan`;
    }

    function filterAdminStockTable() {
        const q = (document.getElementById('stock-search-input')?.value || '').trim().toLowerCase();
        const cat = (document.getElementById('stock-category-filter')?.value || '').toLowerCase();
        const tier = (document.getElementById('stock-status-filter')?.value || '').toLowerCase();
        let visible = 0;

        document.querySelectorAll('.admin-stock-row').forEach(row => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchCat = !cat || (row.dataset.parentCat || '') === cat;
            const matchTier = !tier || (row.dataset.stockTier || '') === tier;
            const show = matchQ && matchCat && matchTier;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        const countEl = document.getElementById('stock-visible-count');
        if (countEl) countEl.innerText = `${visible} produk`;
    }

    function changeQty(delta) {
        currentQty = Math.max(1, currentQty + delta);
        document.getElementById('adj-qty').value = currentQty;
        syncAdjustPreview();
    }

    function setAdjustType(type) {
        currentAdjType = type;
        const btnAdd = document.getElementById('btn-adj-add');
        const btnSub = document.getElementById('btn-adj-sub');
        if (type === 'add') {
            btnAdd.className = 'py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs';
            btnSub.className = 'py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center';
        } else {
            btnSub.className = 'py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs';
            btnAdd.className = 'py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center';
        }
        syncAdjustPreview();
    }

    function updatePrintDoc(type) {
        const btn = document.getElementById('btn-main-print');
        const previewTitle = document.getElementById('print-preview-title');
        const previewPaper = document.getElementById('print-receipt-paper');

        if (type === '58') {
            btn.innerText = 'Cetak Struk 58 mm';
            btn.href = "{{ route('admin.print.receipt_58') }}";
            previewTitle.innerText = 'Pratinjau struk 58 mm';
            if (previewPaper) previewPaper.style.maxWidth = '240px';
        } else if (type === '80') {
            btn.innerText = 'Cetak Struk 80 mm';
            btn.href = "{{ route('admin.print.receipt_80') }}";
            previewTitle.innerText = 'Pratinjau struk 80 mm';
            if (previewPaper) previewPaper.style.maxWidth = '340px';
        } else if (type === 'a4') {
            btn.innerText = 'Cetak Packing Slip A4';
            btn.href = "{{ route('admin.print.packing_slip') }}";
            previewTitle.innerText = 'Pratinjau Packing Slip A4';
        }
    }

    function filterAdminActivityLogs() {
        const q = (document.getElementById('admin-log-search')?.value || '').trim().toLowerCase();
        const tbl = (document.getElementById('admin-log-table-filter')?.value || '').trim();
        let visible = 0;

        document.querySelectorAll('.admin-log-row').forEach(row => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchTbl = !tbl || (row.dataset.table || '') === tbl;
            const show = matchQ && matchTbl;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        const countEl = document.getElementById('admin-logs-visible-count');
        if (countEl) countEl.innerText = `${visible} aktivitas`;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const requestedTab = new URLSearchParams(window.location.search).get('tab');
        if (requestedTab) {
            switchAdminTab(requestedTab);
        }
    });
</script>
@endsection
