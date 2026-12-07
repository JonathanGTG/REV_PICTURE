@extends('layouts.app')

@section('title', 'Detail Pengembalian ' . $order->order_code . ' — REVPICTURES')

@section('content')
    @php
        $activeSubRentals = $order->rentals->filter(fn($r) => in_array($r->status, ['active_rented', 'partial_return'], true));
        $isActiveReturn = $activeSubRentals->isNotEmpty();
        $isCompletedReturn = !$isActiveReturn && $order->rentals->contains(fn($r) => $r->status === 'completed');

        $customerName = $order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'Pelanggan';
        $customerPhone = $order->customerProfile->phone_whatsapp ?? $order->walkin_customer_phone ?? '-';
        $customerIg = $order->customerProfile->instagram_handle ?? $order->walkin_instagram ?? '-';
        $customerNik = $order->customerProfile->nik ?? '-';
        $isB2B = $order->customerProfile && $order->customerProfile->isB2B();

        $earliestStart = $order->rentals->min('start_at');
        $latestDue = $order->rentals->max('due_at');
        $latestReturned = $order->rentals->max('returned_at');

        $heldCollaterals = $order->collaterals->where('status', 'held_at_store')->values();
        $allCollaterals = $order->collaterals;

        $docLabels = [
            'ktp' => 'KTP Asli',
            'sim' => 'SIM A / C Asli',
            'kk' => 'Kartu Keluarga (KK)',
            'stnk' => 'STNK Kendaraan',
            'bpkb' => 'BPKB Kendaraan',
            'ijazah' => 'Ijazah Asli',
            'paspor' => 'Paspor Asli',
            'npwp' => 'NPWP Fisik',
        ];
    @endphp

    <!-- Top Breadcrumb -->
    <nav class="flex items-center justify-between gap-2 text-xs text-revSubtext mb-5 flex-wrap">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.dashboard', ['tab' => 'return']) }}" class="text-revRed font-bold hover:underline transition">
                &larr; Kembali ke Daftar Pengembalian Admin
            </a>
            <span>/</span>
            <span class="text-revText font-bold">{{ $order->order_code }}</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('orders.show', $order->order_code) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-neutral-300 hover:bg-neutral-50 text-neutral-700 font-semibold text-xs transition">
                Lihat Detail Pesanan &amp; Invoice
            </a>
        </div>
    </nav>

    <!-- Header Info Penyewa & Jadwal -->
    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <div class="flex items-center gap-2 mb-1.5 text-xs text-revSubtext">
                <span class="font-bold">Kode Booking:</span>
                <span class="font-mono font-bold text-revText bg-neutral-100 px-2 py-0.5 rounded">{{ $order->order_code }}</span>
                <span>&bull;</span>
                <span>Total Sewa Awal: <strong class="text-revText">Rp {{ number_format($order->total_amount, 0, ',', '.') }} (Lunas)</strong></span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-revText tracking-tight">
                    Inspeksi &amp; Penyelesaian Pengembalian
                </h1>
                @if($isActiveReturn)
                    <span class="px-3 py-1 rounded-full bg-sky-50 text-sky-800 border border-sky-200 text-xs font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
                        Sedang Disewa — Menunggu Pengembalian
                    </span>
                @elseif($isCompletedReturn)
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Pengembalian Selesai
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold">
                        Belum Diserahterimakan ke Penyewa
                    </span>
                @endif
            </div>

            <div class="text-xs text-revSubtext mt-2 flex flex-wrap gap-x-4 gap-y-1">
                <span>Penyewa: <strong class="text-revText">{{ $customerName }}</strong></span>
                <span>NIK: <strong class="text-revText font-mono">{{ $customerNik }}</strong></span>
                <span>WhatsApp: <strong class="text-revText font-mono">{{ $customerPhone }}</strong></span>
                <span>Instagram: <strong class="text-revText">{{ $customerIg }}</strong></span>
                @if($isB2B)
                    <span>Instansi/PH: <strong class="text-revRed">{{ $order->customerProfile->company_name ?? '-' }}</strong></span>
                @endif
            </div>
        </div>

        <div class="md:text-right border-t md:border-t-0 pt-4 md:pt-0 space-y-1 text-xs">
            <div>
                <span class="text-neutral-400">Jadwal Ambil:</span>
                <strong class="text-neutral-800">{{ $earliestStart ? \Carbon\Carbon::parse($earliestStart)->format('d M Y, H:i') . ' WIB' : '-' }}</strong>
            </div>
            <div>
                <span class="text-neutral-400">Batas Kembali:</span>
                <strong class="text-revRed">{{ $latestDue ? \Carbon\Carbon::parse($latestDue)->format('d M Y, H:i') . ' WIB' : '-' }}</strong>
            </div>
            @if($isCompletedReturn && $latestReturned)
                <div>
                    <span class="text-neutral-400">Dikembalikan Pada:</span>
                    <strong class="text-emerald-700">{{ \Carbon\Carbon::parse($latestReturned)->format('d M Y, H:i') . ' WIB' }}</strong>
                </div>
            @endif
        </div>
    </div>

    @if($isActiveReturn)
        <!-- ================================================================ -->
        <!-- FORM AKTIF: CEKLIS RINCI TIAP BARANG, DOKUMEN, DENDA & SELESAI    -->
        <!-- ================================================================ -->
        <form action="{{ route('admin.returns.complete', $order->order_code) }}" method="POST" id="return-complete-form">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- KOLOM KIRI (8 Cols): Ceklis Tiap Item Terpisah + Ceklis Dokumen Kembali -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- 1. CEKLIS RINCI TIAP BARANG & KELENGKAPAN SECARA TERPISAH -->
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-neutral-100">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base font-extrabold text-revText font-heading">
                                        1. Ceklis Barang yang Dikembalikan &amp; Kondisi Fisik
                                    </h2>
                                    <span class="px-2.5 py-0.5 rounded-full bg-neutral-100 text-neutral-700 text-[11px] font-bold">
                                        {{ count($returnChecklistItems) }} Item Terpisah
                                    </span>
                                </div>
                                <p class="text-xs text-neutral-500 mt-0.5">
                                    Setiap unit utama dan kelengkapannya dipisah satu per satu. Ceklis barang yang kembali lalu pilih status <strong>Bagus</strong> atau <strong>Rusak</strong>.
                                </p>
                            </div>
                            <button type="button" onclick="checkAllReturnedItems()" class="px-3.5 py-1.5 rounded-full border border-neutral-300 hover:bg-neutral-50 text-xs font-bold text-neutral-700 transition cursor-pointer">
                                &check; Ceklis Semua Barang
                            </button>
                        </div>

                        <div class="space-y-2">
                            @foreach($returnChecklistItems as $item)
                                @php
                                    $itemKey = $item['key'];
                                    $oldCond = old("item_conditions.{$itemKey}", 'good');
                                    $oldChecked = is_array(old('returned_items')) ? in_array($itemKey, old('returned_items'), true) : true;
                                @endphp
                                <div class="rounded-xl border {{ $item['is_main'] ? 'border-neutral-300 bg-white shadow-2xs p-3.5 mt-3 first:mt-0' : 'border-neutral-200/90 bg-neutral-50/70 px-3.5 py-2.5 ml-3 sm:ml-6' }} space-y-2.5 transition" id="item-card-{{ $itemKey }}">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                        <!-- Checkbox Item Terpisah -->
                                        <label class="flex items-center gap-2.5 cursor-pointer select-none min-w-0">
                                            <input
                                                type="checkbox"
                                                name="returned_items[]"
                                                value="{{ $itemKey }}"
                                                {{ $oldChecked ? 'checked' : '' }}
                                                class="item-return-checkbox w-4 h-4 rounded text-revRed focus:ring-revRed shrink-0"
                                            >
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="{{ $item['is_main'] ? 'font-extrabold text-sm text-neutral-900' : 'font-semibold text-xs text-neutral-800' }}">
                                                        {{ $item['label'] }}
                                                    </span>
                                                    @if($item['is_main'])
                                                        <span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-mono text-[10px] font-bold">
                                                            {{ $item['unit_code'] }}
                                                        </span>
                                                        <span class="px-2 py-0.5 rounded-full bg-revRedLight text-revRed text-[10px] font-extrabold">
                                                            Unit Utama
                                                        </span>
                                                    @else
                                                        <span class="px-1.5 py-0.5 rounded bg-white border border-neutral-200 text-neutral-500 font-mono text-[10px] font-medium">
                                                            Kelengkapan &bull; {{ $item['unit_code'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </label>

                                        <!-- Pilihan Status per Item: Bagus vs Rusak -->
                                        <div class="flex items-center gap-1.5 shrink-0 pl-6 sm:pl-0">
                                            <label class="cursor-pointer">
                                                <input
                                                    type="radio"
                                                    name="item_conditions[{{ $itemKey }}]"
                                                    value="good"
                                                    {{ $oldCond === 'good' ? 'checked' : '' }}
                                                    onchange="toggleItemDamagePanel('{{ $itemKey }}', this.value)"
                                                    class="peer sr-only"
                                                >
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-neutral-300 bg-white text-[11px] font-bold text-neutral-600 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Bagus
                                                </span>
                                            </label>

                                            <label class="cursor-pointer">
                                                <input
                                                    type="radio"
                                                    name="item_conditions[{{ $itemKey }}]"
                                                    value="damaged"
                                                    {{ $oldCond === 'damaged' ? 'checked' : '' }}
                                                    onchange="toggleItemDamagePanel('{{ $itemKey }}', this.value)"
                                                    class="peer sr-only item-condition-damaged-radio"
                                                    data-item-key="{{ $itemKey }}"
                                                >
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-neutral-300 bg-white text-[11px] font-bold text-neutral-600 peer-checked:border-revRed peer-checked:bg-rose-50 peer-checked:text-revRed transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-revRed"></span>
                                                    Rusak
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Panel Detail Kerusakan / Kehilangan Khusus Item Ini -->
                                    <div id="damage-panel-{{ $itemKey }}" class="{{ $oldCond === 'damaged' ? '' : 'hidden' }} pt-3 border-t border-rose-200 bg-rose-50/60 p-3.5 rounded-xl space-y-3">
                                        <p class="text-[11px] font-extrabold text-revRed uppercase tracking-wider">
                                            Detail Masalah: {{ $item['label'] }} ({{ $item['unit_code'] }})
                                        </p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Kategori Kerusakan / Kehilangan</label>
                                                <select name="item_incident_types[{{ $itemKey }}]" class="w-full px-3 py-2 rounded-xl border border-neutral-300 bg-white text-xs font-semibold text-neutral-800">
                                                    @if($item['is_main'])
                                                        <option value="minor_damage">Kerusakan Ringan / Lecet</option>
                                                        <option value="heavy_damage">Kerusakan Berat / Fungsi Mati</option>
                                                        <option value="water_damage_actioncam">Terkena Air / Cairan</option>
                                                        <option value="lost_item">Unit Hilang</option>
                                                    @else
                                                        <option value="missing_component">Hilang / Tidak Kembali</option>
                                                        <option value="minor_damage">Rusak Ringan / Lecet / Retak</option>
                                                        <option value="heavy_damage">Rusak Berat / Patah / Mati</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Biaya Ganti Rugi Item Ini (Rp)</label>
                                                <input
                                                    type="number"
                                                    name="item_damage_fees[{{ $itemKey }}]"
                                                    value="{{ old("item_damage_fees.{$itemKey}", 0) }}"
                                                    min="0"
                                                    step="5000"
                                                    oninput="recalculateReturnTotals()"
                                                    class="damage-fee-input w-full px-3 py-2 rounded-xl border border-neutral-300 bg-white text-xs font-bold text-neutral-900"
                                                    data-item-key="{{ $itemKey }}"
                                                >
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-neutral-700 mb-1">Catatan Kondisi Item</label>
                                            <input
                                                type="text"
                                                name="item_notes[{{ $itemKey }}]"
                                                value="{{ old("item_notes.{$itemKey}") }}"
                                                placeholder="Contoh: Tutup lensa hilang / retak di bagian pengait..."
                                                class="w-full px-3 py-2 rounded-xl border border-neutral-300 bg-white text-xs text-neutral-900"
                                            >
                                        </div>
                                        @if($item['is_main'])
                                            <p class="text-[11px] font-bold text-revRed bg-white/80 px-3 py-2 rounded-xl border border-rose-200">
                                                &bull; Karena ini <strong>Unit Utama</strong>, unit fisik <span class="font-mono">{{ $item['unit_code'] }}</span> otomatis ditarik dari stok <em>Ready</em> di Katalog sampai selesai diperbaiki.
                                            </p>
                                        @else
                                            <label class="flex items-start gap-2.5 cursor-pointer bg-white/80 px-3 py-2.5 rounded-xl border border-rose-200 text-xs select-none">
                                                <input
                                                    type="checkbox"
                                                    name="item_disable_stock[{{ $itemKey }}]"
                                                    value="1"
                                                    checked
                                                    class="mt-0.5 rounded text-revRed focus:ring-revRed"
                                                >
                                                <span class="text-neutral-800 font-semibold leading-snug">
                                                    Alat utama (<span class="font-mono">{{ $item['unit_code'] }}</span>) ikut <strong>tidak bisa dipakai sewa sementara</strong> &mdash; otomatis kurangi stok <em>Ready</em> di Katalog.
                                                    <span class="block text-[10px] text-neutral-500 font-normal mt-0.5">Lepas centang hanya jika toko punya cadangan kelengkapan ini sehingga unit tetap siap disewa.</span>
                                                </span>
                                            </label>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. CEKLIS DOKUMEN JAMINAN YANG DIKEMBALIKAN KE USER -->
                    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-neutral-100">
                            <div>
                                <h2 class="text-base font-extrabold text-revText font-heading">
                                    2. Ceklis Dokumen yang Dikembalikan ke Penyewa
                                </h2>
                                <p class="text-xs text-neutral-500 mt-0.5">
                                    Ceklis dokumen jaminan fisik asli milik penyewa yang diserahkan kembali saat pengembalian alat selesai.
                                </p>
                            </div>
                            @if($heldCollaterals->isNotEmpty())
                                <button type="button" onclick="checkAllReturnedDocs()" class="px-3.5 py-1.5 rounded-full border border-neutral-300 hover:bg-neutral-50 text-xs font-bold text-neutral-700 transition cursor-pointer">
                                    &check; Ceklis Semua Dokumen
                                </button>
                            @endif
                        </div>

                        <!-- Opsi Penahanan Dokumen Bila Ada Klaim Kerusakan Belum Dibayar -->
                        <div id="damage-settlement-box" class="hidden p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-2 text-xs">
                            <p class="font-bold text-amber-900">Terdapat biaya ganti rugi kerusakan barang:</p>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <label class="flex items-center gap-2 cursor-pointer font-semibold text-neutral-800">
                                    <input type="radio" name="damage_settlement_status" value="settled_now" checked onchange="recalculateReturnTotals()" class="text-revRed focus:ring-revRed">
                                    <span>Dibayar lunas sekarang (Dokumen dikembalikan)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-semibold text-amber-900">
                                    <input type="radio" name="damage_settlement_status" value="unpaid_hold_docs" onchange="recalculateReturnTotals()" class="text-revRed focus:ring-revRed">
                                    <span>Belum lunas (Tahan dokumen jaminan sementara)</span>
                                </label>
                            </div>
                        </div>

                        @if($heldCollaterals->isEmpty())
                            <div class="p-4 rounded-xl bg-neutral-50 border border-neutral-200 text-xs text-neutral-600">
                                @if($isB2B)
                                    Pesanan Korporat / Production House menggunakan garansi Surat Tugas / PO resmi (tidak ada dokumen fisik pribadi yang ditahan di toko).
                                @else
                                    Tidak ada dokumen jaminan berstatus ditahan untuk pesanan ini.
                                @endif
                            </div>
                        @else
                            <div id="collateral-checklist-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($heldCollaterals as $col)
                                    @php
                                        $oldColChecked = is_array(old('returned_collaterals')) ? in_array($col->id, old('returned_collaterals')) : true;
                                    @endphp
                                    <label class="flex items-start gap-3 p-3.5 rounded-xl border border-neutral-200 hover:border-emerald-500 bg-neutral-50/50 cursor-pointer transition select-none">
                                        <input
                                            type="checkbox"
                                            name="returned_collaterals[]"
                                            value="{{ $col->id }}"
                                            {{ $oldColChecked ? 'checked' : '' }}
                                            class="doc-return-checkbox mt-0.5 w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500"
                                        >
                                        <div class="text-xs">
                                            <p class="font-extrabold text-neutral-900">
                                                {{ $docLabels[$col->document_type] ?? strtoupper($col->document_type) }}
                                            </p>
                                            <p class="text-[11px] text-neutral-500 font-mono mt-0.5">{{ $col->document_number }}</p>
                                            <p class="text-[10px] text-neutral-400">a.n. {{ $col->holder_name }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <p id="collateral-hold-warning" class="hidden text-[11px] font-bold text-amber-800 bg-amber-50 p-3 rounded-xl border border-amber-200">
                                Sesuai aturan sistem, dokumen jaminan akan otomatis ditahan sementara (<em>Retained Dispute</em>) hingga klaim kerusakan dilunasi.
                            </p>
                        @endif
                    </div>

                </div>

                <!-- KOLOM KANAN (4 Cols): Pencatatan Denda Terlambat & Tombol Selesai -->
                <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto lg:pr-1">
                    <div class="bg-white rounded-2xl border-2 border-neutral-900 p-5 shadow-md space-y-4">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full bg-neutral-900 text-white text-[10px] font-black uppercase tracking-wider">Langkah Akhir</span>
                            <h2 class="text-base font-extrabold text-revText mt-2">
                                3. Pencatatan Denda &amp; Penyelesaian
                            </h2>
                        </div>

                        <!-- Info Status Keterlambatan Real-Time -->
                        @if($totalHoursLate > 0)
                            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-1 text-xs">
                                <div class="flex items-center justify-between font-extrabold text-revRed">
                                    <span>Terlambat {{ $totalHoursLate }} Jam</span>
                                    <span>10% / Jam</span>
                                </div>
                                <p class="text-[11px] text-rose-900">
                                    Estimasi denda otomatis sistem: <strong>Rp {{ number_format($autoLateFee, 0, ',', '.') }}</strong>
                                </p>
                            </div>
                        @else
                            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-bold flex items-center gap-2">
                                <span>&check;</span>
                                <span>Pengembalian Tepat Waktu (0 Jam Terlambat)</span>
                            </div>
                        @endif

                        <!-- Input Denda Keterlambatan (Otomatis terkunci jika pengembalian tepat waktu) -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="late-fee-input" class="text-xs font-extrabold text-neutral-800">
                                    Nominal Denda Terlambat (Rp)
                                </label>
                                @if($autoLateFee > 0)
                                    <button type="button" onclick="document.getElementById('late-fee-input').value = {{ (int) round($autoLateFee) }}; recalculateReturnTotals();" class="text-[10px] font-bold text-revRed hover:underline cursor-pointer">
                                        Isi Otomatis
                                    </button>
                                @elseif($totalHoursLate <= 0)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Terkunci (Tepat Waktu)</span>
                                @endif
                            </div>
                            <input
                                type="number"
                                id="late-fee-input"
                                name="late_fee_amount"
                                value="{{ $totalHoursLate > 0 ? old('late_fee_amount', (int) round($autoLateFee)) : 0 }}"
                                min="0"
                                step="5000"
                                {{ $totalHoursLate <= 0 ? 'readonly tabindex=-1' : '' }}
                                oninput="recalculateReturnTotals()"
                                class="w-full px-3.5 py-2.5 rounded-xl border text-sm font-black {{ $totalHoursLate <= 0 ? 'border-neutral-200 bg-neutral-100 text-neutral-400 cursor-not-allowed' : 'border-neutral-300 text-revRed focus:border-revRed focus:ring-revRed' }}"
                            >
                            <p class="text-[10px] text-neutral-400">
                                {{ $totalHoursLate <= 0 ? 'Pengembalian tepat waktu — denda terlambat otomatis dikunci Rp 0.' : 'Isi 0 apabila denda keterlambatan dibebaskan oleh kebijakan toko.' }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Pengembalian / Denda (Opsional)</label>
                            <input
                                type="text"
                                name="late_fee_notes"
                                value="{{ old('late_fee_notes') }}"
                                placeholder="Contoh: Terlambat karena macet, denda lunas..."
                                class="w-full px-3.5 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-800"
                            >
                        </div>

                        <!-- Metode Pembayaran Denda/Klaim (Tampil bila ada tagihan > 0) -->
                        <div id="penalty-method-wrapper" class="hidden space-y-2 pt-2 border-t border-neutral-100">
                            <label class="block text-xs font-extrabold text-neutral-800">Metode Pembayaran Denda / Klaim</label>
                            <div class="grid grid-cols-3 gap-2 text-xs">
                                <label class="cursor-pointer">
                                    <input type="radio" name="penalty_payment_method" value="cash" checked class="peer sr-only">
                                    <div class="py-2 px-2 rounded-xl border border-neutral-200 text-center font-bold text-neutral-700 peer-checked:border-revRed peer-checked:bg-revRedLight peer-checked:text-revRed">
                                        Tunai
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="penalty_payment_method" value="qris" class="peer sr-only">
                                    <div class="py-2 px-2 rounded-xl border border-neutral-200 text-center font-bold text-neutral-700 peer-checked:border-revRed peer-checked:bg-revRedLight peer-checked:text-revRed">
                                        QRIS
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="penalty_payment_method" value="transfer" class="peer sr-only">
                                    <div class="py-2 px-2 rounded-xl border border-neutral-200 text-center font-bold text-neutral-700 peer-checked:border-revRed peer-checked:bg-revRedLight peer-checked:text-revRed">
                                        Transfer
                                    </div>
                                </label>
                            </div>
                            <!-- Info Rekening Tujuan Pembayaran Perbaikan / Denda -->
                            <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-200 text-[11px] space-y-1 text-neutral-700">
                                <p class="font-extrabold text-neutral-900">Tujuan Transfer Resmi REVPICTURES:</p>
                                <p>&bull; <strong>BCA:</strong> <span class="font-mono font-bold text-neutral-900">0228-1940-88</span> (a.n. REVPICTURES MEDAN)</p>
                                <p>&bull; <strong>Mandiri:</strong> <span class="font-mono font-bold text-neutral-900">106-00-1940882-1</span> (a.n. REVPICTURES MEDAN)</p>
                                <p class="text-[10px] text-neutral-500">Info rekening ini juga otomatis tampil di halaman pesanan pelanggan.</p>
                            </div>
                        </div>

                        <!-- Ringkasan Tagihan Tambahan Saat Kembali -->
                        <div class="p-4 rounded-xl bg-neutral-900 text-white space-y-2 text-xs">
                            <div class="flex justify-between text-neutral-300">
                                <span>Denda Keterlambatan</span>
                                <span id="summary-late-fee" class="font-bold text-white">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-neutral-300">
                                <span>Ganti Rugi Kerusakan</span>
                                <span id="summary-damage-fee" class="font-bold text-white">Rp 0</span>
                            </div>
                            <div class="border-t border-neutral-700 pt-2 flex justify-between items-center text-sm font-black">
                                <span>Total Dibayar Saat Kembali</span>
                                <span id="summary-total-extra" class="text-emerald-400">Rp 0</span>
                            </div>
                        </div>

                        <!-- Tombol Selesai -->
                        <button
                            type="submit"
                            class="w-full py-3.5 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white font-extrabold text-xs tracking-wide shadow-md shadow-revRed/20 transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                            <span>Selesai &amp; Simpan Pengembalian</span>
                        </button>
                    </div>
                </div>

            </div>
        </form>

        <script>
            function checkAllReturnedItems() {
                document.querySelectorAll('.item-return-checkbox').forEach(cb => cb.checked = true);
            }

            function checkAllReturnedDocs() {
                document.querySelectorAll('.doc-return-checkbox').forEach(cb => {
                    if (!cb.disabled) cb.checked = true;
                });
            }

            function toggleItemDamagePanel(itemKey, condition) {
                const panel = document.getElementById('damage-panel-' + itemKey);
                if (!panel) return;
                if (condition === 'damaged') {
                    panel.classList.remove('hidden');
                } else {
                    panel.classList.add('hidden');
                    const feeInput = panel.querySelector('.damage-fee-input');
                    if (feeInput) feeInput.value = 0;
                }
                recalculateReturnTotals();
            }

            function formatRupiah(num) {
                return 'Rp ' + Math.round(num).toLocaleString('id-ID');
            }

            function recalculateReturnTotals() {
                const lateFee = Math.max(0, parseFloat(document.getElementById('late-fee-input')?.value || '0') || 0);
                let totalDamage = 0;

                document.querySelectorAll('.item-condition-damaged-radio').forEach(radio => {
                    if (radio.checked) {
                        const itemKey = radio.dataset.itemKey;
                        const feeEl = document.querySelector(`.damage-fee-input[data-item-key="${itemKey}"]`);
                        totalDamage += Math.max(0, parseFloat(feeEl?.value || '0') || 0);
                    }
                });

                const settlementBox = document.getElementById('damage-settlement-box');
                if (settlementBox) {
                    settlementBox.classList.toggle('hidden', totalDamage <= 0);
                }

                const settlementMode = document.querySelector('input[name="damage_settlement_status"]:checked')?.value || 'settled_now';
                const holdDocs = totalDamage > 0 && settlementMode === 'unpaid_hold_docs';

                document.querySelectorAll('.doc-return-checkbox').forEach(cb => {
                    cb.disabled = holdDocs;
                });
                const holdWarn = document.getElementById('collateral-hold-warning');
                if (holdWarn) {
                    holdWarn.classList.toggle('hidden', !holdDocs);
                }

                const payableDamageNow = holdDocs ? 0 : totalDamage;
                const totalPayableNow = lateFee + payableDamageNow;

                document.getElementById('summary-late-fee').innerText = formatRupiah(lateFee);
                document.getElementById('summary-damage-fee').innerText = formatRupiah(totalDamage) + (holdDocs ? ' (Tertunda)' : '');
                document.getElementById('summary-total-extra').innerText = formatRupiah(totalPayableNow);

                const methodWrap = document.getElementById('penalty-method-wrapper');
                if (methodWrap) {
                    methodWrap.classList.toggle('hidden', totalPayableNow <= 0);
                }
            }

            document.addEventListener('DOMContentLoaded', recalculateReturnTotals);
        </script>

    @else
        <!-- ================================================================ -->
        <!-- RINGKASAN PENGEMBALIAN YANG SUDAH SELESAI PER ITEM TERPISAH      -->
        <!-- ================================================================ -->
        @php
            $totalRecordedLateFee = $order->rentals->sum('late_fee_amount');
            $totalRecordedDamageFee = $order->rentals->sum('damage_fee_amount');
            $returnChecklists = collect();
            foreach ($unitAllocations as $alloc) {
                foreach ($alloc->handoverChecklists->where('phase', 'return') as $chk) {
                    $returnChecklists->push($chk);
                }
            }
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 space-y-6">
                <!-- Rincian Setiap Item yang Telah Dikembalikan -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-extrabold text-revText font-heading">Hasil Pemeriksaan Tiap Barang &amp; Kelengkapan</h2>
                    @if($returnChecklists->isNotEmpty())
                        <div class="divide-y divide-neutral-100">
                            @foreach($returnChecklists as $chk)
                                <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div>
                                        <p class="font-bold text-neutral-900">{{ $chk->inclusion_name }}</p>
                                        @if($chk->condition_note)
                                            <p class="text-[11px] text-neutral-500 mt-0.5">Catatan: {{ $chk->condition_note }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        @if($chk->is_ok)
                                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-[11px]">
                                                &check; Bagus
                                            </span>
                                        @else
                                            <span class="px-3 py-1 rounded-full bg-rose-100 text-revRed font-extrabold text-[11px]">
                                                Rusak / Bermasalah
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="divide-y divide-neutral-100">
                            @foreach($unitAllocations as $alloc)
                                <div class="py-3 flex items-center justify-between text-xs">
                                    <span class="font-bold text-neutral-900">{{ $alloc->rentalItem->product->name }} ({{ $alloc->productUnit->unit_code }})</span>
                                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-[11px]">&check; Kembali</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Status Dokumen Jaminan -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-extrabold text-revText font-heading">Status Pengembalian Dokumen Penyewa</h2>
                    @if($allCollaterals->isEmpty())
                        <p class="text-xs text-neutral-500">Tidak ada dokumen fisik pribadi yang ditahan pada pesanan ini.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            @foreach($allCollaterals as $col)
                                <div class="p-3.5 rounded-xl border {{ $col->status === 'returned' ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/60' }} flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-bold text-neutral-900">{{ $docLabels[$col->document_type] ?? strtoupper($col->document_type) }}</p>
                                        <p class="text-[11px] text-neutral-500 font-mono">{{ $col->document_number }}</p>
                                    </div>
                                    @if($col->status === 'returned')
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                            &check; Dikembalikan
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Ditahan
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Ringkasan Denda & Selesai -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border-2 border-emerald-500 p-6 shadow-sm space-y-4">
                    <div class="flex items-center gap-2 text-emerald-700 font-extrabold text-sm">
                        <span>&check;</span>
                        <span>Pengembalian Telah Selesai</span>
                    </div>
                    <div class="p-4 rounded-xl bg-neutral-50 border border-neutral-200 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-neutral-500">Denda Keterlambatan:</span>
                            <strong class="text-neutral-900">Rp {{ number_format($totalRecordedLateFee, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-neutral-500">Klaim Kerusakan:</span>
                            <strong class="text-neutral-900">Rp {{ number_format($totalRecordedDamageFee, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <a href="{{ route('admin.dashboard', ['tab' => 'return']) }}" class="w-full py-3 px-4 rounded-xl bg-neutral-900 hover:bg-revRed text-white font-bold text-xs transition flex items-center justify-center">
                        &larr; Kembali ke Panel Pengembalian
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection
