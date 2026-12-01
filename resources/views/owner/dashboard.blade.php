@extends('layouts.app')

@section('title', 'Owner Panel — Dashboard Keuangan & Eksekutif — REVPICTURES')

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 w-full flex flex-col md:flex-row gap-6 lg:gap-8 items-start">
    <!-- Left Sidebar (Figma Desktop - Owner Frames 173:22, 173:65, 173:108, 173:151, 173:194, 173:237) -->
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
                    <span>Blacklist pelanggan</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('corporate')" id="owner-nav-btn-corporate" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span class="flex items-center gap-1.5">
                        <span>Klien B2B & PH</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-purple-100 text-purple-800 text-[10px] font-bold">{{ count($corporatePortfolio) }}</span>
                    </span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('crews')" id="owner-nav-btn-crews" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-neutral-700 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Honor kru</span>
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
                    <span>Produk Terlaris & Omset</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
                <button type="button" onclick="switchOwnerTab('claims')" id="owner-nav-btn-claims" class="owner-nav-btn w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-medium text-neutral-600 hover:text-revRed hover:bg-neutral-50 transition text-left cursor-pointer">
                    <span>Klaim Kerusakan S&K</span>
                    <span class="text-neutral-400 text-xs">&rsaquo;</span>
                </button>
            </nav>
        </div>

        <!-- Info Card (Figma Style) -->
        <div class="p-4 rounded-2xl bg-neutral-100 border border-neutral-200 text-xs">
            <p class="font-bold text-neutral-900">Kendali di tanganmu</p>
            <p class="text-neutral-500 text-[11px] mt-1 leading-relaxed">Pantau bisnis, tinjau otorisasi, dan jaga arus kas toko.</p>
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
        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- ========================================== -->
        <!-- 1. KEUANGAN (Figma Frame 173:22)           -->
        <!-- ========================================== -->
        <section id="owner-tab-finance" class="owner-tab-pane space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Dashboard keuangan</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Gambaran arus kas dan kesehatan bisnis REV PICTURE.</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Contoh data &bull; Pembukuan sampai 20 November 2026, 10.00 WIB</p>
                </div>
                <div class="flex items-center gap-3">
                    <select class="px-4 py-2 rounded-full border border-neutral-300 bg-white text-xs text-neutral-700 font-medium">
                        <option>1–20 Nov 2026</option>
                    </select>
                    <button type="button" class="px-5 py-2 rounded-full border border-neutral-300 hover:border-neutral-400 bg-white text-neutral-800 text-xs font-semibold shadow-xs transition">Unduh laporan</button>
                </div>
            </div>

            <!-- 4 Stat KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Pendapatan sewa</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-neutral-900 font-heading mt-1">Rp48.000.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Kas sewa yang telah diterima</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Denda masuk</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-neutral-900 font-heading mt-1">Rp1.200.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pembayaran keterlambatan</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Klaim kerusakan</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-neutral-900 font-heading mt-1">Rp2.800.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Klaim yang telah dibayar</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Pengeluaran operasional</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading mt-1">Rp18.000.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Termasuk honor kru Rp2,4 jt</p>
                </div>
            </div>

            <!-- Arus Kas Bersih November Card -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 sm:p-8 shadow-xs">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                    <div class="md:col-span-5 space-y-2">
                        <p class="text-xs font-semibold text-neutral-600">Arus kas bersih November</p>
                        <p class="text-3xl sm:text-4xl font-black text-revRed font-heading">Rp26.000.000</p>
                        <div><span class="inline-flex items-center px-3 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Arus kas positif</span></div>
                        <p class="text-[11px] text-neutral-400 pt-1">Kas masuk dikurangi seluruh kas keluar. Bukan laba akuntansi.</p>
                    </div>
                    <div class="md:col-span-3 border-t md:border-t-0 md:border-l border-neutral-100 pt-4 md:pt-0 md:pl-6 space-y-1">
                        <p class="text-xs text-neutral-500 font-medium">Kas masuk</p>
                        <p class="text-2xl font-bold text-neutral-900 font-heading">Rp52.000.000</p>
                        <p class="text-[11px] text-neutral-400">Sewa + denda + klaim</p>
                    </div>
                    <div class="md:col-span-4 border-t md:border-t-0 md:border-l border-neutral-100 pt-4 md:pt-0 md:pl-6 space-y-1">
                        <p class="text-xs text-neutral-500 font-medium">Kas keluar</p>
                        <p class="text-2xl font-bold text-neutral-900 font-heading">Rp26.000.000</p>
                        <p class="text-[11px] text-neutral-400">Operasional Rp18 jt + aset Rp8 jt</p>
                    </div>
                </div>
            </div>

            <!-- Arus Kas Bersih Bulanan (Bar Chart) -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 sm:p-8 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-neutral-900 font-heading">Arus kas bersih bulanan</h2>
                        <p class="text-xs text-neutral-400 mt-0.5">Rp juta</p>
                    </div>
                    <span class="text-xs text-neutral-400">Juni &ndash; November 2026</span>
                </div>

                <div class="pt-8 pb-3">
                    <div class="flex items-end justify-between gap-3 sm:gap-6 h-52 border-b border-neutral-100 px-4">
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-bold text-neutral-500">12</span>
                            <div class="w-full max-w-[54px] bg-neutral-200 group-hover:bg-neutral-300 rounded-t-lg transition" style="height: 46%;"></div>
                            <span class="text-xs text-neutral-500 font-medium pt-2">Jun</span>
                        </div>
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-bold text-neutral-500">16</span>
                            <div class="w-full max-w-[54px] bg-neutral-200 group-hover:bg-neutral-300 rounded-t-lg transition" style="height: 61%;"></div>
                            <span class="text-xs text-neutral-500 font-medium pt-2">Jul</span>
                        </div>
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-bold text-neutral-500">14</span>
                            <div class="w-full max-w-[54px] bg-neutral-200 group-hover:bg-neutral-300 rounded-t-lg transition" style="height: 53%;"></div>
                            <span class="text-xs text-neutral-500 font-medium pt-2">Agu</span>
                        </div>
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-bold text-neutral-500">20</span>
                            <div class="w-full max-w-[54px] bg-neutral-200 group-hover:bg-neutral-300 rounded-t-lg transition" style="height: 76%;"></div>
                            <span class="text-xs text-neutral-500 font-medium pt-2">Sep</span>
                        </div>
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-bold text-neutral-500">22</span>
                            <div class="w-full max-w-[54px] bg-neutral-200 group-hover:bg-neutral-300 rounded-t-lg transition" style="height: 84%;"></div>
                            <span class="text-xs text-neutral-500 font-medium pt-2">Okt</span>
                        </div>
                        <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                            <span class="text-xs font-black text-revRed">26</span>
                            <div class="w-full max-w-[54px] bg-revRed group-hover:bg-revRedHover rounded-t-lg transition shadow-xs" style="height: 100%;"></div>
                            <span class="text-xs text-neutral-900 font-bold pt-2">Nov*</span>
                        </div>
                    </div>
                </div>
                <div class="text-[11px] text-neutral-400 pt-1 space-y-0.5">
                    <p>*November berjalan sampai tanggal 20. Seluruh nilai dalam juta rupiah.</p>
                    <p>Sumber: v_owner_monthly_cashflow</p>
                </div>
            </div>

            <!-- Bottom Row: 2 Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-sm sm:text-base font-extrabold text-neutral-900 font-heading">Komposisi kas keluar</h3>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between py-1.5 border-b border-neutral-100"><span class="text-neutral-600">Sewa ruko + listrik</span><span class="font-bold text-neutral-900">Rp7.200.000</span></div>
                        <div class="flex items-center justify-between py-1.5 border-b border-neutral-100"><span class="text-neutral-600">Gaji staf + servis alat</span><span class="font-bold text-neutral-900">Rp8.400.000</span></div>
                        <div class="flex items-center justify-between py-1.5 border-b border-neutral-100"><span class="text-neutral-600">Honor kru</span><span class="font-bold text-neutral-900">Rp2.400.000</span></div>
                        <div class="flex items-center justify-between py-1.5"><span class="text-neutral-600">Pembelian aset baru</span><span class="font-bold text-neutral-900">Rp8.000.000</span></div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4 flex flex-col justify-between">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-neutral-900 font-heading mb-3">Butuh keputusanmu</h3>
                        <div class="space-y-3.5 text-xs">
                            <div class="space-y-0.5">
                                <p class="font-extrabold text-revRed">3 pengajuan blacklist</p>
                                <p class="text-neutral-500 text-[11px]">Tinjau alasan & bukti sebelum menyetujui.</p>
                            </div>
                            <div class="space-y-0.5">
                                <p class="font-extrabold text-revRed">1 pencairan honor &bull; Rp800.000</p>
                                <p class="text-neutral-500 text-[11px]">Tugas selesai, pengembalian alat terverifikasi.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 pt-3 border-t border-neutral-100">
                        <button type="button" onclick="switchOwnerTab('blacklist')" class="px-5 py-2.5 rounded-full border border-neutral-300 text-neutral-800 text-xs font-bold hover:bg-neutral-50 transition">Tinjau blacklist</button>
                        <button type="button" onclick="switchOwnerTab('crews')" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs transition">Tinjau honor</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 2. PENGELUARAN KAS (Figma Frame 173:65)    -->
        <!-- ========================================== -->
        <section id="owner-tab-expenses" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pengeluaran kas toko</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Catat biaya operasional dan pembelian aset dengan bukti yang jelas.</p>
            </div>

            <!-- Verified Owner Banner -->
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 font-semibold">
                Akun Owner terverifikasi &bull; Hanya Owner yang dapat menyimpan pengeluaran.
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Form Catat Pengeluaran Baru (8 cols) -->
                <div class="lg:col-span-8 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Catat pengeluaran baru</h2>
                        <span class="text-[10px] text-amber-700 font-semibold">Belum disimpan</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Tanggal pengeluaran *</label>
                            <input type="text" value="20 November 2026" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs font-semibold text-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Kategori *</label>
                            <select class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                <option selected>Listrik</option>
                                <option>Sewa ruko</option>
                                <option>Gaji staf</option>
                                <option>Servis alat</option>
                                <option>Pembelian aset baru</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Nominal *</label>
                            <input type="text" value="Rp 750.000" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs font-bold text-neutral-900">
                        </div>
                        <div>
                            <label class="block text-xs text-neutral-600 mb-1">Sumber dana *</label>
                            <select class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-900">
                                <option selected>Bank BCA toko</option>
                                <option>Kas Tunai Toko</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-neutral-600 mb-1">Penerima / vendor *</label>
                        <input type="text" value="PLN &bull; ID pelanggan 5352 1482 001" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>

                    <div>
                        <label class="block text-xs text-neutral-600 mb-1">Keterangan *</label>
                        <input type="text" value="Pembayaran listrik studio bulan November 2026" class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs text-neutral-900">
                    </div>

                    <div>
                        <label class="block text-xs text-neutral-600 mb-1">Bukti pembayaran *</label>
                        <div class="flex items-center justify-between p-3 rounded-xl border border-neutral-200 bg-neutral-50 text-xs">
                            <span class="font-mono text-neutral-800">bukti-listrik-november.pdf (PDF &bull; 248 KB)</span>
                            <button type="button" class="px-4 py-1 rounded-full border border-neutral-300 text-xs font-semibold hover:bg-neutral-100">Ganti</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-neutral-100">
                        <button type="button" class="px-5 py-2.5 rounded-full border border-neutral-300 text-neutral-800 text-xs font-bold hover:bg-neutral-50">Batal</button>
                        <button type="button" class="px-5 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs">Simpan pengeluaran</button>
                    </div>
                </div>

                <!-- Right: Ringkasan & Dampak (4 cols) -->
                <div class="lg:col-span-4 space-y-4">
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Ringkasan pengeluaran</h2>
                        <p class="text-3xl font-black text-revRed font-heading">Rp750.000</p>
                        <div class="space-y-1 text-xs text-neutral-600 border-t border-neutral-100 pt-3">
                            <p>Listrik &bull; 20 November 2026</p>
                            <p><span class="text-neutral-400">Kategori:</span> Operasional</p>
                            <p><span class="text-neutral-400">Metode:</span> Transfer bank</p>
                            <p><span class="text-neutral-400">Dicatat oleh:</span> Owner - Pemilik Usaha</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-xs text-amber-900 space-y-1">
                            <p class="font-bold">Dampak pada arus kas November</p>
                            <p>Kas keluar: Rp26 jt &rarr; <strong class="text-neutral-900">Rp26,75 jt</strong></p>
                            <p>Kas bersih: Rp26 jt &rarr; <strong class="text-revRed font-bold">Rp25,25 jt</strong></p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-revBorder p-5 shadow-xs text-xs space-y-1 text-neutral-500">
                        <p class="font-bold text-neutral-900">Perlindungan akses Owner</p>
                        <p class="text-[11px] leading-relaxed">Penyimpanan oleh akun selain Owner ditolak oleh database. Aturan: <code class="font-mono text-revRed">trg_check_expense_role</code></p>
                    </div>
                </div>
            </div>

            <!-- Tabel Pengeluaran Terakhir -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Pengeluaran terakhir</h2>
                    <button type="button" class="px-4 py-1.5 rounded-full border border-neutral-300 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">Lihat buku kas</button>
                </div>
                <table class="w-full text-left text-xs">
                    <tbody class="divide-y divide-neutral-100">
                        <tr class="hover:bg-neutral-50/50">
                            <td class="py-3.5 px-5 text-neutral-500">19 Nov 2026</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900">Servis alat &bull; Cleaning FX6</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900 text-right">Rp600.000</td>
                            <td class="py-3.5 px-5 text-neutral-400 text-right">Owner</td>
                        </tr>
                        <tr class="hover:bg-neutral-50/50">
                            <td class="py-3.5 px-5 text-neutral-500">15 Nov 2026</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900">Honor kru &bull; #JOB-1114</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900 text-right">Rp900.000</td>
                            <td class="py-3.5 px-5 text-neutral-400 text-right">Otomatis dari pencairan</td>
                        </tr>
                        <tr class="hover:bg-neutral-50/50">
                            <td class="py-3.5 px-5 text-neutral-500">15 Nov 2026</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900">Gaji staf &bull; November</td>
                            <td class="py-3.5 px-5 font-bold text-neutral-900 text-right">Rp6.000.000</td>
                            <td class="py-3.5 px-5 text-neutral-400 text-right">Owner</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 3. BLACKLIST PELANGGAN (Frame 173:108)     -->
        <!-- ========================================== -->
        <section id="owner-tab-blacklist" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Otorisasi blacklist pelanggan</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Tinjau pengajuan sanksi dari kasir berdasarkan riwayat transaksi dan bukti.</p>
            </div>

            <!-- 3 Stat Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Menunggu keputusan</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">3</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Belum ada pembatasan baru</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Approved</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">1</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Sanksi telah disetujui Owner</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Rejected</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">1</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pengajuan ditolak Owner</p>
                </div>
            </div>

            <!-- Tabel Pengajuan Sanksi -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Pengajuan sanksi</h2>
                    <div class="flex items-center gap-3">
                        <input type="text" placeholder="Cari pelanggan / transaksi" class="px-3.5 py-1.5 rounded-xl border border-neutral-200 text-xs">
                        <select class="px-3 py-1.5 rounded-xl border border-neutral-200 bg-white text-xs"><option>Semua status</option></select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-5 font-mono">Pengajuan</th>
                                <th class="py-3 px-5">Pelanggan</th>
                                <th class="py-3 px-5">Alasan pengajuan</th>
                                <th class="py-3 px-5">Kasir</th>
                                <th class="py-3 px-5">Status</th>
                                <th class="py-3 px-5">Diajukan</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr class="bg-red-50/30 hover:bg-red-50/60 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-neutral-700">#BL-0021</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Aditya Saputra <span class="text-neutral-400 font-normal">#RP-1038</span></td>
                                <td class="py-3.5 px-5 text-neutral-600">Kerusakan alat; klaim belum dilunasi</td>
                                <td class="py-3.5 px-5 text-neutral-600">Dina / Kasir</td>
                                <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span></td>
                                <td class="py-3.5 px-5 text-neutral-500">20 Nov, 09.15</td>
                                <td class="py-3.5 px-5 text-right text-revRed font-bold cursor-pointer">Tinjau</td>
                            </tr>
                            <tr class="hover:bg-neutral-50/50 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-neutral-700">#BL-0020</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Bayu Ramadhan <span class="text-neutral-400 font-normal">#RP-1035</span></td>
                                <td class="py-3.5 px-5 text-neutral-600">Terlambat 3 hari; tidak dapat dihubungi</td>
                                <td class="py-3.5 px-5 text-neutral-600">Dina / Kasir</td>
                                <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span></td>
                                <td class="py-3.5 px-5 text-neutral-500">19 Nov, 16.40</td>
                                <td class="py-3.5 px-5 text-right font-semibold text-neutral-600 cursor-pointer">Detail</td>
                            </tr>
                            <tr class="hover:bg-neutral-50/50 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-neutral-700">#BL-0018</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Yoga Pranata <span class="text-neutral-400 font-normal">#RP-1022</span></td>
                                <td class="py-3.5 px-5 text-neutral-600">Unit belum dikembalikan setelah tenggat</td>
                                <td class="py-3.5 px-5 text-neutral-600">Fajar / Kasir</td>
                                <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Approved</span></td>
                                <td class="py-3.5 px-5 text-neutral-500">17 Nov, 14.10</td>
                                <td class="py-3.5 px-5 text-right font-semibold text-neutral-600 cursor-pointer">Detail</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detail Otorisasi Case Drawer -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                        <div>
                            <h2 class="text-base font-bold text-neutral-900 font-heading">#BL-0021 &bull; Aditya Saputra</h2>
                            <p class="text-xs text-neutral-400 font-mono mt-0.5">Pesanan #RP-1038 &bull; Paket Bioskop FX6 &bull; Kembali 19 Nov 2026</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span>
                    </div>

                    <div class="space-y-1 text-xs">
                        <p class="font-bold text-neutral-800">Kronologi dari kasir</p>
                        <p class="text-neutral-600 leading-relaxed bg-neutral-50 p-3.5 rounded-xl border border-neutral-100">
                            Filter lensa kembali retak. Pelanggan telah dihubungi pada 19 dan 20 November, tetapi klaim Rp1.800.000 belum dilunasi. Mohon peninjauan sanksi.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl border border-neutral-200 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-mono font-bold text-neutral-900">BA-1038.pdf &bull; foto-filter.jpg</p>
                            <p class="text-[11px] text-neutral-400">Berita acara & foto kerusakan &bull; 2 lampiran</p>
                        </div>
                        <button type="button" class="px-4 py-1.5 rounded-full border border-neutral-300 text-xs font-semibold hover:bg-neutral-50">Lihat bukti</button>
                    </div>
                </div>

                <div class="lg:col-span-4 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Keputusan Owner</h2>
                    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                        <p class="font-bold">Approved membatasi penyewaan baru.</p>
                        <p class="text-neutral-600 mt-0.5">Rejected menolak usulan ini. Tagihan yang belum lunas tidak otomatis dihapus.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Alasan keputusan *</label>
                        <textarea rows="3" placeholder="Tulis dasar persetujuan atau penolakan..." class="w-full px-3.5 py-2.5 rounded-xl border border-neutral-200 text-xs"></textarea>
                    </div>
                    <div class="space-y-2">
                        <button type="button" class="w-full py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs">Setujui Blacklist (Approved)</button>
                        <button type="button" class="w-full py-2.5 rounded-full border border-neutral-300 text-neutral-700 text-xs font-semibold hover:bg-neutral-50">Tolak (Rejected)</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 4. HONOR KRU (Figma Frame 173:151)         -->
        <!-- ========================================== -->
        <!-- Tab: Portofolio Klien B2B & Production House (View v_corporate_client_portfolio) -->
        <section id="owner-tab-corporate" class="owner-tab-pane space-y-6 hidden">
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-neutral-100 gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-neutral-900 flex items-center gap-2">
                            <span>Portofolio Klien Rekanan B2B & Production House</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-xs font-bold font-mono">SQL View: v_corporate_client_portfolio</span>
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Segmentasi klien korporasi, rumah produksi, dan agensi yang menyewa dengan garansi Purchase Order (PO) resmi.</p>
                    </div>
                </div>

                @if($corporatePortfolio->isEmpty())
                    <div class="py-12 text-center text-xs text-neutral-400">
                        Belum ada profil klien kategori Production House / Corporate yang terdaftar.
                    </div>
                @else
                    <div class="overflow-x-auto mt-4">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 text-neutral-500 text-[11px] uppercase tracking-wider bg-neutral-50/50">
                                    <th class="py-3 px-3">Instansi / PH</th>
                                    <th class="py-3 px-3">Kategori</th>
                                    <th class="py-3 px-3">PIC & Kontak</th>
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
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                                    ✓ Terverifikasi
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                                                    Menunggu Review
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-center font-bold text-neutral-900">{{ $corp->total_orders }}x</td>
                                        <td class="py-3 px-3 text-right font-black text-emerald-700">Rp {{ number_format($corp->total_business_volume, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 text-right font-black {{ $corp->outstanding_balance > 0 ? 'text-amber-700' : 'text-neutral-400' }}">
                                            Rp {{ number_format($corp->outstanding_balance, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section id="owner-tab-crews" class="owner-tab-pane space-y-6 hidden">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Pencairan honor kru</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-1">Otorisasi honor tugas selesai dan pantau pencatatannya ke buku kas toko.</p>
            </div>

            <!-- 3 Stat KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Menunggu pencairan</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">Rp800.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">1 tugas selesai &bull; 1 kru</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Sudah dicairkan</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">Rp2.400.000</p>
                    <p class="text-[11px] text-neutral-400 mt-1">3 pembayaran bulan November</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Tugas selesai</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">4</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Seluruh pengembalian terverifikasi!</p>
                </div>
            </div>

            <!-- Daftar Tugas Selesai Table -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Daftar tugas selesai</h2>
                    <div class="flex items-center gap-3">
                        <select class="px-3.5 py-1.5 rounded-xl border border-neutral-200 bg-white text-xs"><option>November 2026</option></select>
                        <select class="px-3.5 py-1.5 rounded-xl border border-neutral-200 bg-white text-xs"><option>Semua status</option></select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-5">Kru</th>
                                <th class="py-3 px-5">Job / selesai</th>
                                <th class="py-3 px-5">Honor</th>
                                <th class="py-3 px-5">Validasi alat</th>
                                <th class="py-3 px-5">Status honor</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr class="bg-red-50/30 hover:bg-red-50/60 transition">
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Raka Pratama <span class="block font-normal text-neutral-400 text-[11px]">Kru lapangan</span></td>
                                <td class="py-3.5 px-5 font-medium text-neutral-800">#JOB-1118 &bull; Starlink <span class="block text-neutral-400 text-[11px]">18 Nov &bull; Nusantara Connect</span></td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rp800.000</td>
                                <td class="py-3.5 px-5 text-emerald-600 font-semibold">Terverifikasi</td>
                                <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu</span></td>
                                <td class="py-3.5 px-5 text-right text-revRed font-bold cursor-pointer">Tinjau pencairan</td>
                            </tr>
                            <tr class="hover:bg-neutral-50/50 transition">
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Raka Pratama <span class="block font-normal text-neutral-400 text-[11px]">Operator kamera</span></td>
                                <td class="py-3.5 px-5 font-medium text-neutral-800">#JOB-1114 &bull; FX6 <span class="block text-neutral-400 text-[11px]">14 Nov &bull; Profil brand</span></td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rp900.000</td>
                                <td class="py-3.5 px-5 text-emerald-600 font-semibold">Terverifikasi</td>
                                <td class="py-3.5 px-5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Dibayar</span></td>
                                <td class="py-3.5 px-5 text-right text-neutral-600 font-semibold cursor-pointer">Bukti & buku kas</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detail Payout Card -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-neutral-900 font-heading">#JOB-1118 &bull; Raka Pratama</h2>
                    <p class="text-xs text-neutral-400">Event Nusantara Connect &bull; 18 November 2026 &bull; Starlink</p>
                    <div class="space-y-2 text-xs">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-900 font-semibold">
                            &check; Tugas lapangan selesai (Laporan diserahkan pada 18 Nov, 19.10 WIB)
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-900 font-semibold">
                            &check; Alat kembali & terverifikasi (Starlink STL-001 &bull; Lengkap, tanpa kerusakan)
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-900 font-semibold">
                            &check; Belum pernah dicairkan (Tidak ada transaksi pembayaran untuk tugas ini)
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4 bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Otorisasi pembayaran</h2>
                    <p class="text-3xl font-black text-revRed font-heading">Rp800.000</p>
                    <div class="text-xs text-neutral-600 border-t border-neutral-100 pt-3 space-y-1">
                        <p class="font-bold text-neutral-900">BCA &bull; •••• 4821</p>
                        <p class="text-neutral-500">a.n. Raka Pratama</p>
                        <p class="text-neutral-400 text-[11px]">Sumber dana: Bank BCA toko</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                        <p class="font-bold">Otomatis masuk buku kas keluar</p>
                        <p class="text-neutral-600 mt-0.5">Kategori: Honor kru &bull; Ref: #JOB-1118 &bull; Rp800.000</p>
                    </div>
                    <button type="button" class="w-full py-3 rounded-xl bg-revRed hover:bg-revRedHover text-white text-xs font-bold shadow-xs">Cairkan Honor Kru</button>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 5. UTILISASI ASET (Figma Frame 173:194)    -->
        <!-- ========================================== -->
        <section id="owner-tab-utilization" class="owner-tab-pane space-y-6 hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Produktivitas & utilisasi aset</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Kenali alat paling produktif dan temukan peluang dari aset yang jarang disewa.</p>
                </div>
                <select class="px-4 py-2 rounded-full border border-neutral-300 bg-white text-xs text-neutral-700 font-medium"><option>1–20 Nov 2026</option></select>
            </div>

            <!-- 4 Stat Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Total inventaris</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">96 unit</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Seluruh unit termasuk perawatan</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Sedang disewa</p>
                    <p class="text-3xl font-extrabold text-neutral-900 font-heading mt-1">36 unit</p>
                    <p class="text-[11px] text-neutral-400 mt-1">54 tersedia &bull; 6 dalam perawatan</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Utilisasi periode</p>
                    <p class="text-3xl font-extrabold text-revRed font-heading mt-1">37,5%</p>
                    <p class="text-[11px] text-neutral-400 mt-1">720 / 1.920 unit-hari</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-revBorder shadow-xs">
                    <p class="text-xs text-neutral-500 font-medium">Kontributor utama</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-neutral-900 font-heading mt-1">Paket FX6</p>
                    <p class="text-[11px] text-neutral-400 mt-1">Pendapatan sewa Rp18.000.000</p>
                </div>
            </div>

            <!-- Progress Card -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-neutral-900 font-heading">Utilisasi inventaris toko</h2>
                        <p class="text-3xl font-black text-revRed font-heading mt-1">37,5%</p>
                    </div>
                    <span class="text-xs font-bold text-neutral-700">720 unit-hari disewa dari 1.920 unit-hari inventaris</span>
                </div>
                <div class="w-full bg-neutral-100 rounded-full h-3 overflow-hidden">
                    <div class="bg-revRed h-3 rounded-full" style="width: 37.5%;"></div>
                </div>
                <p class="text-[11px] text-neutral-400">Kapasitas = 96 unit &times; 20 hari. Utilisasi menghitung durasi, bukan jumlah transaksi.</p>
            </div>

            <!-- Ranking Penyewaan Produk Table -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Ranking penyewaan produk</h2>
                    <div class="flex items-center gap-3">
                        <select class="px-3.5 py-1.5 rounded-xl border border-neutral-200 bg-white text-xs"><option>Semua kategori</option></select>
                        <select class="px-3.5 py-1.5 rounded-xl border border-neutral-200 bg-white text-xs"><option>Terbanyak disewa</option></select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-5">Rank</th>
                                <th class="py-3 px-5">Produk / kategori</th>
                                <th class="py-3 px-5">Frekuensi</th>
                                <th class="py-3 px-5">Hari sewa</th>
                                <th class="py-3 px-5">Utilisasi</th>
                                <th class="py-3 px-5">Pendapatan</th>
                                <th class="py-3 px-5 text-right">Evaluasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr>
                                <td class="py-3.5 px-5 font-bold text-neutral-400">01</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Paket Bioskop FX6 <span class="block font-normal text-neutral-400 text-[11px]">Kamera &bull; 1 unit</span></td>
                                <td class="py-3.5 px-5">12 kali</td>
                                <td class="py-3.5 px-5">18 hari</td>
                                <td class="py-3.5 px-5">
                                    <span class="font-bold">90%</span>
                                    <div class="w-24 bg-neutral-100 rounded-full h-1.5 mt-1"><div class="bg-revRed h-1.5 rounded-full" style="width: 90%;"></div></div>
                                </td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rp18.000.000</td>
                                <td class="py-3.5 px-5 text-right font-semibold text-neutral-800">Pertahankan</td>
                            </tr>
                            <tr>
                                <td class="py-3.5 px-5 font-bold text-neutral-400">02</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Sony FE 24–70 mm <span class="block font-normal text-neutral-400 text-[11px]">Lensa &bull; 1 unit</span></td>
                                <td class="py-3.5 px-5">11 kali</td>
                                <td class="py-3.5 px-5">16 hari</td>
                                <td class="py-3.5 px-5">
                                    <span class="font-bold">80%</span>
                                    <div class="w-24 bg-neutral-100 rounded-full h-1.5 mt-1"><div class="bg-revRed h-1.5 rounded-full" style="width: 80%;"></div></div>
                                </td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rp6.400.000</td>
                                <td class="py-3.5 px-5 text-right font-semibold text-neutral-800">Potensi tambah</td>
                            </tr>
                            <tr>
                                <td class="py-3.5 px-5 font-bold text-neutral-400">06</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Camera stabilizer <span class="block font-normal text-neutral-400 text-[11px]">Stabilizer &bull; 1 unit</span></td>
                                <td class="py-3.5 px-5">2 kali</td>
                                <td class="py-3.5 px-5">2 hari</td>
                                <td class="py-3.5 px-5">
                                    <span class="font-bold text-amber-700">10%</span>
                                    <div class="w-24 bg-neutral-100 rounded-full h-1.5 mt-1"><div class="bg-amber-600 h-1.5 rounded-full" style="width: 10%;"></div></div>
                                </td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rp800.000</td>
                                <td class="py-3.5 px-5 text-right font-bold text-amber-700">Perlu strategi</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bottom Insight 2 Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                    <h3 class="text-sm font-extrabold text-neutral-900 font-heading">Perlu perhatian</h3>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between"><span>Camera stabilizer</span><span><strong class="text-amber-700">10%</strong> &bull; 2 hari disewa</span></div>
                        <div class="flex justify-between"><span>Audio recording kit</span><span><strong class="text-amber-700">20%</strong> &bull; 4 hari disewa</span></div>
                        <div class="flex justify-between"><span>Video tripod</span><span><strong class="text-amber-700">25%</strong> &bull; 5 hari disewa</span></div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                    <h3 class="text-sm font-extrabold text-neutral-900 font-heading">Arah keputusan</h3>
                    <div class="text-xs space-y-2 text-neutral-600">
                        <p><strong class="text-neutral-900">Prioritaskan kesiapan FX6 & lensa:</strong> Utilisasi 80–90%: pantau bentrok jadwal sebelum menambah unit.</p>
                        <p><strong class="text-neutral-900">Uji bundling stabilizer:</strong> Utilisasi baru 10%. Coba paket kamera + stabilizer sebelum membeli aset sejenis.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================== -->
        <!-- 6. AUDIT AKTIVITAS (Figma Frame 173:237)   -->
        <!-- ========================================== -->
        <section id="owner-tab-audit" class="owner-tab-pane space-y-6 hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-revRed font-heading tracking-tight">Audit trail explorer</h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">Telusuri siapa mengubah apa, kapan, dan alasan perubahannya.</p>
                </div>
                <button type="button" class="px-5 py-2 rounded-full border border-neutral-300 text-xs font-semibold hover:bg-neutral-50">Ekspor aktivitas</button>
            </div>

            <div class="p-4 rounded-xl bg-neutral-100 border border-neutral-200 text-xs text-neutral-600">
                Riwayat hanya-baca &bull; Perubahan status unit, transaksi, data master, dan otorisasi tersimpan sebagai jejak audit.
            </div>

            <!-- Filter box -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div><label class="block text-neutral-400 mb-1">Periode</label><select class="w-full px-3 py-2 border rounded-xl bg-white"><option>1–20 November 2026</option></select></div>
                    <div><label class="block text-neutral-400 mb-1">Pelaku</label><select class="w-full px-3 py-2 border rounded-xl bg-white"><option>Semua pengguna</option></select></div>
                    <div><label class="block text-neutral-400 mb-1">Aktivitas</label><select class="w-full px-3 py-2 border rounded-xl bg-white"><option>Semua aktivitas</option></select></div>
                    <div><label class="block text-neutral-400 mb-1">Entitas</label><select class="w-full px-3 py-2 border rounded-xl bg-white"><option>Semua entitas</option></select></div>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <input type="text" placeholder="Cari ID transaksi, kode unit, atau nama pengguna..." class="flex-1 px-3.5 py-2 rounded-xl border border-neutral-200 text-xs">
                    <button type="button" class="px-5 py-2 rounded-full border border-neutral-300 text-xs font-semibold">Reset</button>
                    <button type="button" class="px-5 py-2 rounded-full bg-revRed text-white text-xs font-bold shadow-xs">Terapkan filter</button>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Aktivitas terbaru</h2>
                    <span class="text-xs text-neutral-400">6 entri ditampilkan &bull; Waktu WIB</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50/70 text-neutral-500 font-semibold border-b border-neutral-100">
                            <tr>
                                <th class="py-3 px-5">Waktu</th>
                                <th class="py-3 px-5">Pelaku / peran</th>
                                <th class="py-3 px-5">Aktivitas</th>
                                <th class="py-3 px-5">Entitas / referensi</th>
                                <th class="py-3 px-5">Ringkasan perubahan</th>
                                <th class="py-3 px-5 text-right">Hasil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr>
                                <td class="py-3.5 px-5 text-neutral-500 font-mono">20 Nov 2026 09.42.18</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Rani <span class="block font-normal text-neutral-400 text-[11px]">Admin rental</span></td>
                                <td class="py-3.5 px-5">Ubah status unit</td>
                                <td class="py-3.5 px-5 font-mono text-neutral-700">CAM-FX6-01</td>
                                <td class="py-3.5 px-5 text-neutral-700">Tersedia &rarr; Perawatan</td>
                                <td class="py-3.5 px-5 text-right"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Berhasil</span></td>
                            </tr>
                            <tr>
                                <td class="py-3.5 px-5 text-neutral-500 font-mono">20 Nov 2026 09.20.06</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Dina <span class="block font-normal text-neutral-400 text-[11px]">Kasir</span></td>
                                <td class="py-3.5 px-5">Batalkan transaksi</td>
                                <td class="py-3.5 px-5 font-mono text-neutral-700">#RP-1042</td>
                                <td class="py-3.5 px-5 text-neutral-700">Dikonfirmasi &rarr; Dibatalkan</td>
                                <td class="py-3.5 px-5 text-right"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Berhasil</span></td>
                            </tr>
                            <tr>
                                <td class="py-3.5 px-5 text-neutral-500 font-mono">17 Nov 2026 15.30.11</td>
                                <td class="py-3.5 px-5 font-bold text-neutral-900">Pemilik Usaha <span class="block font-normal text-neutral-400 text-[11px]">Owner</span></td>
                                <td class="py-3.5 px-5">Otorisasi blacklist</td>
                                <td class="py-3.5 px-5 font-mono text-neutral-700">#BL-0018</td>
                                <td class="py-3.5 px-5 text-neutral-700">Pending &rarr; Approved</td>
                                <td class="py-3.5 px-5 text-right"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Berhasil</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detail Aktivitas Drawer -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                    <h2 class="text-sm font-bold text-neutral-900 font-heading">Detail aktivitas &bull; #AUD-20482</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Berhasil</span>
                </div>
                <div class="text-xs text-neutral-600 space-y-1">
                    <p><strong>Rani &bull; Admin rental</strong></p>
                    <p class="text-neutral-400">20 Nov 2026, 09.42.18 WIB &bull; Unit: CAM-FX6-01 &bull; Referensi: REQ-20482</p>
                </div>
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                        <p class="text-[10px] text-emerald-800 font-bold uppercase">Sebelum</p>
                        <p class="text-base font-extrabold text-emerald-900 mt-1">Tersedia</p>
                        <p class="text-[11px] text-emerald-700">Siap dipinjam</p>
                    </div>
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                        <p class="text-[10px] text-amber-800 font-bold uppercase">Sesudah</p>
                        <p class="text-base font-extrabold text-amber-900 mt-1">Perawatan</p>
                        <p class="text-[11px] text-amber-700">Tidak dapat dipinjam</p>
                    </div>
                </div>
                <p class="text-xs text-neutral-600 bg-neutral-50 p-3 rounded-xl border border-neutral-100">
                    Alasan perubahan: Pemeriksaan lanjutan setelah laporan kerusakan filter pada pengembalian #RP-1038.
                </p>
            </div>
        </section>

        <!-- Laporan Tambahan: Produk Terlaris & Klaim -->
        <section id="owner-tab-topproducts" class="owner-tab-pane space-y-6 hidden">
            <h2 class="text-xl font-bold text-revText font-heading">Peringkat 10 Alat Terlaris & Kontribusi Omset</h2>
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-x-auto p-4">
                <p class="text-xs text-neutral-500">Omset dihitung otomatis dari transaksi lunas.</p>
            </div>
        </section>

        <section id="owner-tab-claims" class="owner-tab-pane space-y-6 hidden">
            <h2 class="text-xl font-bold text-revText font-heading">Rekapitulasi Klaim Kerusakan & Kompensasi Weekend</h2>
            <div class="bg-white rounded-2xl border border-revBorder shadow-xs overflow-x-auto p-4">
                <p class="text-xs text-neutral-500">Kompensasi opportunity loss dihitung otomatis saat terjadi insiden pada weekend.</p>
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
</script>
@endsection
