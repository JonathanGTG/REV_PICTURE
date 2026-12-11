@extends('layouts.app')

@section('title', 'Admin Panel — REVPICTURES')

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 w-full flex flex-col md:flex-row gap-6 lg:gap-8 items-start">
    <!-- Left Sidebar (Figma Desktop - Admin Frames 117:2, 117:30, 173:1117 s/d 173:1332) -->
    <aside class="w-full md:w-56 lg:w-60 shrink-0 md:sticky md:top-20 md:max-h-[calc(100vh-5rem)] md:overflow-y-auto md:overscroll-contain space-y-6 rounded-2xl bg-revRed p-4 shadow-lg shadow-revRed/15">
        <div>
            <p class="text-[11px] font-bold text-white/75 uppercase tracking-wider mb-2.5 px-2">KELOLA RENTAL</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('orders')" id="nav-btn-orders" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition text-left cursor-pointer bg-white text-revRed shadow-sm">
                    <span>Pesanan</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('stock')" id="nav-btn-stock" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Stok produk</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div>
            <p class="text-[11px] font-bold text-white/75 uppercase tracking-wider mb-2.5 px-2">OPERASIONAL TOKO</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('settlements')" id="nav-btn-settlements" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Tagihan pelunasan</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">{{ count($pendingSettlements) }}</span>
                    </span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('return')" id="nav-btn-return" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Pengembalian</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">{{ count($pendingReturns) }}</span>
                    </span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('print')" id="nav-btn-print" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Pusat cetak</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('blacklist_proposal')" id="nav-btn-blacklist_proposal" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Usulan blacklist</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <div>
            <p class="text-[11px] font-bold text-white/75 uppercase tracking-wider mb-2.5 px-2">DATABASE & LOG</p>
            <nav class="space-y-1">
                <button type="button" onclick="switchAdminTab('packages')" id="nav-btn-packages" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Paket Bundling ({{ count($packageDetails) }})</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('schedule')" id="nav-btn-schedule" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Agenda Harian ({{ count($dailySchedule) }})</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchAdminTab('logs')" id="nav-btn-logs" class="admin-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-white/90 hover:text-white hover:bg-white/10 transition text-left cursor-pointer">
                    <span>Log Aktivitas ({{ count($activityLogs) }})</span>
                    <span class="text-current text-xs opacity-60">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <!-- Info Card (Figma Style) -->
        <div class="p-4 rounded-2xl bg-white/10 border border-white/20 text-xs">
            <p class="font-bold text-white">Cek sebelum serah</p>
            <p class="text-white/75 text-[11px] mt-1 leading-relaxed">Lunas, 4 dokumen asli, uji fungsi dan foto pelanggan wajib lengkap.</p>
        </div>

        <!-- Logout Action -->
        <form action="{{ route('logout') }}" method="POST" class="border-t border-white/20 pt-4">
            @csrf
            <button type="submit" class="w-full rounded-xl px-3.5 py-2.5 text-left text-xs font-bold text-white/90 hover:bg-white/10 hover:text-white transition cursor-pointer flex items-center gap-1.5">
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
                <div class="flex shrink-0 items-center gap-2">
                    <span class="whitespace-nowrap px-3.5 py-1.5 rounded-full bg-neutral-900 text-white text-[11px] font-bold">Khusus Booking Website</span>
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
                            <option value="forfeited">DP Hangus (No-Show)</option>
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
                                            @if($ord->payment_status === 'forfeited')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">DP Hangus</span>
                                            @elseif($isPaidFull)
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
                                            @elseif($ord->rental_status === 'no_show')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">No-Show (DP Hangus)</span>
                                            @elseif($ord->rental_status === 'cancelled')
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">Dibatalkan</span>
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
                $stockGroupedByCategory = $stockProducts->groupBy(fn($p) => $p->category?->parent?->name ?? $p->category?->name ?? 'Lainnya');
                $parentCatOptions = $stockGroupedByCategory->keys()->values();
            @endphp

            <!-- Warning Notice Banner -->
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-amber-950">{{ $singleUnitProductsCount }} produk stok tunggal (1 unit)</span>
                    <span class="text-amber-800">Periksa jadwal ketersediaan sebelum menerima pemesanan ganda di tanggal yang sama.</span>
                </div>
                <button type="button" onclick="document.getElementById('stock-status-filter').value='single'; filterAdminStockTable();" class="font-bold text-amber-900 hover:underline text-left cursor-pointer">Filter stok 1 unit &rarr;</button>
            </div>

            <!-- Filter Bar & Navigasi Cepat Kategori (Gaya Katalog) -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs p-4 sm:p-5 space-y-4">
                <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 text-xs">
                    <div class="flex-1 max-w-md relative">
                        <input type="text" id="stock-search-input" oninput="filterAdminStockTable()" placeholder="Cari nama produk, merek, sub-kategori, atau kode unit..." class="w-full pl-4 pr-4 py-2.5 rounded-xl border border-neutral-200 text-xs placeholder-neutral-400 focus:outline-none focus:border-revRed">
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <select id="stock-category-filter" onchange="selectStockCategoryPill(this.value)" class="px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-700 font-semibold">
                            <option value="">Semua kategori ({{ $stockProducts->count() }})</option>
                            @foreach($stockGroupedByCategory as $catName => $catItems)
                                <option value="{{ strtolower($catName) }}">{{ $catName }} ({{ $catItems->count() }})</option>
                            @endforeach
                        </select>
                        <select id="stock-status-filter" onchange="filterAdminStockTable()" class="px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-700 font-semibold">
                            <option value="">Semua status stok</option>
                            <option value="available">Tersedia (&ge; 2 unit)</option>
                            <option value="single">Stok tunggal (&le; 1 unit)</option>
                            <option value="rented">Sedang disewa (&gt; 0 unit)</option>
                            <option value="maintenance">Dalam perawatan / rusak</option>
                            <option value="empty">Habis disewa (0 ready)</option>
                        </select>
                        <button type="button" onclick="resetAdminStockFilters()" class="px-3 py-2 rounded-xl border border-neutral-200 hover:border-revRed text-neutral-600 hover:text-revRed text-xs font-bold transition cursor-pointer">
                            Reset
                        </button>
                        <span id="stock-visible-count" class="px-3 py-1.5 rounded-full bg-neutral-100 text-neutral-700 font-bold text-[11px]">{{ $stockProducts->count() }} produk</span>
                    </div>
                </div>

                <!-- Pill Kategori Cepat -->
                <div class="flex items-center gap-2 overflow-x-auto pb-1 pt-1 border-t border-neutral-100">
                    <button
                        type="button"
                        data-cat-pill=""
                        onclick="selectStockCategoryPill('')"
                        class="stock-cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer bg-revRed text-white shadow-2xs"
                    >
                        Semua Kategori <span class="ml-1 opacity-80">({{ $stockProducts->count() }})</span>
                    </button>
                    @foreach($stockGroupedByCategory as $catName => $catItems)
                        <button
                            type="button"
                            data-cat-pill="{{ strtolower($catName) }}"
                            onclick="selectStockCategoryPill('{{ strtolower($catName) }}')"
                            class="stock-cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer bg-neutral-100 text-neutral-700 hover:bg-rose-50 hover:text-revRed"
                        >
                            {{ $catName }} <span class="ml-1 opacity-70">({{ $catItems->count() }})</span>
                        </button>
                    @endforeach
                </div>
            </div>

            @if(isset($damagedOrMaintUnits) && $damagedOrMaintUnits->isNotEmpty())
                <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-200 space-y-3">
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

            <!-- Katalog Stok Produk Dikelompokkan Langsung per Kategori -->
            <div id="admin-stock-catalog" class="space-y-8">
                @foreach($stockGroupedByCategory as $catName => $catProducts)
                    @php
                        $catTotalUnits = $catProducts->sum(fn($p) => $p->units->where('condition_status', '!=', 'retired')->count());
                        $catRentedUnits = $catProducts->sum(fn($p) => $p->units->whereIn('id', $rentedUnitIds ?? collect())->count());
                        $catMaintUnits = $catProducts->sum(fn($p) => $p->units->whereIn('condition_status', ['maintenance', 'damaged'])->count());
                        $catReadyUnits = $catProducts->sum(fn($p) => max(0, $p->units->where('condition_status', 'available')->count() - $p->units->whereIn('id', $rentedUnitIds ?? collect())->count()));
                        $subCatNames = $catProducts->map(fn($p) => $p->category?->name)->filter()->unique()->values();
                    @endphp
                    <div
                        class="admin-stock-category-section space-y-4"
                        data-parent-cat="{{ strtolower($catName) }}"
                    >
                        <!-- Header Kategori -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b-2 border-neutral-200">
                            <div class="flex items-center gap-3">
                                <span class="w-1.5 h-7 rounded-full bg-revRed shrink-0"></span>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 class="text-lg sm:text-xl font-black text-neutral-900 font-heading tracking-tight">{{ $catName }}</h2>
                                        <span class="cat-visible-badge px-2.5 py-0.5 rounded-full bg-neutral-100 text-neutral-700 text-[11px] font-bold">
                                            {{ $catProducts->count() }} produk
                                        </span>
                                    </div>
                                    @if($subCatNames->count() > 1)
                                        <p class="text-[11px] text-neutral-400 mt-0.5">
                                            Sub-kategori: {{ $subCatNames->implode(' • ') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Ready: {{ $catReadyUnits }}</span>
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">Disewa: {{ $catRentedUnits }}</span>
                                @if($catMaintUnits > 0)
                                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-revRed border border-rose-200">Perawatan: {{ $catMaintUnits }}</span>
                                @endif
                                <span class="px-2.5 py-1 rounded-full bg-neutral-100 text-neutral-700">Total: {{ $catTotalUnits }} unit</span>
                            </div>
                        </div>

                        <!-- Grid Kartu Produk Gaya Katalog -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                            @foreach($catProducts as $sp)
                                @php
                                    $totalUnits = $sp->units->where('condition_status', '!=', 'retired')->count();
                                    $physicalUnitCount = $sp->units->count();
                                    $rentedCount = $sp->units->whereIn('id', $rentedUnitIds ?? collect())->count();
                                    $maintCount = $sp->units->whereIn('condition_status', ['maintenance', 'damaged'])->count();
                                    $availCount = max(0, $sp->units->where('condition_status', 'available')->count() - $rentedCount);
                                    $rate8h = $sp->rates->firstWhere('rate_code', '8_hours')?->price;
                                    $rate1d = $sp->rates->firstWhere('rate_code', '1_day')?->price ?? $sp->rates->min('price') ?? 0;
                                    $sortedUnits = $sp->units->sortBy('unit_code');
                                    $firstCode = $sortedUnits->first()?->unit_code ?? '-';
                                    $lastCode = $sortedUnits->last()?->unit_code ?? '-';
                                    $skuDisplay = $totalUnits > 1 ? "{$firstCode} – {$lastCode}" : $firstCode;
                                    $allUnitCodes = $sortedUnits->pluck('unit_code')->implode(' ');
                                    $parentCat = $sp->category?->parent?->name ?? $sp->category?->name ?? 'Lainnya';
                                    $subCat = $sp->category?->name ?? '-';
                                    $adjustUnitData = $sp->units->map(fn($unit) => [
                                        'id' => $unit->id,
                                        'unit_code' => $unit->unit_code,
                                        'serial_number' => $unit->serial_number,
                                        'condition_status' => $unit->condition_status,
                                        'blocked' => ($activeAllocationUnitIds ?? collect())->contains($unit->id),
                                    ])->values()->all();
                                @endphp
                                <div
                                    class="admin-stock-card bg-white rounded-2xl border border-revBorder hover:border-neutral-400 p-3.5 flex flex-col justify-between transition duration-200 shadow-2xs hover:shadow-md group"
                                    data-search="{{ strtolower($sp->name . ' ' . $sp->brand . ' ' . $parentCat . ' ' . $subCat . ' ' . $allUnitCodes . ' ' . ($sp->description ?? '')) }}"
                                    data-parent-cat="{{ strtolower($parentCat) }}"
                                    data-stock-tier="{{ $availCount <= 1 ? 'single' : 'available' }}"
                                    data-rented="{{ $rentedCount }}"
                                    data-maint="{{ $maintCount }}"
                                    data-avail="{{ $availCount }}"
                                >
                                    <div>
                                        <!-- Gambar Produk + Badge Status & Sub-Kategori -->
                                        <div class="aspect-video rounded-xl bg-neutral-100 flex items-center justify-center relative overflow-hidden mb-3">
                                            <div class="absolute top-2 inset-x-2 z-10 flex items-center gap-2">
                                                <span class="min-w-0 flex-1 truncate px-2 py-0.5 rounded bg-revRed text-white text-[9px] font-extrabold uppercase tracking-wider shadow-xs">
                                                    {{ $subCat }}
                                                </span>
                                                @if($availCount === 0)
                                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[9px] font-extrabold shadow-xs inline-flex items-center gap-1 bg-revRed text-white">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                        Habis (0 Unit)
                                                    </span>
                                                @elseif($availCount === 1)
                                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[9px] font-extrabold shadow-xs inline-flex items-center gap-1 bg-amber-50 text-amber-800 border border-amber-300">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        Stok 1 Unit
                                                    </span>
                                                @else
                                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[9px] font-extrabold shadow-xs inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Ready ({{ $availCount }} Unit)
                                                    </span>
                                                @endif
                                            </div>
                                            <img
                                                src="{{ $sp->imageUrl(420) }}"
                                                alt="{{ $sp->name }}"
                                                loading="lazy"
                                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                            >
                                        </div>

                                        <!-- Identitas Produk -->
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10px] text-revSubtext uppercase font-bold truncate">{{ $sp->brand ?: $parentCat }}</span>
                                                <span class="text-[10px] text-neutral-400 font-mono shrink-0">{{ $skuDisplay }}</span>
                                            </div>
                                            <h3 class="text-xs sm:text-sm font-bold text-neutral-900 group-hover:text-revRed transition line-clamp-2 min-h-[2.25rem]">
                                                {{ $sp->name }}
                                            </h3>
                                        </div>

                                        <!-- Ringkasan 4 Angka Stok -->
                                        <div class="grid grid-cols-4 gap-1.5 mt-3 p-2 rounded-xl bg-neutral-50 border border-neutral-100 text-center">
                                            <div>
                                                <p class="text-[9px] text-neutral-400 font-semibold">Total</p>
                                                <p class="text-xs font-extrabold text-neutral-800">{{ $totalUnits }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[9px] text-neutral-400 font-semibold">Ready</p>
                                                <p class="text-xs font-extrabold {{ $availCount > 0 ? 'text-emerald-700' : 'text-revRed' }}">{{ $availCount }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[9px] text-neutral-400 font-semibold">Disewa</p>
                                                <p class="text-xs font-extrabold {{ $rentedCount > 0 ? 'text-indigo-700' : 'text-neutral-500' }}">{{ $rentedCount }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[9px] text-neutral-400 font-semibold">Rawat</p>
                                                <p class="text-xs font-extrabold {{ $maintCount > 0 ? 'text-revRed' : 'text-neutral-500' }}">{{ $maintCount }}</p>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Footer Tarif & Aksi Atur Stok -->
                                    <div class="pt-3 mt-3 border-t border-neutral-100 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-xs font-extrabold text-revRed block font-heading">
                                                Rp{{ number_format($rate1d, 0, ',', '.') }}
                                            </span>
                                            <span class="text-[10px] text-neutral-400">
                                                @if($rate8h)
                                                    8j: Rp{{ number_format($rate8h, 0, ',', '.') }} &bull; 1h
                                                @else
                                                    / hari
                                                @endif
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onclick="selectStockProductForAdjust({{ $sp->id }}, @js($sp->name), @js($firstCode), @js($subCat), {{ $totalUnits }}, {{ $availCount }}, {{ $rentedCount }}, {{ $maintCount }}, {{ $physicalUnitCount }}, @js($adjustUnitData))"
                                            class="px-3.5 py-1.5 rounded-full bg-neutral-900 hover:bg-revRed text-white text-[11px] font-bold transition shadow-2xs cursor-pointer"
                                        >
                                            Atur stok &rarr;
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <!-- Empty State Saat Filter Tidak Menemukan Produk -->
                <div id="admin-stock-empty-state" class="hidden bg-white rounded-2xl border border-revBorder p-10 text-center">
                    <p class="text-sm font-bold text-neutral-800">Tidak ada produk yang cocok dengan filter</p>
                    <p class="text-xs text-neutral-500 mt-1">Coba ubah kata kunci pencarian, kategori, atau status stok.</p>
                    <button type="button" onclick="resetAdminStockFilters()" class="mt-4 px-4 py-2 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold cursor-pointer transition">
                        Reset Semua Filter
                    </button>
                </div>
            </div>

            <!-- Penyesuaian Stok Modal -->
            @php
                $firstStockItem = $stockProducts->first();
                $firstItemTotal = $firstStockItem
                    ? $firstStockItem->units->where('condition_status', '!=', 'retired')->count()
                    : 0;
                $firstItemRented = $firstStockItem
                    ? $firstStockItem->units->whereIn('id', $rentedUnitIds ?? collect())->count()
                    : 0;
                $firstItemAvail = $firstStockItem
                    ? max(0, $firstStockItem->units->where('condition_status', 'available')->count() - $firstItemRented)
                    : 0;
                $firstItemMaint = $firstStockItem
                    ? $firstStockItem->units->whereIn('condition_status', ['maintenance', 'damaged'])->count()
                    : 0;
                $firstItemCode = $firstStockItem?->units->sortBy('unit_code')->first()?->unit_code ?? '-';
                $firstItemCat = $firstStockItem?->category?->name ?? '-';
                $firstItemPhysicalUnitCount = $firstStockItem?->units->count() ?? 0;
                $firstItemUnitData = $firstStockItem
                    ? $firstStockItem->units->map(fn($unit) => [
                        'id' => $unit->id,
                        'unit_code' => $unit->unit_code,
                        'serial_number' => $unit->serial_number,
                        'condition_status' => $unit->condition_status,
                        'blocked' => ($activeAllocationUnitIds ?? collect())->contains($unit->id),
                    ])->values()->all()
                    : [];
            @endphp
            <style>
                #stock-adjust-modal {
                    position: fixed;
                    inset: 0;
                    place-items: center;
                    width: 100vw;
                    height: 100vh;
                    max-width: none;
                    max-height: none;
                    margin: 0;
                    border: 0;
                    padding: 1rem;
                    background: transparent;
                }

                #stock-adjust-modal:not([open]) {
                    display: none;
                }

                #stock-adjust-modal[open] {
                    display: grid;
                }
            </style>
            <dialog id="stock-adjust-modal" aria-labelledby="stock-adjust-title" class="backdrop:bg-neutral-950/60">
                <form action="{{ route('admin.stock.adjust') }}" method="POST" id="stock-adjust-form" class="max-h-[90vh] w-full max-w-4xl space-y-6 overflow-y-auto rounded-2xl border border-neutral-200 bg-white p-5 shadow-2xl sm:p-6">
                @csrf
                <input type="hidden" name="product_id" id="adj-product-id" value="{{ $firstStockItem->id ?? '' }}">
                <input type="hidden" name="adjust_type" id="adj-type-input" value="add">

                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-neutral-100">
                    <div class="flex items-center gap-3">
                        <h2 id="stock-adjust-title" class="text-base sm:text-lg font-extrabold text-neutral-900 font-heading">Penyesuaian stok fisik</h2>
                        <span class="inline-flex items-center gap-2 rounded-full border border-neutral-200 bg-neutral-50 px-3 py-1 text-[10px] font-semibold text-neutral-500">
                            SKU <code id="adj-product-sku" class="font-mono font-bold text-neutral-800">{{ $firstItemCode }}</code>
                        </span>
                    </div>
                    <button type="button" onclick="closeStockAdjustModal()" aria-label="Tutup penyesuaian stok" class="flex h-9 w-9 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-revRed">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-4 space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-neutral-900 text-white flex items-center justify-center shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                            </div>
                            <div>
                                <p id="adj-product-name" class="text-sm font-bold text-neutral-900">{{ $firstStockItem->name ?? '-' }}</p>
                                <p id="adj-product-meta" class="text-xs text-neutral-400">{{ $firstItemCat }}</p>
                            </div>
                        </div>
                        <div class="pt-2 text-xs text-neutral-600 space-y-1">
                            <p class="font-bold text-neutral-800">Stok saat ini</p>
                            <p>Total <strong id="adj-cur-total" class="text-neutral-900">{{ $firstItemTotal }}</strong> &bull; Tersedia <strong id="adj-cur-avail" class="text-revRed">{{ $firstItemAvail }}</strong> &bull; Disewa <strong id="adj-cur-rented" class="text-neutral-900">{{ $firstItemRented }}</strong></p>
                            <p id="adj-cur-maint" class="text-neutral-400 text-[11px]">Perawatan {{ $firstItemMaint }} unit</p>
                        </div>
                    </div>

                    <div class="lg:col-span-4 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-600 mb-1.5">Jenis penyesuaian</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" id="btn-adj-add" onclick="setAdjustType('add')" class="py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs cursor-pointer">Tambah stok</button>
                                <button type="button" id="btn-adj-sub" onclick="setAdjustType('sub')" class="py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center cursor-pointer">Kurangi stok</button>
                            </div>
                        </div>

                        <div id="adj-add-mode-controls">
                            <label for="adj-add-mode" class="block text-xs font-semibold text-neutral-600 mb-1.5">Seri yang akan ditambahkan</label>
                            <select id="adj-add-mode" onchange="setAddMode(this.value)" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-900">
                                <option value="existing">Aktifkan unit existing</option>
                                <option value="new">Tambah unit fisik baru</option>
                            </select>
                            <input type="hidden" name="add_mode" id="adj-add-mode-input" value="existing">
                        </div>

                        <div id="adj-add-existing-panel" class="space-y-2">
                            <p class="text-[10px] leading-4 text-neutral-500">Pilih unit perawatan/rusak yang akan diaktifkan kembali. Bisa pilih beberapa seri sekaligus.</p>
                            <details class="rounded-xl border border-neutral-200 bg-white">
                                <summary class="cursor-pointer list-none px-3 py-2.5 text-xs font-semibold text-neutral-700">
                                    Pilih seri unit <span id="adj-add-existing-count" class="ml-1 text-[10px] text-neutral-400">0 dipilih</span>
                                </summary>
                                <div id="adj-add-existing-list" class="max-h-48 space-y-2 overflow-y-auto border-t border-neutral-100 p-2"></div>
                            </details>
                        </div>

                        <div id="adj-add-unit-panel" class="hidden space-y-3">
                            <div>
                                <label for="adj-qty" class="block text-xs font-semibold text-neutral-600 mb-1.5">Jumlah unit baru</label>
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="changeQty(-1)" class="w-9 h-9 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-bold flex items-center justify-center text-sm cursor-pointer">&minus;</button>
                                    <input type="number" name="quantity" id="adj-qty" value="1" min="1" max="50" required oninput="renderAdditionRows()" class="w-16 text-center py-1.5 border border-neutral-200 rounded-xl text-xs font-bold text-neutral-900">
                                    <button type="button" onclick="changeQty(1)" class="w-9 h-9 rounded-xl border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-bold flex items-center justify-center text-sm cursor-pointer">&plus;</button>
                                </div>
                            </div>
                            <div>
                                <p class="block text-xs font-semibold text-neutral-600 mb-1.5">Detail unit baru</p>
                                <div id="adj-add-unit-list" class="max-h-56 space-y-2 overflow-y-auto pr-1"></div>
                            </div>
                        </div>

                        <div id="adj-remove-unit-panel" class="hidden space-y-2">
                            <div>
                                <p class="block text-xs font-semibold text-neutral-600">Pilih seri unit yang akan dikurangi</p>
                                <p class="mt-1 text-[10px] leading-4 text-neutral-500">Unit tersedia atau perawatan bisa dipilih. Unit yang disewa atau dipesan akan dikunci.</p>
                            </div>
                            <details class="rounded-xl border border-neutral-200 bg-white">
                                <summary class="cursor-pointer list-none px-3 py-2.5 text-xs font-semibold text-neutral-700">
                                    Pilih seri unit <span id="adj-remove-unit-count" class="ml-1 text-[10px] text-neutral-400">0 dipilih</span>
                                </summary>
                                <div id="adj-remove-unit-list" class="max-h-48 space-y-2 overflow-y-auto border-t border-neutral-100 p-2"></div>
                            </details>
                        </div>

                        <div>
                            <label for="adj-reason" class="block text-xs font-semibold text-neutral-600 mb-1.5">Alasan penyesuaian *</label>
                            <select id="adj-reason" name="reason" required onchange="syncAdjustPreview()" class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 bg-white text-xs text-neutral-900">
                                <option value="Pembelian unit baru">Pembelian unit baru</option>
                                <option value="Penambahan dari stok lama / stock opname">Penambahan dari stok lama / stock opname</option>
                                <option value="Pengembalian dari servis eksternal">Pengembalian dari servis eksternal</option>
                            </select>
                        </div>

                        <div>
                            <label for="adj-additional-notes" class="block text-xs font-semibold text-neutral-600 mb-1.5">Catatan tambahan <span class="font-normal text-neutral-400">(opsional)</span></label>
                            <textarea id="adj-additional-notes" name="additional_notes" rows="2" maxlength="1000" placeholder="Nomor nota atau kronologi kondisi unit" class="w-full resize-y px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900 placeholder-neutral-400"></textarea>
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
                                <span id="adj-preview-avail" class="font-bold text-revRed">{{ $firstItemAvail }} &rarr; <strong class="text-revRed font-black">{{ $firstItemAvail + 1 }}</strong></span>
                            </div>
                            <div class="border-t border-neutral-200 pt-2">
                                <p class="text-neutral-600">Kode unit yang berubah</p>
                                <ul id="adj-preview-unit-codes" class="mt-1 max-h-28 space-y-1 overflow-y-auto text-[10px] font-mono text-neutral-800">
                                    <li class="text-neutral-400">Detail unit akan tampil di sini.</li>
                                </ul>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="submit" class="w-full py-2.5 px-5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition cursor-pointer">Simpan Perubahan Stok</button>
                        </div>
                    </div>
                </div>
                </form>
            </dialog>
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
                                                <span class="whitespace-nowrap px-2 py-0.5 rounded-full bg-rose-100 text-revRed text-[10px] font-bold">{{ $done->damaged_count }} Unit Rusak</span>
                                            @else
                                                <span class="whitespace-nowrap px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Semua Bagus</span>
                                            @endif
                                        </td>
                                        @php
                                            $lateFeeVal = (float) ($done->late_fee_total ?? 0);
                                            $damageFeeVal = (float) ($done->damage_fee_total ?? 0);
                                            $totalPenaltyVal = $lateFeeVal + $damageFeeVal;
                                        @endphp
                                        <td class="py-2.5 px-3 text-right">
                                            <span class="font-bold {{ $totalPenaltyVal > 0 ? 'text-revRed' : 'text-neutral-600' }}">
                                                Rp {{ number_format($totalPenaltyVal, 0, ',', '.') }}
                                            </span>
                                            @if($totalPenaltyVal > 0)
                                                <div class="text-[10px] text-neutral-500 mt-0.5 space-x-1">
                                                    @if($lateFeeVal > 0)
                                                        <span>Telat: Rp {{ number_format($lateFeeVal, 0, ',', '.') }}</span>
                                                    @endif
                                                    @if($damageFeeVal > 0)
                                                        <span>Rusak: Rp {{ number_format($damageFeeVal, 0, ',', '.') }}</span>
                                                    @endif
                                                </div>
                                            @endif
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

            @php
                $defaultPrintOrder = $ordersList->first();
                $defaultPrintCode = $defaultPrintOrder->order_code ?? '#RP-1056';
                $defaultPrintCustomer = $defaultPrintOrder->customer_name ?? 'Nabila Putri';
                $defaultPrintPayLabel = $defaultPrintOrder
                    ? (in_array($defaultPrintOrder->payment_status, ['paid', 'fully_paid'], true)
                        ? 'Pembayaran lunas 100%'
                        : ($defaultPrintOrder->payment_status === 'dp_paid'
                            ? 'DP 60% masuk'
                            : ($defaultPrintOrder->payment_status === 'forfeited' ? 'DP hangus (No-Show)' : 'Belum bayar')))
                    : 'Pembayaran tunai lunas';
                $defaultPrintDate = $defaultPrintOrder?->created_at
                    ? \Carbon\Carbon::parse($defaultPrintOrder->created_at)->format('d M Y, H:i') . ' WIB'
                    : '20 November 2026, 10.04 WIB';
            @endphp

            <!-- Order Header Strip + Selector Ganti Pesanan -->
            <div class="bg-white rounded-2xl border border-revBorder p-5 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span id="print-selected-header" class="font-bold text-base text-neutral-900 font-heading">{{ $defaultPrintCode }} &bull; {{ $defaultPrintCustomer }}</span>
                        <p id="print-selected-meta" class="text-xs text-neutral-400 mt-0.5">{{ $defaultPrintPayLabel }} &bull; {{ $defaultPrintDate }}</p>
                    </div>
                    <button type="button" onclick="togglePrintOrderPicker()" class="px-4 py-2 rounded-full border border-neutral-300 text-xs font-semibold text-neutral-700 hover:border-revRed hover:text-revRed hover:bg-rose-50/40 transition cursor-pointer">
                        Ganti pesanan
                    </button>
                </div>

                <!-- Dropdown Pencarian & Pilihan Pesanan -->
                <div id="print-order-picker" class="hidden pt-3 border-t border-neutral-100 space-y-2.5">
                    <input
                        type="text"
                        id="print-order-search"
                        oninput="filterPrintOrderList()"
                        placeholder="Ketik kode booking atau nama pelanggan..."
                        class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs placeholder-neutral-400 focus:outline-none focus:border-revRed"
                    >
                    <div id="print-order-list" class="max-h-52 overflow-y-auto divide-y divide-neutral-100 border border-neutral-200 rounded-xl bg-neutral-50/50">
                        @forelse($ordersList as $pOrd)
                            @php
                                $pOrdPayLabel = in_array($pOrd->payment_status, ['paid', 'fully_paid'], true)
                                    ? 'Lunas 100%'
                                    : ($pOrd->payment_status === 'dp_paid'
                                        ? 'DP 60% Masuk'
                                        : ($pOrd->payment_status === 'forfeited' ? 'DP Hangus' : 'Menunggu DP'));
                                $pOrdDate = $pOrd->created_at
                                    ? \Carbon\Carbon::parse($pOrd->created_at)->format('d M Y, H:i') . ' WIB'
                                    : '-';
                            @endphp
                            <button
                                type="button"
                                class="print-order-option w-full px-3.5 py-2.5 text-left hover:bg-white flex items-center justify-between gap-2 text-xs transition cursor-pointer"
                                data-search="{{ strtolower($pOrd->order_code . ' ' . $pOrd->customer_name) }}"
                                onclick="selectPrintOrder(@js($pOrd->order_code), @js($pOrd->customer_name), @js($pOrdPayLabel), @js($pOrdDate))"
                            >
                                <div>
                                    <span class="font-mono font-bold text-neutral-900">{{ $pOrd->order_code }}</span>
                                    <span class="text-neutral-500 ml-1.5">&bull; {{ $pOrd->customer_name }}</span>
                                </div>
                                <span class="text-[10px] font-bold text-neutral-500 shrink-0">{{ $pOrdPayLabel }}</span>
                            </button>
                        @empty
                            <div class="p-3 text-center text-xs text-neutral-400">Belum ada data pesanan.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Document Select & Printer settings (5 cols) -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Pilih dokumen</h2>
                        <div class="space-y-2 text-xs">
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

                        <a id="btn-main-print" href="{{ route('admin.print.receipt_80', ['order' => $defaultPrintCode]) }}" target="_blank" class="w-full py-3 rounded-xl bg-revRed hover:bg-revRedHover text-white font-bold text-xs shadow-xs transition block text-center">
                            Cetak Struk 80 mm
                        </a>
                    </div>

                    <!-- Packing Slip A4 Box -->
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Packing Slip A4</h2>
                        <p class="text-xs text-neutral-500 leading-relaxed">Memuat kode unit, aksesori, kondisi awal, waktu kembali dan kolom tanda tangan penyewa serta petugas.</p>
                        <a id="btn-packing-slip-print" href="{{ route('admin.print.packing_slip', ['order' => $defaultPrintCode]) }}" target="_blank" class="px-5 py-2 rounded-full border border-neutral-300 text-xs font-bold text-neutral-800 hover:bg-neutral-50 inline-block">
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
                                <p><strong id="print-preview-order-code">{{ $defaultPrintCode }}</strong></p>
                                <p id="print-preview-order-date">{{ $defaultPrintDate }}</p>
                                <p>Kasir: {{ auth()->user()->name ?? 'Admin' }} &bull; Booking Website</p>
                            </div>

                            <div class="space-y-1 text-[11px]">
                                <p>Penyewa: <strong id="print-preview-customer">{{ $defaultPrintCustomer }}</strong></p>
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
        <!-- 8. USULAN BLACKLIST (TERHUBUNG DATABASE)   -->
        <!-- ========================================== -->
        <section id="tab-blacklist_proposal" class="admin-tab-pane space-y-6 hidden">
            @php
                $blReasonLabels = [
                    'non_technical_late' => 'Terlambat Pengembalian / Tidak Bisa Dihubungi',
                    'technical_return' => 'Kerusakan Alat / Klaim Belum Dibayar',
                    'uncooperative_dispute' => 'Tidak Kooperatif / Sengketa Pembayaran',
                    'general_attitude' => 'Pelanggaran Etika / Sikap Buruk',
                    'external_vendor' => 'Laporan Blacklist Vendor Eksternal',
                ];
                $blPendingCnt = $blacklistProposals->where('status', 'pending_owner_approval')->count();
                $blApprovedCnt = $blacklistProposals->where('status', 'approved')->count();
                $blRejectedCnt = $blacklistProposals->where('status', 'rejected')->count();
            @endphp

            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pengusulan blacklist pelanggan</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Ajukan sanksi dengan dasar transaksi dan kronologi nyata. Keputusan persetujuan akhir berada di tangan Owner.</p>
            </div>

            <!-- Form Pengajuan Baru ke customer_blacklists -->
            <form action="{{ route('admin.blacklist.propose') }}" method="POST" class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Form Pengajuan Usulan Blacklist Baru</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Status Awal: Pending Owner</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Pilih Pelanggan Terdaftar *</label>
                        <select id="bl-customer-select" name="customer_profile_id" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                            <option value="">-- Pilih dari daftar pelanggan (atau isi identitas manual di bawah) --</option>
                            @foreach($customerProfilesList as $cp)
                                @php
                                    $isBlockedChoice = (bool) $cp->is_blacklisted || (bool) ($cp->has_pending_blacklist ?? false);
                                    $statusTag = $cp->is_blacklisted
                                        ? ' [SUDAH BLACKLIST]'
                                        : (! empty($cp->has_pending_blacklist) ? ' [MENUNGGU APPROVAL OWNER]' : '');
                                @endphp
                                <option
                                    value="{{ $cp->id }}"
                                    data-nik="{{ $cp->nik ?? '' }}"
                                    data-phone="{{ $cp->phone_whatsapp ?? '' }}"
                                    data-instagram="{{ $cp->instagram_handle ?? '' }}"
                                    data-latest-order="{{ $cp->latest_order_code ?? '' }}"
                                    data-orders="{{ $cp->order_codes ?? '' }}"
                                    {{ $isBlockedChoice ? 'disabled' : '' }}
                                >
                                    {{ $cp->full_name }}{{ $statusTag }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">No. Booking Terkait (Opsional)</label>
                        <input id="bl-order-code" list="bl-order-code-list" type="text" name="order_code_ref" placeholder="Contoh: REV-20261130-HYLS" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 font-mono text-xs font-bold text-neutral-900">
                        <datalist id="bl-order-code-list"></datalist>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-neutral-500 mb-1">NIK (Otomatis / Manual)</label>
                        <input id="bl-nik" type="text" name="identifier_nik" placeholder="16 digit NIK" class="w-full px-3 py-2 rounded-xl border border-neutral-200 font-mono text-xs text-neutral-900">
                    </div>
                    <div>
                        <label class="block text-xs text-neutral-500 mb-1">No. WA (Otomatis / Manual)</label>
                        <input id="bl-phone" type="text" name="identifier_phone" placeholder="08..." class="w-full px-3 py-2 rounded-xl border border-neutral-200 font-mono text-xs text-neutral-900">
                    </div>
                    <div>
                        <label class="block text-xs text-neutral-500 mb-1">Instagram (Otomatis / Manual)</label>
                        <input id="bl-instagram" type="text" name="identifier_instagram" placeholder="@username" class="w-full px-3 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>
                </div>

                <script>
                    (function () {
                        const sel = document.getElementById('bl-customer-select');
                        const orderInput = document.getElementById('bl-order-code');
                        const orderDatalist = document.getElementById('bl-order-code-list');
                        const nikInput = document.getElementById('bl-nik');
                        const phoneInput = document.getElementById('bl-phone');
                        const igInput = document.getElementById('bl-instagram');
                        if (!sel) return;

                        function syncBlacklistCustomerFields() {
                            const opt = sel.options[sel.selectedIndex];
                            if (!opt || !opt.value) {
                                orderInput.value = '';
                                nikInput.value = '';
                                phoneInput.value = '';
                                igInput.value = '';
                                orderDatalist.innerHTML = '';
                                return;
                            }
                            nikInput.value = opt.dataset.nik || '';
                            phoneInput.value = opt.dataset.phone || '';
                            igInput.value = opt.dataset.instagram || '';
                            orderInput.value = opt.dataset.latestOrder || '';

                            orderDatalist.innerHTML = '';
                            const codes = (opt.dataset.orders || '').split(',').map(s => s.trim()).filter(Boolean);
                            codes.forEach(code => {
                                const o = document.createElement('option');
                                o.value = code;
                                orderDatalist.appendChild(o);
                            });
                        }

                        sel.addEventListener('change', syncBlacklistCustomerFields);
                        if (sel.value) syncBlacklistCustomerFields();
                    })();
                </script>

                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Kategori Alasan Pengajuan *</label>
                    <select name="reason_category" required class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                        @foreach($blReasonLabels as $rKey => $rLabel)
                            <option value="{{ $rKey }}">{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Kronologi Kejadian &amp; Upaya Penagihan *</label>
                    <textarea name="description" rows="3" required minlength="10" placeholder="Jelaskan kronologi keterlambatan, kerusakan, atau sengketa secara rinci..." class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900 leading-relaxed"></textarea>
                </div>

                <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer pt-1">
                    <input type="checkbox" name="confirm_accurate" value="1" required class="rounded text-revRed focus:ring-revRed">
                    <span>Saya memastikan kronologi dan data pelaku sesuai dengan kejadian faktual di toko.</span>
                </label>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-neutral-100">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs cursor-pointer transition">
                        Kirim Usulan Blacklist ke Owner &rarr;
                    </button>
                </div>
            </form>

            <!-- Riwayat Pengajuan Toko Table (LIVE DB) -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Riwayat Usulan Blacklist Toko</h2>
                    <span class="text-xs text-neutral-500 font-semibold">
                        {{ $blPendingCnt }} Pending &bull; {{ $blApprovedCnt }} Approved &bull; {{ $blRejectedCnt }} Rejected
                    </span>
                </div>
                @if($blacklistProposals->isEmpty())
                    <div class="py-10 text-center text-xs text-neutral-400">
                        Belum ada usulan blacklist pelanggan yang diajukan.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                                <tr>
                                    <th class="py-3 px-4 font-mono">ID</th>
                                    <th class="py-3 px-4">Pelanggan &amp; Identitas</th>
                                    <th class="py-3 px-4">Kategori &amp; Kronologi</th>
                                    <th class="py-3 px-4">Pengaju</th>
                                    <th class="py-3 px-4">Diajukan</th>
                                    <th class="py-3 px-4 text-center">Status Keputusan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach($blacklistProposals as $bl)
                                    <tr class="hover:bg-neutral-50/70 transition align-top">
                                        <td class="py-3.5 px-4 font-bold font-mono text-neutral-700">#BL-{{ str_pad((string) $bl->id, 4, '0', STR_PAD_LEFT) }}</td>
                                        <td class="py-3.5 px-4">
                                            <p class="font-bold text-neutral-900">{{ $bl->customer_name ?? 'Non-Terdaftar' }}</p>
                                            <p class="text-[11px] font-mono text-neutral-500">NIK: {{ $bl->identifier_nik ?? '-' }}</p>
                                            <p class="text-[11px] font-mono text-neutral-500">WA: {{ $bl->identifier_phone ?? '-' }}</p>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-md">
                                            <span class="inline-block px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 text-[10px] font-bold mb-1">
                                                {{ $blReasonLabels[$bl->reason_category] ?? $bl->reason_category }}
                                            </span>
                                            <p class="text-neutral-600 leading-relaxed">{{ $bl->description }}</p>
                                        </td>
                                        <td class="py-3.5 px-4 font-semibold text-neutral-700">{{ $bl->proposer_name ?? '-' }}</td>
                                        <td class="py-3.5 px-4 text-neutral-500 whitespace-nowrap">{{ \Carbon\Carbon::parse($bl->created_at)->format('d M Y, H:i') }}</td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if($bl->status === 'approved')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-revRed">APPROVED (BLACKLISTED)</span>
                                            @elseif($bl->status === 'rejected')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-neutral-100 text-neutral-600">REJECTED</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">PENDING OWNER</span>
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
        <!-- 9. PAKET BUNDLING & AGENDA                 -->
        <!-- ========================================== -->
        <section id="tab-packages" class="admin-tab-pane space-y-6 hidden">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h2 class="text-lg font-bold text-revText font-heading">Perakitan & Manajemen Paket Bundling Multi-Alat</h2>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <h3 class="text-sm font-bold text-neutral-900 mb-4 flex items-center gap-2"><span>➕</span> Buat Paket Bundling Baru</h3>

                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                        <p class="font-bold mb-1">Gagal menyimpan paket bundling:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.packages.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Nama Paket Bundling</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: PAKET SONY FX3 CINEMA KIT" class="w-full text-xs rounded-xl border border-revBorder py-2 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Kategori</label>
                            <select name="category_id" required class="w-full text-xs rounded-xl border border-revBorder py-2 px-3 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Deskripsi Paket</label>
                        <textarea name="description" rows="2" required placeholder="Rincian kelebihan paket..." class="w-full text-xs rounded-xl border border-revBorder py-2 px-3">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Tarif 8 Jam (Rp)</label>
                            <input type="number" name="price_8h" value="{{ old('price_8h') }}" required min="0" step="5000" placeholder="Contoh: 450000" class="w-full text-xs rounded-xl border border-revBorder py-2 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Tarif 24 Jam (Rp)</label>
                            <input type="number" name="price_24h" value="{{ old('price_24h') }}" required min="0" step="5000" placeholder="Contoh: 750000" class="w-full text-xs rounded-xl border border-revBorder py-2 px-3">
                        </div>
                    </div>

                    <!-- Rincian Komponen Barang dalam Bundle -->
                    <div class="rounded-xl border border-revBorder bg-neutral-50/70 p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <label class="block text-xs font-bold text-neutral-800">Rincian Komponen Barang dalam Bundle</label>
                                <p class="text-[11px] text-neutral-500">Pilih alat satuan beserta jumlah unit per 1 set paket. Minimal 1 barang komponen.</p>
                            </div>
                            <button type="button" onclick="addPackageComponentRow()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full bg-neutral-900 hover:bg-revRed text-white text-[11px] font-bold transition cursor-pointer shrink-0">
                                <span>+</span> Tambah Barang
                            </button>
                        </div>

                        <div id="package-components-container" class="space-y-2.5">
                            @php
                                $oldComponents = old('components', [['product_id' => '', 'quantity' => 1]]);
                            @endphp
                            @foreach($oldComponents as $idx => $comp)
                                <div class="package-component-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center bg-white p-3 rounded-xl border border-revBorder">
                                    <div class="sm:col-span-8">
                                        <label class="block text-[10px] font-semibold text-neutral-500 mb-1">Alat / Barang Satuan</label>
                                        <select name="components[{{ $idx }}][product_id]" required class="w-full text-xs rounded-lg border border-revBorder py-2 px-2.5 bg-white">
                                            <option value="">-- Pilih Barang Komponen --</option>
                                            @foreach($standaloneProducts as $prod)
                                                <option value="{{ $prod->id }}" @selected((string) ($comp['product_id'] ?? '') === (string) $prod->id)>
                                                    {{ $prod->name }}{{ $prod->brand ? ' (' . $prod->brand . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[10px] font-semibold text-neutral-500 mb-1">Qty / Set</label>
                                        <input type="number" name="components[{{ $idx }}][quantity]" value="{{ $comp['quantity'] ?? 1 }}" required min="1" class="w-full text-xs rounded-lg border border-revBorder py-2 px-2.5">
                                    </div>
                                    <div class="sm:col-span-2 flex sm:justify-end sm:pt-4">
                                        <button type="button" onclick="removePackageComponentRow(this)" class="w-full sm:w-auto px-3 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-semibold transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <template id="package-component-row-template">
                            <div class="package-component-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center bg-white p-3 rounded-xl border border-revBorder">
                                <div class="sm:col-span-8">
                                    <label class="block text-[10px] font-semibold text-neutral-500 mb-1">Alat / Barang Satuan</label>
                                    <select name="components[__INDEX__][product_id]" required class="w-full text-xs rounded-lg border border-revBorder py-2 px-2.5 bg-white">
                                        <option value="">-- Pilih Barang Komponen --</option>
                                        @foreach($standaloneProducts as $prod)
                                            <option value="{{ $prod->id }}">
                                                {{ $prod->name }}{{ $prod->brand ? ' (' . $prod->brand . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-semibold text-neutral-500 mb-1">Qty / Set</label>
                                    <input type="number" name="components[__INDEX__][quantity]" value="1" required min="1" class="w-full text-xs rounded-lg border border-revBorder py-2 px-2.5">
                                </div>
                                <div class="sm:col-span-2 flex sm:justify-end sm:pt-4">
                                    <button type="button" onclick="removePackageComponentRow(this)" class="w-full sm:w-auto px-3 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-semibold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs cursor-pointer">Simpan Paket Bundling</button>
                    </div>
                </form>
            </div>

            <!-- Daftar Paket Bundling Tersimpan -->
            @php
                $groupedPackages = $packageDetails->groupBy('package_id');
            @endphp
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-neutral-900">Daftar Paket Bundling Aktif ({{ $groupedPackages->count() }})</h3>
                        <p class="text-[11px] text-neutral-500">Rincian komposisi barang dan ketersediaan set siap sewa</p>
                    </div>
                </div>

                @if($groupedPackages->isEmpty())
                    <p class="text-xs text-neutral-500 text-center py-6">Belum ada paket bundling terdaftar.</p>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($groupedPackages as $pkgId => $rates)
                            @php
                                $pkg = $rates->first();
                                $stock = $packageStocks->get($pkgId);
                                $readySets = (int) ($stock->max_packages_ready_to_rent ?? 0);
                            @endphp
                            <div class="rounded-xl border border-revBorder p-4 space-y-3 hover:border-neutral-300 transition">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-block text-[10px] font-semibold uppercase tracking-wide text-neutral-500">{{ $pkg->package_category }}</span>
                                        <h4 class="text-sm font-bold text-neutral-900">{{ $pkg->package_name }}</h4>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $readySets > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                        {{ $readySets > 0 ? "Ready {$readySets} Set" : 'Stok Habis' }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    @foreach($rates as $rate)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-neutral-100 text-neutral-800 text-[11px] font-semibold">
                                            {{ $rate->rate_label }}: <strong class="text-revRed">Rp {{ number_format((float) $rate->package_price, 0, ',', '.') }}</strong>
                                        </span>
                                    @endforeach
                                </div>

                                <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-3 space-y-1">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">
                                        Komposisi Barang ({{ $pkg->total_distinct_items }} Jenis · {{ $pkg->total_units_included }} Unit)
                                    </p>
                                    <p class="text-xs text-neutral-700 leading-relaxed">{{ $pkg->bundled_items_summary }}</p>
                                    @if(!empty($stock->stock_breakdown))
                                        <p class="text-[10px] text-neutral-500 pt-1 border-t border-neutral-200/70">
                                            <strong>Cek Stok Riil:</strong> {{ $stock->stock_breakdown }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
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
                <button type="button" onclick="switchAdminTab('logs')" class="shrink-0 whitespace-nowrap px-4 py-2 rounded-full bg-neutral-900 hover:bg-revRed text-white text-xs font-bold transition cursor-pointer self-start sm:self-auto">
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
                                            'no_show' => ['No-Show (DP Hangus)', 'bg-rose-100 text-rose-800'],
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
        const targetPane = document.getElementById('tab-' + tabName);
        const targetBtn = document.getElementById('nav-btn-' + tabName);
        if (!targetPane || !targetBtn) return;

        document.querySelectorAll('.admin-tab-pane').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.admin-nav-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-revRed', 'font-bold', 'shadow-sm');
            b.classList.add('text-white/90', 'font-semibold', 'hover:text-white', 'hover:bg-white/10');
        });

        targetPane.classList.remove('hidden');
        targetBtn.classList.remove('text-white/90', 'font-semibold', 'hover:text-white', 'hover:bg-white/10');
        targetBtn.classList.add('bg-white', 'text-revRed', 'font-bold', 'shadow-sm');

        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('tab', tabName);
        window.history.replaceState(null, '', currentUrl);
    }

    let currentQty = 1;
    let currentAdjType = 'add';
    let selectedAdjProductId = @js($firstStockItem?->id);
    let selectedAdjSku = @js($firstItemCode);
    let selectedAdjPhysicalUnitCount = {{ $firstItemPhysicalUnitCount }};
    let selectedAdjUnits = @js($firstItemUnitData);
    let selectedAdjBaseTotal = {{ $firstItemTotal }};
    let selectedAdjBaseAvail = {{ $firstItemAvail }};
    let currentAddMode = selectedAdjUnits.some(unit =>
        ['maintenance', 'damaged'].includes(unit.condition_status) && !unit.blocked
    ) ? 'existing' : 'new';

    function renderAdditionRows() {
        const qtyInput = document.getElementById('adj-qty');
        const unitList = document.getElementById('adj-add-unit-list');
        if (!qtyInput || !unitList) return;

        currentQty = Math.min(50, Math.max(1, parseInt(qtyInput.value || '1', 10) || 1));
        qtyInput.value = currentQty;
        unitList.replaceChildren();

        const usedCodes = new Set(selectedAdjUnits.map(unit => unit.unit_code));
        let baseCode = selectedAdjSku && selectedAdjSku !== '-'
            ? selectedAdjSku
            : `UNIT-${selectedAdjProductId || 'PRODUCT'}`;
        let firstSequence = selectedAdjPhysicalUnitCount + 1;
        const numberedCodes = selectedAdjUnits.map(unit => unit.unit_code.match(/^(.*)-(\d+)$/));
        const sharedPrefix = numberedCodes[0]?.[1];

        if (numberedCodes.length > 1 && sharedPrefix && numberedCodes.every(match => match && match[1] === sharedPrefix)) {
            baseCode = sharedPrefix;
            firstSequence = Math.max(...numberedCodes.map(match => Number(match[2]))) + 1;
        }

        for (let index = 0; index < currentQty; index++) {
            let sequence = firstSequence + index;
            let suffix = String(sequence).padStart(2, '0');
            let unitCode = `${baseCode.slice(0, 50 - suffix.length - 1)}-${suffix}`;

            while (usedCodes.has(unitCode)) {
                sequence++;
                suffix = String(sequence).padStart(2, '0');
                unitCode = `${baseCode.slice(0, 50 - suffix.length - 1)}-${suffix}`;
            }
            usedCodes.add(unitCode);

            const row = document.createElement('div');
            row.className = 'rounded-xl border border-neutral-200 bg-white p-2.5 space-y-2';

            const codeLabel = document.createElement('label');
            codeLabel.className = 'block text-[10px] font-semibold text-neutral-500';
            codeLabel.textContent = `Kode unit ${index + 1}`;

            const codeInput = document.createElement('input');
            codeInput.type = 'text';
            codeInput.name = `units[${index}][unit_code]`;
            codeInput.maxLength = 50;
            codeInput.required = currentAdjType === 'add' && currentAddMode === 'new';
            codeInput.disabled = currentAdjType !== 'add' || currentAddMode !== 'new';
            codeInput.value = unitCode;
            codeInput.className = 'mt-1 w-full rounded-lg border border-neutral-200 px-2.5 py-1.5 text-[11px] font-mono text-neutral-900';
            codeLabel.append(codeInput);

            const serialLabel = document.createElement('label');
            serialLabel.className = 'block text-[10px] font-semibold text-neutral-500';
            serialLabel.textContent = 'Serial number (opsional)';

            const serialInput = document.createElement('input');
            serialInput.type = 'text';
            serialInput.name = `units[${index}][serial_number]`;
            serialInput.maxLength = 100;
            serialInput.disabled = currentAdjType !== 'add' || currentAddMode !== 'new';
            serialInput.placeholder = 'Isi jika tersedia';
            serialInput.className = 'mt-1 w-full rounded-lg border border-neutral-200 px-2.5 py-1.5 text-[11px] text-neutral-900';
            serialLabel.append(serialInput);

            const conditionLabel = document.createElement('label');
            conditionLabel.className = 'block text-[10px] font-semibold text-neutral-500';
            conditionLabel.textContent = 'Kondisi awal';

            const conditionSelect = document.createElement('select');
            conditionSelect.name = `units[${index}][condition_status]`;
            conditionSelect.required = currentAdjType === 'add' && currentAddMode === 'new';
            conditionSelect.disabled = currentAdjType !== 'add' || currentAddMode !== 'new';
            conditionSelect.className = 'mt-1 w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-[11px] text-neutral-900';
            [
                ['available', 'Baik / Ready'],
                ['maintenance', 'Perawatan'],
                ['damaged', 'Rusak'],
            ].forEach(([value, label]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = label;
                conditionSelect.append(option);
            });
            conditionLabel.append(conditionSelect);

            row.append(codeLabel, serialLabel, conditionLabel);
            unitList.append(row);
        }

        syncAdjustPreview();
    }

    function renderExistingUnitChoices() {
        const unitList = document.getElementById('adj-add-existing-list');
        if (!unitList) return;

        unitList.replaceChildren();
        const candidates = selectedAdjUnits.filter(unit =>
            ['maintenance', 'damaged'].includes(unit.condition_status)
        );

        if (candidates.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'p-2 text-center text-[10px] text-neutral-500';
            emptyMessage.textContent = 'Tidak ada unit perawatan/rusak yang bisa diaktifkan. Pilih tambah unit fisik baru.';
            unitList.append(emptyMessage);
            syncAdjustPreview();
            return;
        }

        candidates.forEach(unit => {
            const label = document.createElement('label');
            label.className = `flex items-start gap-2 rounded-lg border p-2 text-[10px] ${
                unit.blocked ? 'cursor-not-allowed border-neutral-200 bg-neutral-100 opacity-60' : 'cursor-pointer border-neutral-200 bg-white hover:border-revRed'
            }`;

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'unit_ids[]';
            checkbox.value = unit.id;
            checkbox.disabled = currentAdjType !== 'add' || currentAddMode !== 'existing' || Boolean(unit.blocked);
            checkbox.className = 'mt-0.5 accent-red-600';

            const details = document.createElement('span');
            details.className = 'min-w-0 flex-1';

            const code = document.createElement('span');
            code.className = 'block break-all font-mono font-bold text-neutral-800';
            code.textContent = unit.unit_code;

            const serial = document.createElement('span');
            serial.className = 'mt-0.5 block break-all text-neutral-500';
            serial.textContent = `Serial: ${unit.serial_number || 'Belum dicatat'}`;

            const status = document.createElement('span');
            status.className = 'mt-1 inline-block rounded-full bg-neutral-100 px-2 py-0.5 text-[9px] font-semibold text-neutral-600';
            status.textContent = unit.blocked
                ? 'Sedang disewa / dipesan'
                : unit.condition_status === 'maintenance' ? 'Perawatan' : 'Rusak';

            details.append(code, serial, status);
            label.append(checkbox, details);
            unitList.append(label);
        });

        syncAdjustPreview();
    }

    function renderRemoveUnitChoices() {
        const unitList = document.getElementById('adj-remove-unit-list');
        if (!unitList) return;

        unitList.replaceChildren();
        const candidates = selectedAdjUnits.filter(unit =>
            ['available', 'maintenance'].includes(unit.condition_status)
        );

        if (candidates.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'rounded-xl border border-dashed border-neutral-300 p-3 text-center text-[10px] text-neutral-500';
            emptyMessage.textContent = 'Tidak ada unit tersedia atau perawatan untuk produk ini.';
            unitList.append(emptyMessage);
            syncAdjustPreview();
            return;
        }

        candidates.forEach(unit => {
            const label = document.createElement('label');
            label.className = `flex items-start gap-2 rounded-xl border p-2.5 text-[10px] ${
                unit.blocked ? 'cursor-not-allowed border-neutral-200 bg-neutral-100 opacity-60' : 'cursor-pointer border-neutral-200 bg-white hover:border-revRed'
            }`;

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'unit_ids[]';
            checkbox.value = unit.id;
            checkbox.disabled = currentAdjType !== 'sub' || Boolean(unit.blocked);
            checkbox.className = 'mt-0.5 accent-red-600';

            const details = document.createElement('span');
            details.className = 'min-w-0 flex-1';

            const code = document.createElement('span');
            code.className = 'block break-all font-mono font-bold text-neutral-800';
            code.textContent = unit.unit_code;

            const serial = document.createElement('span');
            serial.className = 'mt-0.5 block break-all text-neutral-500';
            serial.textContent = `Serial: ${unit.serial_number || 'Belum dicatat'}`;

            const status = document.createElement('span');
            status.className = 'mt-1 inline-block rounded-full bg-neutral-100 px-2 py-0.5 text-[9px] font-semibold text-neutral-600';
            status.textContent = unit.blocked
                ? 'Sedang disewa / dipesan'
                : unit.condition_status === 'available' ? 'Tersedia' : 'Perawatan';

            details.append(code, serial, status);
            label.append(checkbox, details);
            unitList.append(label);
        });

        syncAdjustPreview();
    }

    function updateAdjustmentReasonOptions() {
        const reasonSelect = document.getElementById('adj-reason');
        if (!reasonSelect) return;

        const options = currentAdjType === 'add'
            ? currentAddMode === 'existing'
                ? [
                    'Penambahan dari stok lama / stock opname',
                    'Pengembalian dari servis eksternal',
                ]
                : [
                    'Pembelian unit baru',
                    'Penambahan dari stok lama / stock opname',
                    'Pengembalian dari servis eksternal',
                ]
            : [
                'Unit rusak / masuk perawatan',
                'Unit hilang',
                'Unit dijual / afkir',
                'Koreksi selisih stock opname',
            ];

        reasonSelect.replaceChildren();
        options.forEach(reason => {
            const option = document.createElement('option');
            option.value = reason;
            option.textContent = reason;
            reasonSelect.append(option);
        });
    }

    function syncAdjustPreview() {
        const reason = document.getElementById('adj-reason')?.value || '';
        const addRows = [...document.querySelectorAll('#adj-add-unit-list > div')];
        const selectedExistingCheckboxes = [...document.querySelectorAll('#adj-add-existing-list input[name="unit_ids[]"]:checked')];
        const selectedExistingUnits = selectedExistingCheckboxes
            .map(checkbox => selectedAdjUnits.find(unit => String(unit.id) === checkbox.value))
            .filter(Boolean);
        const selectedCheckboxes = [...document.querySelectorAll('#adj-remove-unit-list input[name="unit_ids[]"]:checked')];
        const selectedUnits = selectedCheckboxes
            .map(checkbox => selectedAdjUnits.find(unit => String(unit.id) === checkbox.value))
            .filter(Boolean);

        let nextTotal = selectedAdjBaseTotal;
        let nextAvail = selectedAdjBaseAvail;
        let changedUnits = [];

        if (currentAdjType === 'add' && currentAddMode === 'existing') {
            nextAvail += selectedExistingUnits.length;
            changedUnits = selectedExistingUnits;
        } else if (currentAdjType === 'add') {
            const newUnits = addRows.map(row => ({
                unit_code: row.querySelector('input[name$="[unit_code]"]')?.value.trim() || '',
                serial_number: row.querySelector('input[name$="[serial_number]"]')?.value.trim() || '',
                condition_status: row.querySelector('select[name$="[condition_status]"]')?.value || 'available',
            }));

            nextTotal += newUnits.length;
            nextAvail += newUnits.filter(unit => unit.condition_status === 'available').length;
            changedUnits = newUnits;
        } else {
            const retireUnits = reason !== 'Unit rusak / masuk perawatan';
            if (retireUnits) nextTotal = Math.max(0, nextTotal - selectedUnits.length);
            nextAvail = Math.max(0, nextAvail - selectedUnits.filter(unit => unit.condition_status === 'available').length);
            changedUnits = selectedUnits;
        }

        const prevTotalEl = document.getElementById('adj-preview-total');
        const prevAvailEl = document.getElementById('adj-preview-avail');
        if (prevTotalEl) {
            prevTotalEl.innerHTML = `${selectedAdjBaseTotal} &rarr; <strong class="text-neutral-900 font-extrabold">${nextTotal}</strong>`;
        }
        if (prevAvailEl) {
            prevAvailEl.innerHTML = `${selectedAdjBaseAvail} &rarr; <strong class="text-revRed font-black">${nextAvail}</strong>`;
        }

        const unitPreview = document.getElementById('adj-preview-unit-codes');
        if (unitPreview) {
            unitPreview.replaceChildren();
            if (changedUnits.length === 0) {
                const emptyMessage = document.createElement('li');
                emptyMessage.className = 'text-neutral-400';
                emptyMessage.textContent = currentAdjType === 'add' ? 'Detail unit akan tampil di sini.' : 'Pilih unit untuk melihat pratinjau.';
                unitPreview.append(emptyMessage);
            } else {
                changedUnits.forEach(unit => {
                    const item = document.createElement('li');
                    item.className = 'break-all';
                    item.textContent = unit.serial_number
                        ? `${unit.unit_code} · SN ${unit.serial_number}`
                        : unit.unit_code;
                    unitPreview.append(item);
                });
            }
        }

        const existingCount = document.getElementById('adj-add-existing-count');
        if (existingCount) existingCount.textContent = `${selectedExistingUnits.length} dipilih`;

        const selectedCount = document.getElementById('adj-remove-unit-count');
        if (selectedCount) selectedCount.textContent = `${selectedUnits.length} dipilih`;
    }

    function selectStockProductForAdjust(productId, name, sku, cat, total, avail, rented, maint, physicalUnitCount, unitData) {
        selectedAdjBaseTotal = total;
        selectedAdjBaseAvail = avail;
        selectedAdjProductId = productId;
        selectedAdjSku = sku;
        selectedAdjPhysicalUnitCount = physicalUnitCount;
        selectedAdjUnits = unitData;
        currentAddMode = unitData.some(unit =>
            ['maintenance', 'damaged'].includes(unit.condition_status) && !unit.blocked
        ) ? 'existing' : 'new';

        const pidInput = document.getElementById('adj-product-id');
        if (pidInput) pidInput.value = productId;
        document.getElementById('adj-product-name').innerText = name;
        document.getElementById('adj-product-meta').innerText = cat;
        document.getElementById('adj-product-sku').innerText = sku;
        document.getElementById('adj-cur-total').innerText = total;
        document.getElementById('adj-cur-avail').innerText = avail;
        document.getElementById('adj-cur-rented').innerText = rented;
        document.getElementById('adj-cur-maint').innerText = `Perawatan ${maint} unit`;
        document.getElementById('adj-qty').value = 1;
        document.getElementById('adj-add-mode').value = currentAddMode;
        setAddMode(currentAddMode);
        renderRemoveUnitChoices();
        syncAdjustPreview();
        document.getElementById('stock-adjust-modal')?.showModal();
    }

    function closeStockAdjustModal() {
        document.getElementById('stock-adjust-modal')?.close();
    }

    document.getElementById('stock-adjust-modal')?.addEventListener('click', event => {
        if (event.target === event.currentTarget) {
            closeStockAdjustModal();
        }
    });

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

    function selectStockCategoryPill(catVal) {
        const selectEl = document.getElementById('stock-category-filter');
        if (selectEl) selectEl.value = catVal;

        document.querySelectorAll('.stock-cat-pill').forEach(pill => {
            const isActive = (pill.dataset.catPill || '') === catVal;
            pill.classList.toggle('bg-revRed', isActive);
            pill.classList.toggle('text-white', isActive);
            pill.classList.toggle('shadow-2xs', isActive);
            pill.classList.toggle('bg-neutral-100', !isActive);
            pill.classList.toggle('text-neutral-700', !isActive);
        });

        filterAdminStockTable();
    }

    function resetAdminStockFilters() {
        const searchEl = document.getElementById('stock-search-input');
        const statusEl = document.getElementById('stock-status-filter');
        if (searchEl) searchEl.value = '';
        if (statusEl) statusEl.value = '';
        selectStockCategoryPill('');
    }

    function filterAdminStockTable() {
        const q = (document.getElementById('stock-search-input')?.value || '').trim().toLowerCase();
        const cat = (document.getElementById('stock-category-filter')?.value || '').toLowerCase();
        const tier = (document.getElementById('stock-status-filter')?.value || '').toLowerCase();
        let totalVisible = 0;

        document.querySelectorAll('.admin-stock-category-section').forEach(section => {
            const sectionCat = (section.dataset.parentCat || '').toLowerCase();
            let sectionVisible = 0;

            section.querySelectorAll('.admin-stock-card').forEach(card => {
                const matchQ = !q || (card.dataset.search || '').includes(q);
                const matchCat = !cat || (card.dataset.parentCat || '') === cat;
                let matchTier = true;
                if (tier === 'available' || tier === 'single') {
                    matchTier = (card.dataset.stockTier || '') === tier;
                } else if (tier === 'rented') {
                    matchTier = parseInt(card.dataset.rented || '0', 10) > 0;
                } else if (tier === 'maintenance') {
                    matchTier = parseInt(card.dataset.maint || '0', 10) > 0;
                } else if (tier === 'empty') {
                    matchTier = parseInt(card.dataset.avail || '0', 10) === 0;
                }

                const show = matchQ && matchCat && matchTier;
                card.classList.toggle('hidden', !show);
                if (show) {
                    sectionVisible++;
                    totalVisible++;
                }
            });

            const showSection = (!cat || sectionCat === cat) && sectionVisible > 0;
            section.classList.toggle('hidden', !showSection);
            const badge = section.querySelector('.cat-visible-badge');
            if (badge) badge.innerText = `${sectionVisible} produk`;
        });

        const countEl = document.getElementById('stock-visible-count');
        if (countEl) countEl.innerText = `${totalVisible} produk`;

        const emptyEl = document.getElementById('admin-stock-empty-state');
        if (emptyEl) emptyEl.classList.toggle('hidden', totalVisible > 0);
    }

    function changeQty(delta) {
        currentQty = Math.min(50, Math.max(1, currentQty + delta));
        document.getElementById('adj-qty').value = currentQty;
        renderAdditionRows();
    }

    function setAddMode(mode) {
        if (!['existing', 'new'].includes(mode)) return;

        currentAddMode = mode;
        const modeSelect = document.getElementById('adj-add-mode');
        const modeInput = document.getElementById('adj-add-mode-input');
        if (modeSelect) modeSelect.value = mode;
        if (modeInput) {
            modeInput.value = mode;
            modeInput.disabled = currentAdjType !== 'add';
        }

        document.getElementById('adj-add-existing-panel')?.classList.toggle('hidden', currentAdjType !== 'add' || mode !== 'existing');
        document.getElementById('adj-add-unit-panel')?.classList.toggle('hidden', currentAdjType !== 'add' || mode !== 'new');
        document.querySelectorAll('#adj-add-existing-list input[name="unit_ids[]"]').forEach(checkbox => {
            checkbox.checked = false;
        });

        const quantityInput = document.getElementById('adj-qty');
        if (quantityInput) {
            quantityInput.required = currentAdjType === 'add' && mode === 'new';
            quantityInput.disabled = currentAdjType !== 'add' || mode !== 'new';
        }

        updateAdjustmentReasonOptions();
        renderAdditionRows();
        renderExistingUnitChoices();
        renderRemoveUnitChoices();
        syncAdjustPreview();
    }

    function setAdjustType(type) {
        currentAdjType = type;
        const typeInput = document.getElementById('adj-type-input');
        if (typeInput) typeInput.value = type;
        const btnAdd = document.getElementById('btn-adj-add');
        const btnSub = document.getElementById('btn-adj-sub');
        const quantityInput = document.getElementById('adj-qty');
        const addModeInput = document.getElementById('adj-add-mode-input');
        const modeSelect = document.getElementById('adj-add-mode');
        document.getElementById('adj-add-mode-controls')?.classList.toggle('hidden', type !== 'add');
        document.getElementById('adj-add-existing-panel')?.classList.toggle('hidden', type !== 'add' || currentAddMode !== 'existing');
        document.getElementById('adj-add-unit-panel')?.classList.toggle('hidden', type !== 'add' || currentAddMode !== 'new');
        document.getElementById('adj-remove-unit-panel')?.classList.toggle('hidden', type !== 'sub');
        if (modeSelect) modeSelect.value = currentAddMode;
        if (addModeInput) {
            addModeInput.value = currentAddMode;
            addModeInput.disabled = type !== 'add';
        }
        if (quantityInput) {
            quantityInput.required = type === 'add' && currentAddMode === 'new';
            quantityInput.disabled = type !== 'add' || currentAddMode !== 'new';
        }

        if (type === 'add') {
            btnAdd.className = 'py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs cursor-pointer';
            btnSub.className = 'py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center cursor-pointer';
        } else {
            btnSub.className = 'py-2 px-3 rounded-xl bg-revRed text-white text-xs font-bold transition text-center shadow-xs cursor-pointer';
            btnAdd.className = 'py-2 px-3 rounded-xl border border-neutral-300 hover:border-neutral-400 text-neutral-700 text-xs font-semibold transition text-center cursor-pointer';
        }

        updateAdjustmentReasonOptions();
        document.querySelectorAll('#adj-remove-unit-list input[name="unit_ids[]"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        document.querySelectorAll('#adj-add-existing-list input[name="unit_ids[]"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        renderAdditionRows();
        renderExistingUnitChoices();
        renderRemoveUnitChoices();
        syncAdjustPreview();
    }

    document.getElementById('adj-add-unit-list')?.addEventListener('input', syncAdjustPreview);
    document.getElementById('adj-add-unit-list')?.addEventListener('change', syncAdjustPreview);
    document.getElementById('adj-add-existing-list')?.addEventListener('change', syncAdjustPreview);
    document.getElementById('adj-remove-unit-list')?.addEventListener('change', syncAdjustPreview);
    setAdjustType('add');

    let selectedPrintOrderCode = @js($defaultPrintCode);
    let selectedPrintDocType = '80';

    function togglePrintOrderPicker() {
        const picker = document.getElementById('print-order-picker');
        if (!picker) return;
        picker.classList.toggle('hidden');
        if (!picker.classList.contains('hidden')) {
            document.getElementById('print-order-search')?.focus();
        }
    }

    function filterPrintOrderList() {
        const q = (document.getElementById('print-order-search')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.print-order-option').forEach(opt => {
            const match = !q || (opt.dataset.search || '').includes(q);
            opt.classList.toggle('hidden', !match);
        });
    }

    function selectPrintOrder(orderCode, customerName, payLabel, dateText) {
        selectedPrintOrderCode = orderCode;
        const headerEl = document.getElementById('print-selected-header');
        const metaEl = document.getElementById('print-selected-meta');
        const prevCodeEl = document.getElementById('print-preview-order-code');
        const prevDateEl = document.getElementById('print-preview-order-date');
        const prevCustEl = document.getElementById('print-preview-customer');
        const packingBtn = document.getElementById('btn-packing-slip-print');

        if (headerEl) headerEl.textContent = `${orderCode} • ${customerName}`;
        if (metaEl) metaEl.textContent = `${payLabel} • ${dateText}`;
        if (prevCodeEl) prevCodeEl.textContent = orderCode;
        if (prevDateEl) prevDateEl.textContent = dateText;
        if (prevCustEl) prevCustEl.textContent = customerName;
        if (packingBtn) packingBtn.href = "{{ route('admin.print.packing_slip') }}?order=" + encodeURIComponent(orderCode);

        updatePrintDoc(selectedPrintDocType);
        document.getElementById('print-order-picker')?.classList.add('hidden');
    }

    function updatePrintDoc(type) {
        selectedPrintDocType = type;
        const btn = document.getElementById('btn-main-print');
        const previewTitle = document.getElementById('print-preview-title');
        const previewPaper = document.getElementById('print-receipt-paper');
        const orderQuery = '?order=' + encodeURIComponent(selectedPrintOrderCode);

        if (type === '58') {
            btn.innerText = 'Cetak Struk 58 mm';
            btn.href = "{{ route('admin.print.receipt_58') }}" + orderQuery;
            previewTitle.innerText = 'Pratinjau struk 58 mm';
            if (previewPaper) previewPaper.style.maxWidth = '240px';
        } else if (type === '80') {
            btn.innerText = 'Cetak Struk 80 mm';
            btn.href = "{{ route('admin.print.receipt_80') }}" + orderQuery;
            previewTitle.innerText = 'Pratinjau struk 80 mm';
            if (previewPaper) previewPaper.style.maxWidth = '340px';
        } else if (type === 'a4') {
            btn.innerText = 'Cetak Packing Slip A4';
            btn.href = "{{ route('admin.print.packing_slip') }}" + orderQuery;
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

    let packageComponentIndex = document.querySelectorAll('#package-components-container .package-component-row').length;

    function addPackageComponentRow() {
        const container = document.getElementById('package-components-container');
        const template = document.getElementById('package-component-row-template');
        if (!container || !template) return;

        const html = template.innerHTML.replace(/__INDEX__/g, String(packageComponentIndex++));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        if (wrapper.firstElementChild) {
            container.appendChild(wrapper.firstElementChild);
        }
    }

    function removePackageComponentRow(button) {
        const container = document.getElementById('package-components-container');
        if (!container) return;
        const rows = container.querySelectorAll('.package-component-row');
        if (rows.length <= 1) {
            alert('Minimal harus ada 1 barang komponen di dalam paket bundling.');
            return;
        }
        button.closest('.package-component-row')?.remove();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const requestedTab = new URLSearchParams(window.location.search).get('tab');
        if (requestedTab) {
            switchAdminTab(requestedTab);
        }
    });
</script>
@endsection
