@extends('layouts.app')

@section('title', 'Detail Booking ' . $order->order_code . ' — REVPICTURES')

@section('content')
    @php
        $isStaffAdmin = auth()->check() && in_array(auth()->user()->role, ['admin', 'owner'], true);
        $hasConfirmedSubRentals = $order->rentals->contains(fn($r) => $r->status === 'confirmed');
        $hasActiveSubRentals = $order->rentals->contains(fn($r) => $r->status === 'active_rented');
    @endphp

    <!-- Breadcrumb -->
    <nav class="flex items-center justify-between gap-2 text-xs text-revSubtext mb-5 flex-wrap">
        <div class="flex items-center gap-2">
            @if($isStaffAdmin)
                <a href="{{ route('admin.dashboard', ['tab' => 'settlements']) }}" class="text-revRed font-bold hover:underline transition">&larr; Kembali ke Tagihan Pelunasan Admin</a>
                <span>/</span>
            @else
                <a href="{{ route('orders.index') }}" class="hover:text-revRed transition">Daftar Transaksi</a>
                <span>/</span>
            @endif
            <span class="text-revText font-bold">{{ $order->order_code }}</span>
        </div>
        @if(in_array($order->payment_status, ['paid', 'fully_paid'], true))
            <a href="{{ route('orders.invoice', $order->order_code) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-neutral-900 hover:bg-revRed text-white font-bold text-xs transition shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak Invoice</span>
            </a>
        @endif
    </nav>

    @php
        $isNoShow = $order->payment_status === 'forfeited'
            || $order->rentals->contains(fn($r) => $r->status === 'no_show')
            || ($order->cancellation && $order->cancellation->cancellation_type === 'no_show');
        $isCancelled = !$isNoShow && ($order->cancellation !== null || $order->rentals->contains(fn($r) => $r->status === 'cancelled'));
        $isExpired = !$isNoShow && !$isCancelled && ($order->rentals->contains(fn($r) => $r->status === 'expired')
            || ($order->payment_status === 'unpaid' && $order->hold_expires_at && $order->hold_expires_at->isPast()));
    @endphp

    <!-- Status Header Card (Figma Style) -->
    <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div>
            <div class="flex items-center gap-2 mb-1.5 text-xs text-revSubtext">
                <span class="font-bold">No. Booking:</span>
                <span class="font-mono font-bold text-revText bg-neutral-100 px-2 py-0.5 rounded">{{ $order->order_code }}</span>
                <span>•</span>
                <span>{{ $order->created_at->format('d M Y, H:i') }} WIB</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-revText tracking-tight">
                    Booking Multimedia Rental
                </h1>
                @if($isNoShow)
                    <span class="px-3 py-1 rounded-full bg-rose-100 text-revRed border border-rose-300 text-xs font-extrabold">
                        No-Show (DP Hangus &bull; Stok Dilepas)
                    </span>
                @elseif($isCancelled)
                    <span class="px-3 py-1 rounded-full bg-rose-50 text-revRed border border-rose-200 text-xs font-bold">
                        Dibatalkan (Cancelled)
                    </span>
                @elseif(in_array($order->payment_status, ['paid', 'fully_paid'], true))
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Lunas 100% / Terverifikasi
                    </span>
                @elseif($order->payment_status === 'dp_paid')
                    <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-300 text-xs font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Booking Fee (DP 60%) Terbayar — Unit Terkunci (Booked)
                    </span>
                @elseif($isExpired)
                    <span class="px-3 py-1 rounded-full bg-rose-50 text-revRed border border-rose-200 text-xs font-bold">
                        Batal (Expired)
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold animate-pulse">
                        Menunggu Pembayaran
                    </span>
                @endif

                @if($order->customerProfile && $order->customerProfile->isB2B())
                    <span class="px-2.5 py-0.5 rounded-full bg-neutral-900 text-white text-[10px] font-black uppercase tracking-wider">
                        {{ $order->customerProfile->customer_type === 'production_house' ? 'Production House (B2B)' : 'Corporate / Agensi' }}
                    </span>
                @endif
            </div>
            <div class="text-xs text-revSubtext mt-2 flex flex-wrap gap-x-4 gap-y-1">
                <span>Penyewa: <strong class="text-revText">{{ $order->customerProfile->full_name ?? $order->walkin_customer_name }}</strong></span>
                @if($order->customerProfile && $order->customerProfile->company_name)
                    <span>Instansi/PH: <strong class="text-revText">{{ $order->customerProfile->company_name }}</strong></span>
                    <span>No. PO: <strong class="text-revRed font-mono">{{ $order->customerProfile->corporate_po_number ?? '-' }}</strong></span>
                @endif
                <span>WhatsApp: <strong class="text-revText">{{ $order->customerProfile->phone_whatsapp ?? $order->walkin_customer_phone }}</strong></span>
                <span>Instagram: <strong class="text-revText">{{ $order->customerProfile->instagram_handle ?? $order->walkin_instagram }}</strong></span>
            </div>
        </div>

        <div class="md:text-right border-t md:border-t-0 pt-4 md:pt-0 space-y-1">
            <span class="block text-xs text-revSubtext">Total Nilai Sewa</span>
            <span class="text-2xl font-black text-revRed">
                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
            </span>
            <div class="text-[11px] text-neutral-600 flex flex-col md:items-end gap-0.5">
                <span>DP Dibayar: <strong class="text-emerald-700 font-bold">Rp {{ number_format($order->dp_paid_amount, 0, ',', '.') }}</strong></span>
                <span>Sisa Pelunasan: <strong class="{{ $order->balance_due > 0 ? 'text-amber-700 font-bold' : 'text-neutral-500' }}">Rp {{ number_format($order->balance_due, 0, ',', '.') }}</strong></span>
            </div>
            @if($order->payment_gateway_ref)
                <div class="text-[11px] text-neutral-400 mt-1 font-mono">Ref: {{ $order->payment_gateway_ref }}</div>
            @endif
        </div>
    </div>

    <!-- 2-Column Detail Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left: Sub-Rental Schedules (8 Cols) -->
        <div class="lg:col-span-8 space-y-6">
            @if(!empty($whatsappBookingUrl) && !$isCancelled && !$isNoShow && !$isExpired)
                <!-- WhatsApp API Booking Connection Card -->
                <div class="bg-white rounded-2xl border-2 border-emerald-500 p-5 shadow-sm space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-black">WA</span>
                                <h2 class="text-sm sm:text-base font-extrabold text-revText font-heading">
                                    {{ $isStaffAdmin ? 'Komunikasi WhatsApp Booking' : 'Kirim Data Diri & Pesanan ke WhatsApp Admin' }}
                                </h2>
                            </div>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                {{ $isStaffAdmin
                                    ? 'Hubungi penyewa secara langsung atau tinjau format pesan konfirmasi WhatsApp untuk pesanan ini.'
                                    : 'Terhubung langsung ke WhatsApp resmi REVPICTURES dengan data diri, jadwal pengambilan, dan rincian pesanan yang sudah terisi otomatis.' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($isStaffAdmin && !empty($customerWhatsappUrl))
                                <a href="{{ $customerWhatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition">
                                    <span>Chat Penyewa via WhatsApp &rarr;</span>
                                </a>
                            @else
                                <a id="btn-connect-whatsapp" href="{{ $whatsappBookingUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md shadow-emerald-600/20 transition">
                                    <span>Hubungkan ke WhatsApp Sekarang &rarr;</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    @if(!empty($whatsappBookingMessage))
                        <details class="pt-2 border-t border-emerald-100 text-xs">
                            <summary class="cursor-pointer select-none font-bold text-emerald-700 hover:text-emerald-800">
                                Lihat pratinjau pesan data diri &amp; pesanan yang dikirim ke WhatsApp
                            </summary>
                            <pre class="mt-2.5 p-3.5 rounded-xl bg-neutral-50 border border-neutral-200 text-[11px] text-neutral-700 whitespace-pre-wrap font-sans leading-relaxed">{{ $whatsappBookingMessage }}</pre>
                        </details>
                    @endif
                </div>
            @endif

            <h2 class="font-extrabold text-base text-revText tracking-tight">Rincian Paket & Jadwal Sewa</h2>

            @foreach($order->rentals as $idx => $sub)
                <div class="bg-white rounded-2xl border border-revBorder overflow-hidden shadow-sm">
                    <!-- Sub-Rental Header -->
                    <div class="p-4 bg-neutral-900 text-white flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-revRed text-white text-[10px] font-black uppercase tracking-wider">
                                Sub-Rental #{{ $idx + 1 }}
                            </span>
                            <span class="font-bold text-neutral-200 font-mono">{{ $sub->sub_booking_code }}</span>
                            <span class="text-neutral-400">({{ $sub->duration_type }} {{ $sub->rental_days_count ?? 1 }}x)</span>
                        </div>
                        <div class="text-[11px] text-neutral-300">
                            Subtotal: <strong class="text-white text-xs">Rp {{ number_format($sub->total_amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>

                    <!-- Jadwal Strip -->
                    <div class="p-3.5 bg-neutral-50 border-b border-neutral-100 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-neutral-400 tracking-wider">Jadwal Pengambilan</span>
                            <span class="font-bold text-revText">{{ $sub->start_at->format('d M Y, H:i') }} WIB</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-neutral-400 tracking-wider">Batas Waktu Kembali</span>
                            <span class="font-bold text-revRed">{{ $sub->due_at->format('d M Y, H:i') }} WIB</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-neutral-400 tracking-wider">Denda Overdue</span>
                            <span class="font-semibold text-neutral-700">{{ number_format($sub->late_fee_hourly_rate_pct ?? 10, 0) }}% / Jam</span>
                        </div>
                    </div>

                    <!-- Items in this Sub-Rental -->
                    <div class="divide-y divide-neutral-100 p-5 space-y-4">
                        @foreach($sub->items as $item)
                            <div class="pt-3 first:pt-0 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-revRed bg-revRedLight px-2 py-0.5 rounded">
                                            {{ $item->product->brand ?? 'REV' }}
                                        </span>
                                        <div class="font-extrabold text-sm sm:text-base text-revText mt-1">{{ $item->product->name }}</div>
                                    </div>
                                    <div class="text-xs text-neutral-700 font-bold sm:text-right">
                                        {{ $item->quantity }} Unit &times; Rp {{ number_format($item->unit_price_snapshot, 0, ',', '.') }}
                                        = <span class="text-revText font-black text-sm">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <!-- Physical Asset Codes Locked -->
                                @if($item->allocations && $item->allocations->count() > 0)
                                    <div class="flex items-center gap-2 flex-wrap text-xs bg-neutral-900 text-white px-3 py-2 rounded-xl">
                                        <span class="text-[11px] text-neutral-400 font-semibold">Unit Fisik Terkunci:</span>
                                        @foreach($item->allocations as $alloc)
                                            <span class="px-2 py-0.5 rounded bg-revRed text-white font-mono text-[11px] font-bold">
                                                {{ $alloc->productUnit->unit_code }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Inclusions -->
                                @if($item->product->inclusions && $item->product->inclusions->count() > 0)
                                    <div class="text-[11px] text-revSubtext">
                                        <span class="font-semibold text-neutral-700">Kelengkapan Paket:</span>
                                        @foreach($item->product->inclusions as $inc)
                                            <span class="inline-block px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 font-medium mr-1 my-0.5">
                                                {{ $inc->quantity }}x {{ $inc->item_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @php
                $allDamageClaims = $order->rentals->flatMap(fn($r) => $r->damageClaims ?? collect());
                $totalDamageAmount = $allDamageClaims->sum('total_claim_amount');
                $totalDamagePaid = $allDamageClaims->sum('paid_amount');
                $totalDamageRemaining = max(0, $totalDamageAmount - $totalDamagePaid);
                $incidentLabels = [
                    'minor_damage' => 'Kerusakan Ringan / Lecet',
                    'heavy_damage' => 'Kerusakan Berat / Fungsi Mati',
                    'water_damage_actioncam' => 'Terkena Air / Cairan',
                    'lost_item' => 'Unit Hilang',
                    'missing_component' => 'Kelengkapan Hilang / Tidak Kembali',
                ];
            @endphp

            @if($allDamageClaims->isNotEmpty())
                <!-- Laporan Kerusakan Barang & Informasi Pembayaran Perbaikan -->
                <div class="bg-white rounded-2xl border-2 border-rose-300 p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-rose-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-revRed text-white flex items-center justify-center text-xs font-black">!</span>
                                <h2 class="text-sm sm:text-base font-extrabold text-revRed font-heading">
                                    Laporan Kerusakan Barang &amp; Biaya Perbaikan
                                </h2>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1">
                                Hasil inspeksi pengembalian oleh kasir mencatat adanya kerusakan/kehilangan pada barang yang disewa.
                            </p>
                        </div>
                        @if($totalDamageRemaining > 0)
                            <span class="px-3 py-1 rounded-full bg-rose-100 text-revRed border border-rose-300 text-[11px] font-extrabold">
                                Belum Lunas &bull; Sisa Rp {{ number_format($totalDamageRemaining, 0, ',', '.') }}
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold">
                                &check; Biaya Perbaikan Lunas
                            </span>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach($allDamageClaims as $claim)
                            @php
                                $claimUnit = $claim->allocation?->productUnit;
                                $claimProductName = $claimUnit?->product?->name ?? 'Unit Peralatan';
                                $claimRemaining = max(0, (float) $claim->total_claim_amount - (float) $claim->paid_amount);
                            @endphp
                            <div class="p-4 rounded-xl bg-rose-50/60 border border-rose-200 text-xs space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-neutral-900 text-white">{{ $claim->claim_code }}</span>
                                        <span class="ml-1.5 font-extrabold text-neutral-900">{{ $claimProductName }}</span>
                                        @if($claimUnit?->unit_code)
                                            <span class="ml-1 text-[10px] font-mono text-neutral-500">({{ $claimUnit->unit_code }})</span>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $claimRemaining > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $incidentLabels[$claim->incident_type] ?? strtoupper(str_replace('_', ' ', $claim->incident_type)) }}
                                    </span>
                                </div>

                                @if($claim->items && $claim->items->isNotEmpty())
                                    <div class="bg-white rounded-lg border border-rose-100 divide-y divide-rose-50 px-3 py-1.5 text-[11px]">
                                        @foreach($claim->items as $ci)
                                            <div class="py-1 flex items-center justify-between gap-2">
                                                <span class="text-neutral-700">{{ $ci->description ?: strtoupper(str_replace('_', ' ', $ci->cost_category)) }}</span>
                                                <strong class="text-neutral-900 shrink-0">Rp {{ number_format($ci->amount, 0, ',', '.') }}</strong>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if($claim->notes)
                                    <p class="text-[11px] text-neutral-700">
                                        <strong>Catatan Kasir:</strong> {{ $claim->notes }}
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-rose-200/70 text-[11px]">
                                    <span class="text-neutral-600">Total Tagihan: <strong class="text-revRed">Rp {{ number_format($claim->total_claim_amount, 0, ',', '.') }}</strong></span>
                                    <span class="text-neutral-600">Sudah Dibayar: <strong class="text-emerald-700">Rp {{ number_format($claim->paid_amount, 0, ',', '.') }}</strong></span>
                                    @if($claimRemaining > 0)
                                        <span class="font-extrabold text-revRed">Sisa Tagihan: Rp {{ number_format($claimRemaining, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Informasi Tujuan Pembayaran / Rekening Transfer Biaya Perbaikan -->
                    <div class="p-4 rounded-xl bg-neutral-900 text-white text-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-extrabold text-amber-300 uppercase tracking-wider text-[11px]">Tujuan Pembayaran Biaya Perbaikan (Resmi REVPICTURES)</p>
                            @if($totalDamageRemaining > 0)
                                <span class="font-black text-sm text-white">Rp {{ number_format($totalDamageRemaining, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[11px]">
                            <div class="p-3 rounded-lg bg-white/10 border border-white/15 space-y-0.5">
                                <p class="text-neutral-300 text-[10px] font-bold uppercase">Transfer Bank BCA</p>
                                <p class="font-mono font-extrabold text-sm text-white">0228-1940-88</p>
                                <p class="text-neutral-300">a.n. <strong>REVPICTURES MEDAN</strong></p>
                            </div>
                            <div class="p-3 rounded-lg bg-white/10 border border-white/15 space-y-0.5">
                                <p class="text-neutral-300 text-[10px] font-bold uppercase">Transfer Bank Mandiri</p>
                                <p class="font-mono font-extrabold text-sm text-white">106-00-1940882-1</p>
                                <p class="text-neutral-300">a.n. <strong>REVPICTURES MEDAN</strong></p>
                            </div>
                        </div>
                        <p class="text-[11px] text-neutral-300 leading-relaxed">
                            Pembayaran juga dapat dilakukan langsung di kasir store (Tunai / QRIS Resmi). Setelah transfer, kirim bukti transfer beserta kode booking <strong class="text-white">{{ $order->order_code }}</strong> ke WhatsApp Kasir untuk pelunasan klaim &amp; pengambilan dokumen jaminan yang ditahan.
                        </p>
                        @if($totalDamageRemaining > 0)
                            <a href="https://wa.me/6281374740686?text={{ urlencode('Halo Admin REVPICTURES, saya ingin konfirmasi pembayaran biaya perbaikan untuk Booking ' . $order->order_code . ' sebesar Rp ' . number_format($totalDamageRemaining, 0, ',', '.')) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] transition">
                                <span>Konfirmasi Bukti Transfer ke WhatsApp Kasir &rarr;</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Store Location & SOP Pickup Box -->
            <div class="bg-white rounded-2xl border border-revBorder p-6 text-xs text-revSubtext space-y-3 shadow-xs">
                <div class="flex items-center gap-2.5 font-extrabold text-revText text-sm">
                    <span class="w-6 h-6 rounded-full bg-neutral-900 text-white flex items-center justify-center text-xs">📍</span>
                    Petunjuk Pengambilan Unit di Store REV PICTURE:
                </div>
                <ol class="list-decimal list-inside space-y-2 text-neutral-600 leading-relaxed text-[11px] pl-1">
                    <li>Kunjungi store di <strong>De Residence 2 No. 7F, Jl. Sei Belutu, Medan Selayang</strong> pada jam operasional <strong>09.00 – 23.00 WIB</strong>.</li>
                    <li>Tunjukkan invoice nomor <strong>{{ $order->order_code }}</strong> kepada Store Crew yang bertugas.</li>
                    @if($order->customerProfile && $order->customerProfile->isB2B())
                        <li class="text-emerald-800 font-bold bg-emerald-50 p-2.5 rounded-xl border border-emerald-200">
                            <strong>Klien B2B (Production House / Corporate):</strong> Tunjukkan Surat Tugas / Purchase Order (PO) <strong>{{ $order->customerProfile->corporate_po_number ?? 'Resmi' }}</strong> bertandatangan PIC. Penahanan 4 dokumen jaminan fisik pribadi dibebaskan oleh garansi PO korporat.
                        </li>
                    @else
                        <li>Wajib menitipkan <strong>4 Dokumen Asli (KTP, SIM, KK, BPKB, STNK, Ijazah, Paspor, NPWP)</strong> dengan <strong>1 nama identitas yang sama</strong> sebagai jaminan fisik toko.</li>
                    @endif
                    @if($order->balance_due > 0)
                        <li class="text-amber-800 font-semibold bg-amber-50 p-2.5 rounded-xl border border-amber-200">
                            <strong>Ketentuan Pelunasan Kasir (Sisa 40%):</strong> Terdapat sisa pelunasan sebesar <strong>Rp {{ number_format($order->balance_due, 0, ',', '.') }}</strong> yang wajib dilunasi langsung di kasir toko sebelum unit diserahterimakan.
                        </li>
                    @endif
                    <li>Lakukan inspeksi fungsi alat dan checklist kelengkapan bersama Store Crew, kemudian tandatangani Surat Serah Terima Alat (<em>Packing Slip</em>).</li>
                </ol>
            </div>
        </div>

        <!-- Right: Payment & Summary (4 Cols — Scroll independen agar tidak menimpa tombol aksi di bawah) -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto lg:pr-1">
            @if($isNoShow)
                <div class="bg-white rounded-2xl border-2 border-rose-400 p-6 shadow-sm space-y-4">
                    <div class="flex items-center gap-2 text-revRed font-extrabold text-sm">
                        <span>✕</span>
                        <span>No-Show — DP Hangus &amp; Stok Dilepas</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-rose-50/80 border border-rose-200 text-xs space-y-1.5">
                        <div class="flex justify-between text-neutral-600">
                            <span>Status Transaksi:</span>
                            <strong class="text-revRed">No-Show (Tidak Datang)</strong>
                        </div>
                        <div class="flex justify-between text-neutral-600">
                            <span>Dana DP Hangus (100%):</span>
                            <strong class="text-revRed">Rp {{ number_format($order->cancellation->fee_amount ?? $order->dp_paid_amount, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between text-neutral-600">
                            <span>Pengembalian Dana (Refund):</span>
                            <strong class="text-neutral-800">Rp 0</strong>
                        </div>
                        @if($order->cancellation && $order->cancellation->reason)
                            <div class="pt-1.5 border-t border-rose-200/80 text-[11px] text-neutral-700">
                                <strong>Keterangan:</strong> {{ $order->cancellation->reason }}
                            </div>
                        @endif
                    </div>
                    <p class="text-[11px] text-neutral-500 leading-relaxed">
                        Pelanggan tidak datang mengambil barang pada hari yang dipesan. Dana DP dinyatakan hangus menjadi hak toko dan seluruh stok unit fisik telah dilepaskan kembali ke katalog.
                    </p>
                </div>
            @elseif($isCancelled)
                <div class="bg-white rounded-2xl border-2 border-rose-300 p-6 shadow-sm space-y-4">
                    <div class="flex items-center gap-2 text-revRed font-extrabold text-sm">
                        <span>✕</span>
                        <span>Pesanan Telah Dibatalkan</span>
                    </div>
                    @if($order->cancellation)
                        <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200 text-xs space-y-1.5">
                            <div class="flex justify-between text-neutral-600">
                                <span>Kategori:</span>
                                <strong class="text-neutral-900">{{ $order->cancellation->cancellation_type === 'store_internal_incident' ? 'Insiden Internal Toko' : 'Pembatalan Pelanggan' }}</strong>
                            </div>
                            <div class="flex justify-between text-neutral-600">
                                <span>Biaya Pembatalan ({{ number_format($order->cancellation->fee_percentage, 0) }}%):</span>
                                <strong class="text-revRed">Rp {{ number_format($order->cancellation->fee_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between text-neutral-600">
                                <span>Pengembalian Dana (Refund):</span>
                                <strong class="text-emerald-700">Rp {{ number_format($order->cancellation->refund_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="pt-1.5 border-t border-rose-200/80 text-[11px] text-neutral-700">
                                <strong>Alasan:</strong> {{ $order->cancellation->reason }}
                            </div>
                        </div>
                    @endif
                    <p class="text-[11px] text-neutral-500 leading-relaxed">
                        Seluruh unit fisik yang sebelumnya dikunci telah dilepaskan kembali ke katalog.
                    </p>
                </div>
            <!-- Payment Action Box: Unpaid (Wajib DP 60% Online, Sisa 40% di Kasir) -->
            @elseif($order->payment_status === 'unpaid' && !$isExpired)
                @php
                    $dpNominal = $order->dp_amount_required > 0 ? $order->dp_amount_required : round($order->total_amount * 0.6);
                    $sisaKasir = max(0, $order->total_amount - $dpNominal);
                    $pendingPayment = $order->payments->where('status', 'pending')->sortByDesc('id')->first();
                    $rejectedPayment = $order->payments->where('status', 'rejected')->sortByDesc('id')->first();
                    $channels = $paymentChannels ?? [];
                    $qrisChannels = collect($channels)->where('category', 'qris');
                    $vaChannels = collect($channels)->where('category', 'va');
                    $ewalletChannels = collect($channels)->where('category', 'ewallet');
                    $transferChannels = collect($channels)->where('category', 'bank_transfer');
                    $defaultChannel = old('gateway_channel', 'qris');
                @endphp

                @if($pendingPayment)
                    <!-- Pending Payment Verification Card -->
                    <div class="bg-white rounded-2xl border-2 border-amber-400 p-6 shadow-md space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-amber-100">
                            <span class="text-xs font-extrabold text-amber-800 flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Menunggu Verifikasi Pembayaran
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px] uppercase">
                                {{ strtoupper($pendingPayment->method) }}
                            </span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-xs space-y-1.5">
                            <div class="flex justify-between text-neutral-700">
                                <span>Nominal Dibayar:</span>
                                <strong class="text-revRed font-black">Rp {{ number_format($pendingPayment->amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="text-[11px] text-neutral-600 leading-relaxed">
                                {{ $pendingPayment->notes }}
                            </div>
                            @if($pendingPayment->proof_image_path)
                                <div class="pt-2">
                                    <a href="{{ route('payments.proof.show', $pendingPayment->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-900 font-bold text-[11px] hover:bg-amber-100 transition">
                                        <span>Lihat Bukti Transfer yang Diunggah &rarr;</span>
                                    </a>
                                </div>
                            @endif
                        </div>

                        @if($isStaffAdmin)
                            <div class="space-y-2 pt-2 border-t border-neutral-100">
                                <form action="{{ route('admin.payments.verify', $pendingPayment->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                                        &check; Verifikasi &amp; Terima Pembayaran DP
                                    </button>
                                </form>
                                <form action="{{ route('admin.payments.reject', $pendingPayment->id) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="reason" placeholder="Alasan penolakan (opsional)..." class="flex-1 rounded-xl border border-neutral-200 px-3 py-2 text-[11px]">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-300 bg-rose-50 hover:bg-revRed hover:text-white text-revRed font-bold text-[11px] transition cursor-pointer">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        @else
                            <p class="text-[11px] text-neutral-600 leading-relaxed">
                                Bukti pembayaran Anda sedang diperiksa oleh Admin kasir. Anda juga dapat mempercepat verifikasi melalui tombol <strong>Hubungkan ke WhatsApp</strong> di samping.
                            </p>
                        @endif
                    </div>
                @endif

                <div class="bg-white rounded-2xl border-2 border-revRed p-6 shadow-md space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-neutral-100">
                        <span class="text-xs font-extrabold text-revText">Batas Waktu Hold (15 Menit)</span>
                        <span id="countdown-timer" class="px-2.5 py-1 rounded-full bg-revRedLight text-revRed font-black text-xs">
                            Menghitung...
                        </span>
                    </div>

                    @if($rejectedPayment)
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-900">
                            <strong>Pembayaran sebelumnya ditolak:</strong> {{ $rejectedPayment->notes }}. Silakan pilih metode pembayaran dan coba kembali.
                        </div>
                    @endif

                    <form action="{{ route('orders.pay', $order->order_code) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <!-- Ringkasan Wajib DP 60% -->
                        <div class="p-3.5 rounded-xl border border-revRed/30 bg-red-50/60 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-extrabold text-revText">Wajib Booking Fee (DP 60%)</span>
                                <span class="font-black text-revRed text-sm">
                                    Rp {{ number_format($dpNominal, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-neutral-600 pt-1 border-t border-red-100">
                                <span>Sisa Pelunasan 40% (Di Kasir Toko):</span>
                                <span class="font-bold text-revText">Rp {{ number_format($sisaKasir, 0, ',', '.') }}</span>
                            </div>
                            <p class="text-[10px] text-neutral-500 leading-relaxed pt-0.5">
                                Pilih metode pembayaran di bawah: <strong>QRIS</strong>, <strong>Virtual Account Bank</strong>, <strong>E-Wallet</strong>, atau <strong>Transfer Bank Manual</strong>.
                            </p>
                        </div>

                        <!-- Category Tabs for Payment Methods -->
                        <div class="space-y-2.5">
                            <label class="block text-xs font-extrabold text-revText">Pilih Metode Pembayaran:</label>
                            <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                                <button type="button" onclick="selectPayCategory('qris')" id="pay-cat-btn-qris" class="pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-revRed bg-red-50 text-revRed transition cursor-pointer">
                                    QRIS
                                </button>
                                <button type="button" onclick="selectPayCategory('va')" id="pay-cat-btn-va" class="pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-neutral-200 bg-white text-neutral-700 hover:border-revRed transition cursor-pointer">
                                    Virtual Account
                                </button>
                                <button type="button" onclick="selectPayCategory('ewallet')" id="pay-cat-btn-ewallet" class="pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-neutral-200 bg-white text-neutral-700 hover:border-revRed transition cursor-pointer">
                                    E-Wallet
                                </button>
                                <button type="button" onclick="selectPayCategory('bank_transfer')" id="pay-cat-btn-bank_transfer" class="pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-neutral-200 bg-white text-neutral-700 hover:border-revRed transition cursor-pointer">
                                    Transfer Bank
                                </button>
                            </div>

                            <!-- 1. QRIS Group -->
                            <div id="pay-group-qris" class="pay-group space-y-2 text-xs">
                                @foreach($qrisChannels as $code => $ch)
                                    <label class="flex items-center gap-3 p-2.5 rounded-xl border border-neutral-200 hover:border-revRed has-[:checked]:border-revRed has-[:checked]:bg-rose-50/40 cursor-pointer transition">
                                        <input type="radio" name="gateway_channel" value="{{ $code }}" {{ $defaultChannel === $code ? 'checked' : '' }} onchange="updatePaymentInstruction('{{ $code }}')" class="text-revRed focus:ring-revRed">
                                        <div>
                                            <div class="font-extrabold text-revText text-xs">{{ $ch['label'] }}</div>
                                            <div class="text-[10px] text-revSubtext">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <!-- 2. Virtual Account Group -->
                            <div id="pay-group-va" class="pay-group hidden space-y-2 text-xs">
                                @foreach($vaChannels as $code => $ch)
                                    <label class="flex items-center gap-3 p-2.5 rounded-xl border border-neutral-200 hover:border-revRed has-[:checked]:border-revRed has-[:checked]:bg-rose-50/40 cursor-pointer transition">
                                        <input type="radio" name="gateway_channel" value="{{ $code }}" {{ $defaultChannel === $code ? 'checked' : '' }} onchange="updatePaymentInstruction('{{ $code }}')" class="text-revRed focus:ring-revRed">
                                        <div>
                                            <div class="font-extrabold text-revText text-xs">{{ $ch['label'] }}</div>
                                            <div class="text-[10px] text-revSubtext">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <!-- 3. E-Wallet Group -->
                            <div id="pay-group-ewallet" class="pay-group hidden space-y-2 text-xs">
                                @foreach($ewalletChannels as $code => $ch)
                                    <label class="flex items-center gap-3 p-2.5 rounded-xl border border-neutral-200 hover:border-revRed has-[:checked]:border-revRed has-[:checked]:bg-rose-50/40 cursor-pointer transition">
                                        <input type="radio" name="gateway_channel" value="{{ $code }}" {{ $defaultChannel === $code ? 'checked' : '' }} onchange="updatePaymentInstruction('{{ $code }}')" class="text-revRed focus:ring-revRed">
                                        <div>
                                            <div class="font-extrabold text-revText text-xs">{{ $ch['label'] }}</div>
                                            <div class="text-[10px] text-revSubtext">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <!-- 4. Bank Transfer Manual Group -->
                            <div id="pay-group-bank_transfer" class="pay-group hidden space-y-2 text-xs">
                                @foreach($transferChannels as $code => $ch)
                                    <label class="flex items-center gap-3 p-2.5 rounded-xl border border-neutral-200 hover:border-revRed has-[:checked]:border-revRed has-[:checked]:bg-rose-50/40 cursor-pointer transition">
                                        <input type="radio" name="gateway_channel" value="{{ $code }}" {{ $defaultChannel === $code ? 'checked' : '' }} onchange="updatePaymentInstruction('{{ $code }}')" class="text-revRed focus:ring-revRed">
                                        <div>
                                            <div class="font-extrabold text-revText text-xs">{{ $ch['label'] }}</div>
                                            <div class="text-[10px] text-revSubtext">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Dynamic Payment Instruction Box (QRIS / VA / Bank Account / Upload Proof) -->
                        <div id="payment-instruction-panel" class="p-3.5 rounded-xl bg-neutral-900 text-white text-xs space-y-2.5">
                            <div class="flex items-center justify-between border-b border-white/15 pb-2">
                                <span id="instr-title" class="font-extrabold text-amber-300 text-[11px] uppercase tracking-wider">QRIS Instan</span>
                                <span class="font-black text-white text-xs">Rp {{ number_format($dpNominal, 0, ',', '.') }}</span>
                            </div>

                            <!-- QRIS View -->
                            <div id="instr-qris-box" class="space-y-2 text-center">
                                <div class="bg-white p-2.5 rounded-xl inline-block mx-auto">
                                    <img id="instr-qris-img" src="" alt="QRIS REVPICTURES" class="w-36 h-36 mx-auto">
                                </div>
                                <div class="text-[11px] text-neutral-300">
                                    Merchant: <strong class="text-white" id="instr-qris-merchant">REVPICTURES MEDAN</strong><br>
                                    NMID: <span class="font-mono" id="instr-qris-nmid">ID1020260918442</span>
                                </div>
                            </div>

                            <!-- Virtual Account View -->
                            <div id="instr-va-box" class="hidden space-y-1.5">
                                <span class="text-[10px] uppercase tracking-wider text-neutral-400 font-bold">Nomor Virtual Account</span>
                                <div class="flex items-center justify-between gap-2 bg-white/10 border border-white/15 rounded-lg px-3 py-2">
                                    <span id="instr-va-number" class="font-mono font-black text-sm tracking-wider text-white">-</span>
                                    <button type="button" onclick="copyPaymentCode('instr-va-number')" class="px-2.5 py-1 rounded bg-white text-neutral-900 font-bold text-[10px] hover:bg-neutral-200 cursor-pointer">
                                        Salin
                                    </button>
                                </div>
                                <p class="text-[10px] text-neutral-300 leading-relaxed">
                                    Transfer sesuai nominal DP 60% ke nomor Virtual Account di atas melalui m-Banking atau ATM.
                                </p>
                            </div>

                            <!-- E-Wallet View -->
                            <div id="instr-ewallet-box" class="hidden space-y-2">
                                <p class="text-[11px] text-neutral-300 leading-relaxed">
                                    Klik tombol bayar di bawah untuk memproses pembayaran instan melalui <strong id="instr-ewallet-name" class="text-white">E-Wallet</strong> atau scan kode QRIS yang tersedia.
                                </p>
                            </div>

                            <!-- Manual Bank Transfer + Upload Proof View -->
                            <div id="instr-transfer-box" class="hidden space-y-2.5">
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-neutral-400 font-bold">Rekening Tujuan (<span id="instr-bank-name">BCA</span>)</span>
                                    <div class="flex items-center justify-between gap-2 bg-white/10 border border-white/15 rounded-lg px-3 py-2 mt-1">
                                        <div>
                                            <div id="instr-bank-account" class="font-mono font-black text-sm text-white">0228-1940-88</div>
                                            <div class="text-[10px] text-neutral-300">a.n. <strong id="instr-bank-holder">REVPICTURES MEDAN</strong></div>
                                        </div>
                                        <button type="button" onclick="copyPaymentCode('instr-bank-account')" class="px-2.5 py-1 rounded bg-white text-neutral-900 font-bold text-[10px] hover:bg-neutral-200 cursor-pointer">
                                            Salin
                                        </button>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <label class="block text-[11px] font-bold text-amber-300 mb-1">Unggah Bukti Transfer (JPG/PNG/PDF, Maks 4MB) *</label>
                                    <input type="file" name="payment_proof" id="input-payment-proof" accept="image/*,.pdf" class="w-full text-[11px] text-neutral-200 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-revRed file:text-white hover:file:bg-revRedHover cursor-pointer">
                                </div>
                            </div>
                        </div>

                        <!-- Big Crimson Red Action Button -->
                        <button type="submit" id="btn-submit-payment" class="w-full py-3 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white font-extrabold text-xs shadow-md shadow-revRed/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <span id="btn-submit-payment-text">Bayar Booking Fee DP 60% (Rp {{ number_format($dpNominal, 0, ',', '.') }})</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </form>

                    <script>
                        const paymentChannelData = @json($channels);

                        function selectPayCategory(cat) {
                            document.querySelectorAll('.pay-group').forEach(el => el.classList.add('hidden'));
                            const group = document.getElementById('pay-group-' + cat);
                            if (group) {
                                group.classList.remove('hidden');
                                const firstRadio = group.querySelector('input[type="radio"]');
                                if (firstRadio) {
                                    firstRadio.checked = true;
                                    updatePaymentInstruction(firstRadio.value);
                                }
                            }

                            document.querySelectorAll('.pay-cat-btn').forEach(btn => {
                                btn.className = 'pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-neutral-200 bg-white text-neutral-700 hover:border-revRed transition cursor-pointer';
                            });
                            const activeBtn = document.getElementById('pay-cat-btn-' + cat);
                            if (activeBtn) {
                                activeBtn.className = 'pay-cat-btn py-2 px-2.5 rounded-xl font-bold border border-revRed bg-red-50 text-revRed transition cursor-pointer';
                            }
                        }

                        function updatePaymentInstruction(code) {
                            const ch = paymentChannelData[code];
                            if (!ch) return;

                            document.getElementById('instr-title').textContent = ch.label;
                            document.getElementById('instr-qris-box').classList.add('hidden');
                            document.getElementById('instr-va-box').classList.add('hidden');
                            document.getElementById('instr-ewallet-box').classList.add('hidden');
                            document.getElementById('instr-transfer-box').classList.add('hidden');

                            const proofInput = document.getElementById('input-payment-proof');
                            const submitBtnText = document.getElementById('btn-submit-payment-text');

                            if (proofInput) {
                                proofInput.required = !!ch.requires_proof;
                            }

                            if (ch.category === 'qris') {
                                document.getElementById('instr-qris-box').classList.remove('hidden');
                                document.getElementById('instr-qris-merchant').textContent = ch.qris_merchant || 'REVPICTURES MEDAN';
                                document.getElementById('instr-qris-nmid').textContent = ch.qris_nmid || 'ID1020260918442';
                                document.getElementById('instr-qris-img').src = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(ch.qris_payload || '');
                                submitBtnText.textContent = 'Konfirmasi Bayar via QRIS (Rp {{ number_format($dpNominal, 0, ',', '.') }})';
                            } else if (ch.category === 'va') {
                                document.getElementById('instr-va-box').classList.remove('hidden');
                                document.getElementById('instr-va-number').textContent = ch.va_number || '-';
                                submitBtnText.textContent = 'Konfirmasi Bayar ' + ch.label + ' (Rp {{ number_format($dpNominal, 0, ',', '.') }})';
                            } else if (ch.category === 'ewallet') {
                                document.getElementById('instr-ewallet-box').classList.remove('hidden');
                                document.getElementById('instr-ewallet-name').textContent = ch.label;
                                submitBtnText.textContent = 'Bayar Instan via ' + ch.label + ' (Rp {{ number_format($dpNominal, 0, ',', '.') }})';
                            } else if (ch.category === 'bank_transfer') {
                                document.getElementById('instr-transfer-box').classList.remove('hidden');
                                document.getElementById('instr-bank-name').textContent = ch.bank_name || 'Bank';
                                document.getElementById('instr-bank-account').textContent = ch.account_number || '-';
                                document.getElementById('instr-bank-holder').textContent = ch.account_name || 'REVPICTURES MEDAN';
                                submitBtnText.textContent = 'Kirim Bukti Transfer ' + (ch.bank_name || '') + ' (Rp {{ number_format($dpNominal, 0, ',', '.') }})';
                            }
                        }

                        function copyPaymentCode(elId) {
                            const text = document.getElementById(elId)?.textContent?.trim();
                            if (text && navigator.clipboard) {
                                navigator.clipboard.writeText(text);
                            }
                        }

                        document.addEventListener('DOMContentLoaded', function () {
                            const initialCode = @json($defaultChannel);
                            const ch = paymentChannelData[initialCode];
                            if (ch) {
                                selectPayCategory(ch.category);
                                const targetRadio = document.querySelector('input[name="gateway_channel"][value="' + initialCode + '"]');
                                if (targetRadio) {
                                    targetRadio.checked = true;
                                }
                                updatePaymentInstruction(initialCode);
                            }
                        });
                    </script>

                    @if($order->hold_expires_at)
                        <script>
                            (function () {
                                const expiresAt = new Date("{{ $order->hold_expires_at->toIso8601String() }}").getTime();
                                const el = document.getElementById('countdown-timer');
                                const timer = setInterval(function () {
                                    const diff = expiresAt - new Date().getTime();
                                    if (diff <= 0) {
                                        clearInterval(timer);
                                        el.textContent = "WAKTU HABIS";
                                        window.location.reload();
                                        return;
                                    }
                                    const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                                    const secs = Math.floor((diff % (1000 * 60)) / 1000);
                                    el.textContent = String(mins).padStart(2, '0') + ":" + String(secs).padStart(2, '0');
                                }, 1000);
                            })();
                        </script>
                    @endif
                </div>

            <!-- Payment Status Box: DP 60% Paid (Pelunasan 40% Langsung di Kasir Toko) -->
            @elseif($order->payment_status === 'dp_paid' || ($isStaffAdmin && $order->payment_status === 'unpaid' && !$isExpired))
                @php
                    $isB2BOrder = $order->customerProfile && $order->customerProfile->isB2B();
                    $renterDisplayName = strtoupper($order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'PENYEWA');
                    $docOptions = [
                        'ktp' => 'e-KTP Asli',
                        'sim' => 'SIM A / C Asli',
                        'stnk' => 'STNK Asli',
                        'kk' => 'Kartu Keluarga (KK)',
                        'paspor' => 'Paspor Asli',
                        'npwp' => 'Kartu NPWP',
                        'ijazah' => 'Ijazah Asli',
                        'bpkb' => 'BPKB Asli',
                    ];
                    $existingHeldDocs = $order->collaterals->where('status', 'held_at_store')->pluck('document_type')->all();
                    $checkedDocs = old('collaterals', $existingHeldDocs);
                @endphp
                <div class="bg-white rounded-2xl border-2 {{ $isStaffAdmin ? 'border-revRed' : 'border-amber-400' }} p-6 shadow-md space-y-4">
                    <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-900 space-y-1">
                        <div class="flex items-center gap-2 font-extrabold text-amber-800">
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            <span>{{ $order->payment_status === 'dp_paid' ? 'DP 60% Masuk — Menunggu Verifikasi Pelunasan' : 'Menunggu Verifikasi Pembayaran' }}</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            {{ $isStaffAdmin ? 'Ceklis kelengkapan dokumen pembeli di bawah, pilih opsi pembayaran, lalu verifikasi lunas.' : 'Unit fisik telah resmi terkunci di jadwal sewa. Sisa pelunasan 40% diselesaikan di kasir saat pengambilan barang.' }}
                        </p>
                    </div>

                    <div class="space-y-2 py-2.5 border-y border-neutral-100 text-xs">
                        <div class="flex items-center justify-between text-neutral-600">
                            <span>DP 60% Terbayar:</span>
                            <span class="font-bold text-emerald-700">Rp {{ number_format($order->dp_paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-neutral-800">Tagihan Pelunasan Kasir:</span>
                            <span class="font-black text-lg text-revRed">Rp {{ number_format($order->balance_due, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if($isStaffAdmin)
                        <form action="{{ route('admin.orders.settle', $order->order_code) }}" method="POST" id="admin-verify-form" class="space-y-4 text-xs">
                            @csrf

                            <!-- LANGKAH 1: CEKLIS DATA YANG DISERAHKAN PEMBELI -->
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-neutral-900">1. Ceklis Data dari Pembeli *</span>
                                    @if(!$isB2BOrder)
                                        <span id="doc-counter-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            0 / min. 4 dokumen
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">Klien B2B / PO</span>
                                    @endif
                                </div>

                                @if(!$isB2BOrder)
                                    <p class="text-[11px] text-neutral-500 leading-snug">
                                        Pilih minimal <strong>4 dokumen asli</strong> yang diserahkan atas nama <strong>{{ $renterDisplayName }}</strong>:
                                    </p>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach($docOptions as $docKey => $docLabel)
                                            <label class="flex items-center gap-2 p-2 rounded-xl border border-neutral-200 hover:border-revRed bg-neutral-50/70 cursor-pointer transition select-none">
                                                <input
                                                    type="checkbox"
                                                    name="collaterals[]"
                                                    value="{{ $docKey }}"
                                                    {{ in_array($docKey, (array) $checkedDocs, true) ? 'checked' : '' }}
                                                    onchange="updateCollateralChecklistCounter()"
                                                    class="collateral-doc-cb rounded text-revRed focus:ring-revRed"
                                                >
                                                <span class="text-[11px] font-semibold text-neutral-800">{{ $docLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div>
                                        <input
                                            type="text"
                                            name="collateral_notes"
                                            value="{{ old('collateral_notes') }}"
                                            placeholder="Kode Loker / Amplop Brankas (opsional, mis: Loker B-02)"
                                            class="w-full rounded-xl border border-neutral-200 px-3 py-1.5 text-[11px] text-neutral-800 focus:outline-none focus:border-revRed"
                                        >
                                    </div>
                                @else
                                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-purple-200 bg-purple-50/50 cursor-pointer">
                                        <input type="checkbox" name="check_corporate_po" value="1" {{ old('check_corporate_po') ? 'checked' : '' }} required class="mt-0.5 rounded text-revRed focus:ring-revRed">
                                        <span class="text-[11px] font-semibold text-neutral-800 leading-snug">
                                            Surat Tugas / PO Resmi <strong>{{ $order->customerProfile->corporate_po_number }}</strong> ({{ $order->customerProfile->company_name }}) telah diterima asli
                                        </span>
                                    </label>
                                @endif

                                <!-- Ceklis Serah Terima Wajib -->
                                <div class="space-y-1.5 pt-1">
                                    <label class="flex items-start gap-2 p-2 rounded-xl border border-neutral-200 bg-white cursor-pointer">
                                        <input type="checkbox" name="check_identity_match" value="1" {{ old('check_identity_match') ? 'checked' : '' }} required class="mt-0.5 rounded text-revRed focus:ring-revRed">
                                        <span class="text-[11px] text-neutral-700 leading-snug">Identitas asli pembeli telah dicocokkan ({{ $renterDisplayName }})</span>
                                    </label>
                                    <label class="flex items-start gap-2 p-2 rounded-xl border border-neutral-200 bg-white cursor-pointer">
                                        <input type="checkbox" name="check_unit_tested" value="1" {{ old('check_unit_tested') ? 'checked' : '' }} required class="mt-0.5 rounded text-revRed focus:ring-revRed">
                                        <span class="text-[11px] text-neutral-700 leading-snug">Fungsi unit & kelengkapan tas/baterai sudah dicek bersama pembeli</span>
                                    </label>
                                    <label class="flex items-start gap-2 p-2 rounded-xl border border-neutral-200 bg-white cursor-pointer">
                                        <input type="checkbox" name="check_pickup_photo" value="1" {{ old('check_pickup_photo') ? 'checked' : '' }} required class="mt-0.5 rounded text-revRed focus:ring-revRed">
                                        <span class="text-[11px] text-neutral-700 leading-snug">Foto dokumentasi pembeli memegang alat sudah diambil</span>
                                    </label>
                                </div>
                            </div>

                            <!-- LANGKAH 2: PILIH OPSI PEMBAYARAN PELUNASAN -->
                            <div class="pt-3 border-t border-neutral-100 space-y-2">
                                <span class="font-extrabold text-neutral-900 block">2. Pilih Opsi Pembayaran Pelunasan *</span>
                                <div class="space-y-1.5">
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border border-neutral-200 hover:border-revRed cursor-pointer transition has-[:checked]:border-revRed has-[:checked]:bg-rose-50/50">
                                        <div class="flex items-center gap-2.5">
                                            <input type="radio" name="method" value="cash" {{ old('method', 'cash') === 'cash' ? 'checked' : '' }} class="text-revRed focus:ring-revRed">
                                            <span class="font-bold text-neutral-900">Tunai (Cash di Kasir)</span>
                                        </div>
                                        <span class="text-[10px] font-semibold text-neutral-400">Langsung</span>
                                    </label>
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border border-neutral-200 hover:border-revRed cursor-pointer transition has-[:checked]:border-revRed has-[:checked]:bg-rose-50/50">
                                        <div class="flex items-center gap-2.5">
                                            <input type="radio" name="method" value="qris" {{ old('method') === 'qris' ? 'checked' : '' }} class="text-revRed focus:ring-revRed">
                                            <span class="font-bold text-neutral-900">QRIS Toko</span>
                                        </div>
                                        <span class="text-[10px] font-semibold text-neutral-400">Scan EDC/QR</span>
                                    </label>
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border border-neutral-200 hover:border-revRed cursor-pointer transition has-[:checked]:border-revRed has-[:checked]:bg-rose-50/50">
                                        <div class="flex items-center gap-2.5">
                                            <input type="radio" name="method" value="transfer" {{ old('method') === 'transfer' ? 'checked' : '' }} class="text-revRed focus:ring-revRed">
                                            <span class="font-bold text-neutral-900">Transfer Bank</span>
                                        </div>
                                        <span class="text-[10px] font-semibold text-neutral-400">Mutasi Cek</span>
                                    </label>
                                </div>
                            </div>

                            <!-- LANGKAH 3: VERIFIKASI PEMBAYARAN -->
                            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <span>&check; Verifikasi Pembayaran (Rp {{ number_format($order->balance_due, 0, ',', '.') }})</span>
                            </button>
                        </form>

                        <script>
                            function updateCollateralChecklistCounter() {
                                const badge = document.getElementById('doc-counter-badge');
                                if (!badge) return;
                                const count = document.querySelectorAll('.collateral-doc-cb:checked').length;
                                if (count >= 4) {
                                    badge.textContent = `✓ ${count} dokumen terpilih (Valid)`;
                                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800';
                                } else {
                                    badge.textContent = `${count} / min. 4 dokumen`;
                                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800';
                                }
                            }
                            document.addEventListener('DOMContentLoaded', updateCollateralChecklistCounter);
                        </script>
                    @else
                        <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-200 text-[11px] text-neutral-700 space-y-1.5 leading-relaxed">
                            <div class="font-extrabold text-revText">Tahap Selanjutnya di Store:</div>
                            <p>1. Lakukan <strong>pelunasan sisa 40% langsung di kasir</strong> saat pengambilan alat (Tunai / QRIS / Transfer di store).</p>
                            <p>2. Serahkan <strong>dokumen jaminan wajib</strong> dan lakukan pengecekan unit bersama Store Crew.</p>
                        </div>
                    @endif
                </div>

            <!-- Payment Action Box: Fully Paid & Verified -> Cetak Invoice -->
            @elseif(in_array($order->payment_status, ['paid', 'fully_paid'], true))
                @php
                    $settlementPayment = $order->payments->whereIn('payment_type', ['final_settlement', 'full_payment'])->where('status', 'verified')->sortByDesc('id')->first();
                    $heldCollaterals = $order->collaterals;
                @endphp
                <div class="bg-white rounded-2xl border-2 border-emerald-500 p-6 shadow-md space-y-4">
                    <div class="flex items-center gap-2 text-emerald-700 font-extrabold text-sm">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <span>Pembayaran Terverifikasi Lunas (100%)</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs space-y-1.5">
                        <div class="flex justify-between text-neutral-700">
                            <span>Total Lunas:</span>
                            <strong class="text-emerald-800 font-black">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                        </div>
                        @if($settlementPayment)
                            <div class="flex justify-between text-[11px] text-neutral-600">
                                <span>Metode Pelunasan:</span>
                                <strong class="uppercase text-neutral-900">{{ $settlementPayment->method }}</strong>
                            </div>
                            @if($settlementPayment->verifiedBy)
                                <div class="flex justify-between text-[11px] text-neutral-600">
                                    <span>Diverifikasi Admin:</span>
                                    <strong class="text-neutral-900">{{ $settlementPayment->verifiedBy->name }}</strong>
                                </div>
                            @endif
                        @endif
                    </div>

                    @if($heldCollaterals->isNotEmpty())
                        <div class="space-y-1.5 text-xs">
                            <span class="font-bold text-neutral-800 block text-[11px]">Data / Dokumen Pembeli Terverifikasi:</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($heldCollaterals as $col)
                                    <span class="px-2.5 py-0.5 rounded-full bg-neutral-100 border border-neutral-200 text-[10px] font-bold text-neutral-800 uppercase">
                                        &check; {{ $col->document_type }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Cetak Invoice Resmi -->
                    <a
                        href="{{ route('orders.invoice', $order->order_code) }}"
                        target="_blank"
                        class="w-full py-3.5 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white font-extrabold text-xs shadow-md shadow-revRed/20 transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        <span>Cetak Invoice Resmi</span>
                    </a>

                    @if($hasActiveSubRentals)
                        <p class="text-[11px] text-emerald-700 font-semibold text-center">
                            &check; Unit telah diserahkan kepada penyewa (Aktif Disewa).
                        </p>
                        @if($isStaffAdmin)
                            <a href="{{ route('admin.returns.show', $order->order_code) }}" class="w-full py-2.5 px-4 rounded-xl border border-neutral-300 hover:bg-neutral-50 text-neutral-800 font-bold text-xs transition flex items-center justify-center gap-1.5">
                                <span>Proses Pengembalian Barang &rarr;</span>
                            </a>
                        @endif
                    @elseif($isStaffAdmin && $hasConfirmedSubRentals)
                        <form action="{{ route('admin.orders.pickup', $order->order_code) }}" method="POST" class="pt-2 border-t border-neutral-100">
                            @csrf
                            <button type="submit" class="w-full py-2.5 rounded-xl border border-neutral-300 hover:bg-neutral-50 text-neutral-800 font-bold text-xs transition cursor-pointer">
                                Konfirmasi Serah Terima Unit &rarr;
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            <!-- Aksi Khusus Staff: Tandai No-Show (DP Hangus & Lepas Stok) -->
            @if($isStaffAdmin && $hasConfirmedSubRentals && !$isNoShow && !$isCancelled)
                <details class="bg-white rounded-2xl border border-rose-200 p-5 shadow-xs text-xs">
                    <summary class="font-bold text-revRed cursor-pointer select-none flex items-center justify-between">
                        <span>Tandai No-Show (Tidak Datang)</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-revRed border border-rose-200">DP Hangus</span>
                    </summary>

                    <form action="{{ route('admin.orders.no_show', $order->order_code) }}" method="POST" onsubmit="return confirm('Tandai pesanan {{ $order->order_code }} sebagai No-Show? DP yang sudah masuk akan dinyatakan HANGUS (Rp 0 refund) dan seluruh stok barang akan langsung dilepaskan ke katalog.');" class="mt-4 pt-4 border-t border-rose-100 space-y-3">
                        @csrf
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-[11px] space-y-1 text-rose-900">
                            <p class="font-bold">Konsekuensi No-Show:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                                <li>Status pesanan berubah menjadi <strong>No-Show</strong></li>
                                <li>Dana DP masuk (<strong>Rp {{ number_format($order->dp_paid_amount, 0, ',', '.') }}</strong>) dinyatakan <strong>Hangus (Forfeited)</strong></li>
                                <li>Seluruh stok unit fisik &amp; kru langsung <strong>Dilepaskan (Released)</strong></li>
                            </ul>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-neutral-700 mb-1">Catatan No-Show (Opsional)</label>
                            <textarea name="reason" rows="2" placeholder="Contoh: Pelanggan tidak datang mengambil barang hingga batas waktu Hari-H..." class="w-full px-3 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-800 focus:border-revRed focus:ring-revRed"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white font-extrabold text-xs transition cursor-pointer shadow-xs">
                            Konfirmasi No-Show — Hanguskan DP &amp; Lepas Stok
                        </button>
                    </form>
                </details>
            @endif

            <!-- Kotak Pembatalan Pesanan (via Stored Procedure sp_cancel_rental_order) -->
            @if(!empty($isCancellable))
                <details class="bg-white rounded-2xl border border-neutral-200 p-5 shadow-xs text-xs">
                    <summary class="list-none flex items-center justify-between gap-3 rounded-xl bg-revRed px-4 py-3 font-bold text-white hover:bg-revRedHover cursor-pointer select-none transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-revRed focus-visible:ring-offset-2">
                        <span>Batalkan Pesanan Ini</span>
                        <span class="text-[10px] font-semibold text-white/80">Pasal 3 S&amp;K</span>
                    </summary>

                    <form action="{{ route('orders.cancel', $order->order_code) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan {{ $order->order_code }}? Jadwal unit akan langsung dilepaskan kembali ke katalog.');" class="mt-4 pt-4 border-t border-neutral-100 space-y-3">
                        @csrf
                        @if(!empty($cancelPreview))
                            <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-200 text-[11px] space-y-1 text-neutral-600">
                                <div class="flex justify-between">
                                    <span>Potongan Biaya Batal ({{ number_format($cancelPreview->fee_percentage, 0) }}%):</span>
                                    <strong class="text-revRed">Rp {{ number_format($cancelPreview->fee_amount, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span>Estimasi Refund Dana:</span>
                                    <strong class="text-emerald-700">Rp {{ number_format($cancelPreview->refund_amount, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @endif

                        @if($isStaffAdmin)
                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Jenis Pembatalan (Khusus Staff)</label>
                                <select name="cancellation_type" class="w-full px-3 py-2 rounded-xl border border-neutral-200 bg-white text-xs font-semibold text-neutral-800">
                                    <option value="customer_cancel">Permintaan Pelanggan (Sesuai S&amp;K 25%/50%)</option>
                                    <option value="store_internal_incident">Insiden Internal Toko (Bebas Denda / Refund 100%)</option>
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-[11px] font-bold text-neutral-700 mb-1">Alasan Pembatalan *</label>
                            <textarea name="reason" rows="2" required minlength="5" placeholder="Tuliskan alasan pembatalan pesanan..." class="w-full px-3 py-2 rounded-xl border border-neutral-200 text-xs text-neutral-800 focus:border-revRed focus:ring-revRed"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl border border-rose-300 bg-rose-50 hover:bg-revRed hover:text-white text-revRed font-bold text-xs transition cursor-pointer">
                            Konfirmasi Batalkan Pesanan
                        </button>
                    </form>
                </details>
            @endif
        </div>
    </div>

    @if(session('auto_open_whatsapp') && session('whatsapp_booking_url'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const waUrl = @json(session('whatsapp_booking_url'));
                if (waUrl) {
                    window.open(waUrl, '_blank', 'noopener');
                }
            });
        </script>
    @endif

    @if(session('midtrans_snap_token') && !empty($midtransClientKey))
        <script src="{{ !empty($midtransIsProduction) ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $midtransClientKey }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const snapToken = @json(session('midtrans_snap_token'));
                const fallbackUrl = @json(session('midtrans_redirect_url'));
                if (typeof window.snap !== 'undefined' && snapToken) {
                    window.snap.pay(snapToken, {
                        onSuccess: function () { window.location.reload(); },
                        onPending: function () { window.location.reload(); },
                        onError: function () { window.location.reload(); },
                    });
                } else if (fallbackUrl) {
                    window.open(fallbackUrl, '_blank', 'noopener');
                }
            });
        </script>
    @endif

@endsection
