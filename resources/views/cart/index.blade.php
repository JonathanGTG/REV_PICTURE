@extends('layouts.app')

@section('title', 'Keranjang Sewa — REVPICTURES')

@section('content')
    <div class="flex items-center justify-between mb-6 pb-3 border-b border-revBorder">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-revText tracking-tight">Keranjang Sewa</h1>
            <p class="text-xs text-revSubtext mt-0.5">Periksa kembali daftar perlengkapan dan jadwal sewa sebelum checkout.</p>
        </div>
        @if(!empty($cart))
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('catalog.index') }}#katalog" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-neutral-300 hover:border-revRed hover:text-revRed bg-white text-neutral-800 text-xs font-bold transition shadow-2xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah Barang Lain</span>
                </a>
                <form action="{{ route('cart.clear') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-bold text-revRed hover:text-revRedHover hover:underline flex items-center gap-1.5 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Kosongkan Keranjang
                    </button>
                </form>
            </div>
        @endif
    </div>

    @if(empty($cart))
        <!-- Empty Cart State (Figma Style) -->
        <div class="bg-white rounded-2xl border border-revBorder p-12 text-center max-w-lg mx-auto my-12 shadow-sm">
            <div class="w-20 h-20 rounded-2xl bg-revRedLight text-revRed flex items-center justify-center mx-auto mb-4 border border-red-100">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9m12-9l2 9m-6-4h.01"></path></svg>
            </div>
            <h2 class="text-lg font-extrabold text-revText mb-1">Keranjang sewamu masih kosong</h2>
            <p class="text-xs text-revSubtext mb-6">Pilih kamera, lensa, lighting, atau audio yang kamu butuhkan untuk produksi berikutnya.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-revRed hover:bg-revRedHover text-white font-bold text-xs shadow-md shadow-revRed/20 transition">
                <span>Eksplor Katalog Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    @else
        <!-- 2-Column Cart Layout (Figma Style) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left: Cart Items Grouped by Sub-Rental (8 Cols) -->
            <div class="lg:col-span-8 space-y-5">
                @php $subIdx = 1; @endphp
                @foreach($groupedPreview as $key => $group)
                    <div class="bg-white rounded-2xl border border-revBorder overflow-hidden shadow-sm">
                        <!-- Store & Sub-Rental Group Header -->
                        <div class="p-4 bg-neutral-900 text-white flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-revRed text-white text-[10px] font-black uppercase tracking-wider">
                                    Sub-Rental #{{ $subIdx++ }}
                                </span>
                                <span class="text-xs font-bold text-neutral-200">{{ $group['meta']['rate_label'] }}</span>
                            </div>
                            <div class="text-[11px] text-neutral-300 flex items-center gap-1.5">
                                <span>Ambil: <strong class="text-white">{{ $group['meta']['start_display'] }}</strong></span>
                                <span class="text-neutral-500">&rarr;</span>
                                <span>Kembali: <strong class="text-revRed font-semibold">{{ $group['meta']['due_display'] }} WIB</strong></span>
                            </div>
                        </div>

                        <!-- Item Rows -->
                        <div class="divide-y divide-neutral-100 p-5 space-y-4">
                            @foreach($group['items'] as $rowId => $item)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 first:pt-0">
                                    <div class="flex items-start gap-4">
                                        <!-- Thumbnail Frame -->
                                        <div class="w-20 h-20 rounded-xl bg-neutral-100 flex-shrink-0 flex items-center justify-center text-neutral-400 border border-neutral-200 overflow-hidden">
                                            @if(!empty($item['thumbnail_url']))
                                                <img src="{{ $item['thumbnail_url'] }}" alt="{{ $item['product_name'] }}" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-9 h-9" fill="currentColor" viewBox="0 0 24 24"><path d="M4 4h3l2-2h6l2 2h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm8 3a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>
                                            @endif
                                        </div>

                                        <div class="space-y-1">
                                            <span class="text-[10px] uppercase font-bold tracking-wider text-revRed bg-revRedLight px-2 py-0.5 rounded">{{ $item['brand'] }}</span>
                                            <a href="{{ route('catalog.show', $item['product_slug']) }}" class="block text-sm font-bold text-revText hover:text-revRed transition leading-snug">
                                                {{ $item['product_name'] }}
                                            </a>
                                            <div class="text-[11px] text-revSubtext">
                                                Include: {{ implode(', ', $item['inclusions']) }}
                                            </div>
                                            <div class="text-xs font-semibold text-neutral-700 pt-0.5">
                                                {{ $item['quantity'] }} Unit &times; Rp {{ number_format($item['unit_price'], 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 border-t sm:border-t-0 pt-3 sm:pt-0">
                                        <div class="text-base font-black text-revText">
                                            Rp {{ number_format($item['line_total'], 0, ',', '.') }}
                                        </div>
                                        <form action="{{ route('cart.remove', $rowId) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-revRed hover:text-revRedHover hover:underline flex items-center gap-1 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <!-- S&K Rental Notice Box -->
                <div class="bg-white rounded-2xl border border-revBorder p-5 text-xs text-revSubtext space-y-2 shadow-xs">
                    <div class="flex items-center gap-2 font-bold text-revText text-xs">
                        <span class="w-5 h-5 rounded-full bg-revRedLight text-revRed flex items-center justify-center text-xs font-black">!</span>
                        Ketentuan Pengambilan Unit di REV PICTURE Medan:
                    </div>
                    <ul class="list-disc list-inside space-y-1.5 text-neutral-600 pl-1 text-[11px] leading-relaxed">
                        <li>Tinggalkan <strong>4 Dokumen Asli (KTP, SIM, KK, BPKB, STNK, Ijazah, Paspor, NPWP)</strong> atas <strong>1 nama identitas yang sama</strong> sebagai jaminan fisik.</li>
                        <li>Informasikan akun Instagram aktif dan bersedia difoto saat serah terima unit di store.</li>
                        <li>Pelunasan tagihan wajib diselesaikan saat pengambilan alat sebelum serah terima fisik dilakukan.</li>
                    </ul>
                </div>
            </div>

            <!-- Right: Order Summary Card (4 Cols) -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-sm sticky top-24 space-y-5">
                    <h2 class="font-extrabold text-base text-revText pb-3 border-b border-revBorder">Ringkasan Booking</h2>

                    <div class="space-y-2 text-xs text-revSubtext">
                        <div class="flex items-center justify-between">
                            <span>Total Item</span>
                            <span class="font-bold text-revText">{{ count($cart) }} Unit</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Estimasi Subtotal</span>
                            <span class="font-bold text-revText">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-revBorder space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-revText">Total Nilai Sewa</span>
                            <span class="font-black text-xl text-revRed">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-3 bg-red-50/80 rounded-xl border border-red-100 text-[11px] space-y-1">
                            <div class="flex items-center justify-between font-bold text-revRed">
                                <span>Wajib Booking Fee (DP 60%):</span>
                                <span>Rp {{ number_format(round($grandTotal * 0.6), 0, ',', '.') }}</span>
                            </div>
                            <p class="text-[10px] text-neutral-500 leading-tight">Bayar DP 60% saat checkout untuk mengunci jadwal unit fisik. Sisa 40% dilunasi langsung di kasir saat pengambilan alat.</p>
                        </div>
                    </div>

                    @guest
                        <!-- Login Gate -->
                        <div class="p-4 rounded-xl bg-neutral-900 text-white text-xs space-y-3">
                            <p class="font-bold text-neutral-100">Masuk akun untuk lanjut booking:</p>
                            <p class="text-[11px] text-neutral-400 leading-relaxed">Sesuai SOP REV PICTURE, pelanggan wajib login atau registrasi akun agar verifikasi identitas dapat diproses.</p>
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <a href="{{ route('login') }}" class="text-center py-2.5 rounded-xl border border-neutral-700 text-white font-bold text-xs hover:bg-neutral-800 transition">
                                    Masuk
                                </a>
                                <a href="{{ route('register') }}" class="text-center py-2.5 rounded-xl bg-revRed text-white font-bold text-xs hover:bg-revRedHover transition shadow-sm">
                                    Daftar
                                </a>
                            </div>
                        </div>
                    @else
                        @php
                            $initialClientType = old('customer_type', $profile->customer_type ?? 'personal');
                            $cartHasDelivery = collect($cart)->contains(fn($c) => ($c['pickup_method'] ?? 'pickup') === 'delivery');
                            $initialPickupMethod = old('pickup_method', $cartHasDelivery ? 'delivery' : 'pickup');
                        @endphp
                        <!-- Booking Form (Figma Red Style) -->
                        <form action="{{ route('checkout.submit') }}" method="POST" class="space-y-3.5 pt-1">
                            @csrf

                            <!-- PILAR 2: SEGMENTASI PELANGGAN -->
                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Kategori / Tipe Penyewa *</label>
                                <select name="customer_type" id="checkout-client-type" onchange="syncCheckoutClientType()" class="w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText font-bold focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition bg-white">
                                    <option value="personal" {{ $initialClientType === 'personal' ? 'selected' : '' }}>Personal / Perorangan (Jaminan 4 ID Fisik)</option>
                                    <option value="production_house" {{ $initialClientType === 'production_house' ? 'selected' : '' }}>Production House / PH (Jaminan PO Resmi)</option>
                                    <option value="corporate_agency" {{ $initialClientType === 'corporate_agency' ? 'selected' : '' }}>Corporate / Agensi / Instansi (Jaminan PO Resmi)</option>
                                </select>
                            </div>

                            <!-- Metode Pengambilan (Wajib Ambil di Tempat kecuali Korporat/Perusahaan) -->
                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Metode Pengambilan *</label>
                                <div id="pickup-personal-locked" class="{{ $initialClientType === 'personal' ? '' : 'hidden' }} rounded-xl border border-neutral-200 bg-neutral-100 px-3.5 py-2 flex items-center justify-between">
                                    <span class="text-xs font-bold text-neutral-800">Ambil di Tempat (Store REV PICTURE)</span>
                                    <span class="text-[10px] font-semibold text-neutral-500">Wajib Personal</span>
                                </div>
                                <select name="pickup_method" id="checkout-pickup-method" class="{{ $initialClientType === 'personal' ? 'hidden' : '' }} w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText font-bold focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition bg-white">
                                    <option value="pickup" {{ $initialPickupMethod === 'pickup' ? 'selected' : '' }}>Ambil di Tempat (Store REV PICTURE)</option>
                                    <option value="delivery" {{ $initialPickupMethod === 'delivery' ? 'selected' : '' }}>Kirim ke Lokasi / Kantor (Khusus Korporat & Perusahaan)</option>
                                </select>
                                <p id="pickup-helper-note" class="text-[10px] text-neutral-500 mt-1">
                                    {{ $initialClientType === 'personal' ? 'Penyewa perorangan wajib mengambil alat langsung di store. Pengantaran hanya tersedia untuk Korporat / Perusahaan.' : 'Akun Korporat / Production House dapat memilih ambil di store atau pengantaran ke lokasi.' }}
                                </p>
                            </div>

                            <!-- Bidang Khusus B2B (Production House & Corporate) -->
                            <div id="corporate-fields-box" class="{{ $initialClientType === 'personal' ? 'hidden' : '' }} p-3 bg-neutral-50 rounded-xl border border-neutral-200 space-y-2.5">
                                <div class="text-[11px] font-bold text-revText flex items-center gap-1.5">
                                    <span class="w-4 h-4 rounded-full bg-neutral-900 text-white flex items-center justify-center text-[10px]">PO</span>
                                    Identitas Korporat & Penugasan Resmi
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-neutral-600 mb-0.5">Nama Instansi / Production House *</label>
                                    <input type="text" name="company_name"
                                           value="{{ old('company_name', $profile->company_name ?? '') }}"
                                           placeholder="PT / CV / Studio Multimedia"
                                           class="w-full rounded-lg border border-neutral-300 px-3 py-1.5 text-xs text-revText focus:border-revRed focus:outline-none">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-neutral-600 mb-0.5">No. Purchase Order (PO) *</label>
                                        <input type="text" name="corporate_po_number"
                                               value="{{ old('corporate_po_number', $profile->corporate_po_number ?? '') }}"
                                               placeholder="PO-2026/REV/001"
                                               class="w-full rounded-lg border border-neutral-300 px-3 py-1.5 text-xs text-revText focus:border-revRed focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-neutral-600 mb-0.5">Jabatan PIC *</label>
                                        <input type="text" name="pic_position"
                                               value="{{ old('pic_position', $profile->pic_position ?? '') }}"
                                               placeholder="Producer / Unit Manager"
                                               class="w-full rounded-lg border border-neutral-300 px-3 py-1.5 text-xs text-revText focus:border-revRed focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-neutral-600 mb-0.5">NPWP Instansi (Opsional)</label>
                                    <input type="text" name="company_npwp"
                                           value="{{ old('company_npwp', $profile->company_npwp ?? '') }}"
                                           placeholder="Nomor NPWP Badan Usaha"
                                           class="w-full rounded-lg border border-neutral-300 px-3 py-1.5 text-xs text-revText focus:border-revRed focus:outline-none">
                                </div>
                                <p class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 p-2 rounded border border-emerald-100">
                                    &check; Verifikasi PO resmi membebaskan kewajiban penahanan 4 dokumen jaminan fisik pribadi (dialihkan ke pertanggungjawaban hukum perusahaan).
                                </p>
                            </div>

                            <div>
                                <label id="label-pic-or-renter" class="block text-[11px] font-bold text-neutral-700 mb-1">
                                    {{ $initialClientType === 'personal' ? 'Nama Penyewa Sesuai KTP *' : 'Nama PIC / Penanggung Jawab *' }}
                                </label>
                                <input type="text" name="full_name" required
                                       value="{{ old('full_name', $profile->full_name ?? $user->name) }}"
                                       class="w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-bold text-neutral-700 mb-1">WhatsApp *</label>
                                    <input type="text" name="phone_whatsapp" required
                                           value="{{ old('phone_whatsapp', $profile->phone_whatsapp ?? $user->phone) }}"
                                           class="w-full rounded-xl border border-revBorder px-3 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-neutral-700 mb-1">NIK KTP Penanggung Jawab *</label>
                                    <input type="text" name="nik" required
                                           value="{{ old('nik', $profile->nik ?? '') }}"
                                           placeholder="16 Digit NIK"
                                           class="w-full rounded-xl border border-revBorder px-3 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Instagram Aktif *</label>
                                <input type="text" name="instagram_handle" required
                                       value="{{ old('instagram_handle', $profile->instagram_handle ?? '') }}"
                                       placeholder="@username_ig"
                                       class="w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Alamat Domisili / Kantor *</label>
                                <textarea name="address" rows="2" required
                                          class="w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">{{ old('address', $profile->address ?? '') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-neutral-700 mb-1">Catatan Sewa (Opsional)</label>
                                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Acara wedding / shoot outdoor"
                                       class="w-full rounded-xl border border-revBorder px-3.5 py-2 text-xs text-revText focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition">
                            </div>

                            <label class="flex items-start gap-2.5 pt-1 cursor-pointer">
                                <input type="checkbox" name="terms_accepted" value="1" required class="mt-0.5 rounded text-revRed focus:ring-revRed border-revBorder">
                                <span class="text-[11px] text-neutral-600 leading-snug">
                                    Saya menyetujui <strong>SOP REV PICTURE</strong> dan bersedia memenuhi ketentuan jaminan sewa (4 Dokumen Asli untuk Personal, atau Garansi PO Resmi untuk Korporat).
                                </span>
                            </label>

                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 cursor-pointer">
                                <input type="checkbox" name="connect_whatsapp" value="1" checked class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-600 border-emerald-300">
                                <span class="text-[11px] text-emerald-900 leading-snug">
                                    <strong>Hubungkan ke WhatsApp Admin</strong> setelah booking (data diri &amp; rincian pesanan akan terisi otomatis di chat WhatsApp).
                                </span>
                            </label>

                            <!-- Big Crimson Action Button -->
                            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white font-extrabold text-xs shadow-md shadow-revRed/20 transition flex items-center justify-center gap-2">
                                <span>Konfirmasi Booking Sekarang</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        </form>

                        <script>
                            function syncCheckoutClientType() {
                                const typeEl = document.getElementById('checkout-client-type');
                                if (!typeEl) return;
                                const isPersonal = typeEl.value === 'personal';

                                const corpBox = document.getElementById('corporate-fields-box');
                                const lockedPickup = document.getElementById('pickup-personal-locked');
                                const selectPickup = document.getElementById('checkout-pickup-method');
                                const pickupNote = document.getElementById('pickup-helper-note');
                                const nameLabel = document.getElementById('label-pic-or-renter');

                                if (isPersonal) {
                                    corpBox?.classList.add('hidden');
                                    lockedPickup?.classList.remove('hidden');
                                    if (selectPickup) {
                                        selectPickup.value = 'pickup';
                                        selectPickup.classList.add('hidden');
                                    }
                                    if (pickupNote) {
                                        pickupNote.textContent = 'Penyewa perorangan wajib mengambil alat langsung di store. Pengantaran hanya tersedia untuk Korporat / Perusahaan.';
                                    }
                                    if (nameLabel) {
                                        nameLabel.textContent = 'Nama Penyewa Sesuai KTP *';
                                    }
                                } else {
                                    corpBox?.classList.remove('hidden');
                                    lockedPickup?.classList.add('hidden');
                                    selectPickup?.classList.remove('hidden');
                                    if (pickupNote) {
                                        pickupNote.textContent = 'Akun Korporat / Production House dapat memilih ambil di store atau pengantaran ke lokasi.';
                                    }
                                    if (nameLabel) {
                                        nameLabel.textContent = 'Nama PIC / Penanggung Jawab *';
                                    }
                                }
                            }
                        </script>
                    @endguest
                </div>
            </div>
        </div>
    @endif
@endsection
