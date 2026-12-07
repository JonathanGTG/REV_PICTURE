@extends('layouts.app')

@section('title', $product->name . ' — REVPICTURES Multimedia Rental')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <!-- Breadcrumb (Figma Screen 3) -->
        <nav class="flex items-center gap-2 text-xs text-revSubtext mb-6 flex-wrap">
            <a href="{{ route('catalog.index') }}" class="hover:text-revRed transition">Beranda</a>
            <span>/</span>
            <a href="{{ route('catalog.index') }}#katalog" class="hover:text-revRed transition">Katalog</a>
            <span>/</span>
            <span class="text-slate-600">{{ $product->category->name ?? 'Gear' }}</span>
            <span>/</span>
            <span class="text-slate-900 font-bold truncate max-w-xs">{{ $product->name }}</span>
        </nav>

        <!-- Product Grid: 2 Columns (Figma Screen 3) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left Column: Visual Gallery, Description, Specs & Steps (7 Cols) -->
            <div class="lg:col-span-7 space-y-8">
                <!-- Large Image Preview -->
                @php
                    $mainImgBase = $product->thumbnail_path ?: 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32';
                    $parentSlug = $product->category?->parent?->slug ?? $product->category?->slug ?? '';
                    $secondaryShot = match ($parentSlug) {
                        'lensa' => 'https://images.unsplash.com/photo-1758109683112-de123797b54a',
                        'lighting-studio' => 'https://images.unsplash.com/photo-1768818928341-3b31b8965c6d',
                        'audio-communication' => 'https://images.unsplash.com/photo-1580493783887-8c874c534e93',
                        'stabilizer-grip' => 'https://images.unsplash.com/photo-1611239579666-3c58b449bdc6',
                        'broadcast-streaming' => 'https://images.unsplash.com/photo-1547082299-de196ea013d6',
                        'aksesoris-daya' => 'https://images.unsplash.com/photo-1772289447269-000078170963',
                        default => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32',
                    };
                    if ($secondaryShot === $mainImgBase) {
                        $secondaryShot = 'https://images.unsplash.com/photo-1582996582165-a0fa38015e45';
                    }
                    $galleryUrls = [
                        $mainImgBase . '?auto=format&fit=crop&w=960&q=85',
                        $mainImgBase . '?auto=format&fit=crop&w=960&h=720&crop=focalpoint&fp-z=1.35&q=85',
                        $secondaryShot . '?auto=format&fit=crop&w=960&q=85',
                    ];
                @endphp
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs">
                    <div class="aspect-4/3 rounded-xl bg-neutral-100 flex items-center justify-center relative overflow-hidden mb-4">
                        <span class="absolute top-3 left-3 z-10 px-2.5 py-1 rounded bg-revRed text-white text-[10px] font-extrabold uppercase tracking-wider shadow-xs">
                            {{ $product->category->name ?? 'Gear' }}
                        </span>
                        <img 
                            id="main-preview-img"
                            src="{{ $galleryUrls[0] }}" 
                            alt="{{ $product->name }}" 
                            class="w-full h-full object-cover"
                        >
                    </div>

                    <!-- Thumbnails row -->
                    <div class="flex items-center gap-3">
                        @foreach($galleryUrls as $idx => $gUrl)
                            <button
                                type="button"
                                onclick="switchProductGallery(this, @js($gUrl))"
                                class="gallery-thumb-btn w-16 h-16 rounded-lg bg-neutral-100 overflow-hidden transition cursor-pointer {{ $idx === 0 ? 'border-2 border-revRed' : 'border border-revBorder hover:border-neutral-400' }}"
                            >
                                <img src="{{ $gUrl }}" alt="{{ $product->name }} view {{ $idx + 1 }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Tentang Produk (Figma Screen 3) -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                        Tentang Produk
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        {{ $product->description }} Perlengkapan resmi profesional REVPICTURES Medan dirawat berkala dan terkalibrasi siap pakai untuk berbagai kebutuhan syuting video, liputan event, wedding, broadcast, maupun fotografi profesional.
                    </p>

                    <!-- 2x2 Specs Box (Figma Screen 3) -->
                    @php
                        $currentReadyUnits = max(0, (int) ($availableStockCount ?? $product->units->where('condition_status', 'available')->count()));
                        $unitTitle = $product->is_package ? 'Set Paket' : 'Unit';
                    @endphp
                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">Tipe Produk</span>
                            <span class="text-xs font-bold text-slate-900 mt-0.5 block">{{ $product->category->name ?? 'Multimedia Gear' }}</span>
                        </div>
                        <div id="spec-availability-box" class="p-3 rounded-xl border transition {{ $currentReadyUnits > 0 ? 'bg-slate-50 border-slate-100' : 'bg-rose-50/80 border-rose-200' }}">
                            <span class="text-[10px] {{ $currentReadyUnits > 0 ? 'text-slate-400' : 'text-rose-500' }} block uppercase font-bold" id="spec-availability-title">Status Ketersediaan</span>
                            <span id="spec-availability-text" class="text-xs font-bold mt-0.5 flex items-center gap-1.5 {{ $currentReadyUnits > 0 ? 'text-emerald-600' : 'text-revRed' }}">
                                <span id="spec-availability-dot" class="w-2 h-2 rounded-full inline-block {{ $currentReadyUnits > 0 ? 'bg-emerald-500 animate-pulse' : 'bg-revRed' }}"></span>
                                <span id="spec-availability-label">
                                    @if($currentReadyUnits > 0)
                                        Ready ({{ $currentReadyUnits }} {{ $unitTitle }} Tersedia)
                                    @else
                                        Unready (0 {{ $unitTitle }} Tersedia)
                                    @endif
                                </span>
                            </span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">Merek & Seri</span>
                            <span class="text-xs font-bold text-slate-900 mt-0.5 block">{{ $product->brand }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 block uppercase font-bold">Pendampingan Crew</span>
                            <span class="text-xs font-bold text-slate-900 mt-0.5 block">
                                @if(($product->required_crew_count ?? 0) > 0)
                                    Wajib {{ $product->required_crew_count }} Orang Crew {{ $product->crew_daily_fee > 0 ? '(+Rp ' . number_format($product->crew_daily_fee, 0, ',', '.') . '/hari)' : '(Sudah Termasuk)' }}
                                @else
                                    Lepas Kunci (Tanpa Crew)
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Kelengkapan Bawaan (INCLUDING) -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3 flex items-center justify-between">
                        <span>Kelengkapan Bawaan (INCLUDING)</span>
                        <span class="text-[11px] font-normal text-slate-500">Standar Serah-Terima Toko</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        @foreach($product->inclusions as $inc)
                            @if($inc->includedProduct)
                                <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900">{{ $inc->item_name }}</span>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white font-extrabold text-[9px]">Bisa Sewa Terpisah</span>
                                        </div>
                                        <a href="{{ route('catalog.show', $inc->includedProduct->slug) }}" class="text-[11px] text-emerald-700 font-semibold hover:underline inline-flex items-center gap-0.5 mt-0.5">
                                            Sewa ekstra (@ Rp {{ number_format($inc->includedProduct->rates->first()?->price ?? 0, 0, ',', '.') }}) &rarr;
                                        </a>
                                    </div>
                                    <span class="px-2.5 py-1 rounded bg-emerald-600 text-white font-extrabold text-xs shrink-0">
                                        {{ $inc->quantity }}x
                                    </span>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-700">{{ $inc->item_name }}</span>
                                        <span class="text-[10px] text-slate-400">(Bawaan Paket)</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 font-bold text-xs shrink-0">
                                        {{ $inc->quantity }}x
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <!-- Booking dalam 3 Langkah (Figma Screen 3) -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                        Booking dalam 3 Langkah
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-revRed text-white font-black flex items-center justify-center text-xs shrink-0">1</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Pilih jadwal sewa</h4>
                                <p class="text-slate-500 text-[11px] mt-0.5">Tentukan tanggal ambil dan durasi yang Anda inginkan.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-revRed text-white font-black flex items-center justify-center text-xs shrink-0">2</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Konfirmasi booking</h4>
                                <p class="text-slate-500 text-[11px] mt-0.5">Selesaikan checkout & bayar DP/Lunas via QRIS/VA.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-revRed text-white font-black flex items-center justify-center text-xs shrink-0">3</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Ambil peralatan</h4>
                                <p class="text-slate-500 text-[11px] mt-0.5">Bawa 4 dokumen fisik jaminan di store REVPICTURES.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sticky Booking Card (5 Cols) (Figma Screen 3) -->
            @php
                $sortedRates = $product->rates->where('is_active', true)->sortBy('duration_hours')->values();
                $minRateObj = $sortedRates->sortBy('price')->first();
                $maxStockUnits = max(1, $currentReadyUnits);
                $preselectedRateCode = old('rate_code', '');
                $isInternalStaff = auth()->check() && in_array(auth()->user()->role, ['admin', 'crew', 'owner'], true);
                $isB2BCustomer = auth()->check() && auth()->user()->role === 'customer' && auth()->user()->customerProfile?->isB2B();
            @endphp
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-md sticky top-24 space-y-5">
                    <!-- Product Header -->
                    <div>
                        <span
                            id="header-stock-badge"
                            class="px-3 py-1 rounded-full border text-[10px] font-bold uppercase tracking-wider inline-flex items-center gap-1.5 mb-2 font-heading {{ $currentReadyUnits > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-revRed text-white border-revRed' }}"
                        >
                            <span id="header-stock-dot" class="w-1.5 h-1.5 rounded-full {{ $currentReadyUnits > 0 ? 'bg-emerald-500 animate-pulse' : 'bg-white' }}"></span>
                            <span id="header-stock-text">
                                {{ $currentReadyUnits > 0 ? "Ready ({$currentReadyUnits} " . ($product->is_package ? 'Set' : 'Unit') . ')' : "Unready (0 " . ($product->is_package ? 'Set' : 'Unit') . ')' }}
                            </span>
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 leading-tight font-heading">
                            {{ $product->name }}
                        </h1>
                        <p class="text-xs text-neutral-500 mt-1">
                            {{ $product->category->name ?? 'Kamera' }} &bull; {{ $product->brand }} &bull; Siap pakai profesional
                        </p>
                    </div>

                    <!-- Price Banner -->
                    <div class="py-2">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-black text-revRed font-heading" id="display-price">
                                Mulai Rp {{ number_format($minRateObj?->price ?? 0, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-neutral-400 font-normal" id="display-rate-label">
                                {{ ($minRateObj?->rate_code === '8_hours') ? '/ 8 jam' : (($minRateObj?->rate_code === '7_days') ? '/ 7 hari' : '/ hari') }}
                            </span>
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium space-y-1">
                            @foreach($errors->all() as $err)
                                <p>&bull; {{ $err }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if($isInternalStaff)
                        <!-- Mode Tinjau Internal (Read-Only untuk Admin, Crew, Owner) -->
                        <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-4">
                            <div class="border-b border-slate-200/80 pb-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-900 text-white mb-2">
                                    Mode Tinjau Internal ({{ strtoupper(auth()->user()->role) }})
                                </span>
                                <h3 class="text-sm font-bold text-slate-900 font-heading">Daftar Tarif Sewa</h3>
                                <p class="text-[11px] text-neutral-500 mt-0.5">Referensi harga resmi yang tampil untuk penyewa.</p>
                            </div>

                            <div class="grid grid-cols-{{ min(max($sortedRates->count(), 1), 3) }} gap-2">
                                @foreach($sortedRates as $rate)
                                    <div class="p-2.5 rounded-xl border border-slate-200 bg-white text-center font-heading">
                                        <span class="font-bold block text-xs text-slate-800">{{ $rate->rate_label }}</span>
                                        <span class="text-[11px] text-revRed font-bold font-sans">Rp {{ number_format($rate->price, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                                <p class="font-bold mb-1">Pemesanan Dinonaktifkan untuk Akun Internal</p>
                                <p class="text-[11px] text-amber-800">
                                    Akun <strong>{{ strtoupper(auth()->user()->role) }}</strong> hanya dapat melihat katalog, spesifikasi, dan ketersediaan stok. Pemesanan sewa hanya dapat dilakukan menggunakan akun pelanggan (<code>customer</code>).
                                </p>
                            </div>

                            @php
                                $staffDashRoute = match(auth()->user()->role) {
                                    'owner' => route('owner.dashboard'),
                                    'admin' => route('admin.dashboard'),
                                    default => route('crew.dashboard'),
                                };
                                $staffDashLabel = match(auth()->user()->role) {
                                    'owner' => 'Kembali ke Dashboard Owner',
                                    'admin' => 'Kembali ke Panel Kasir & Admin',
                                    default => 'Kembali ke Portal Crew',
                                };
                            @endphp
                            <a href="{{ $staffDashRoute }}" class="w-full py-3 rounded-full font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 font-heading bg-slate-900 hover:bg-black text-white">
                                <span>&larr; {{ $staffDashLabel }}</span>
                            </a>
                        </div>
                    @else
                    <!-- Booking Form (Figma Card Container) -->
                    <div class="p-5 rounded-2xl border border-slate-200 bg-white shadow-2xs space-y-4">
                        <div class="border-b border-slate-100 pb-3">
                            <h3 class="text-sm font-bold text-slate-900 font-heading">Booking peralatan</h3>
                            <p class="text-[11px] text-neutral-500 mt-0.5">Pilih paket durasi sewa untuk menampilkan estimasi harga.</p>
                        </div>

                        <form action="{{ route('cart.add') }}" method="POST" id="booking-form" class="space-y-4 text-xs">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <!-- Opsi Paket Tarif -->
                            <div id="duration-selector-box">
                                <label class="font-bold text-slate-800 block mb-1.5 font-heading">Pilihan Durasi Sewa <span class="text-revRed">*</span></label>
                                <div class="grid grid-cols-{{ min(max($sortedRates->count(), 1), 3) }} gap-2">
                                    @foreach($sortedRates as $rate)
                                        <label class="cursor-pointer">
                                            <input 
                                                type="radio" 
                                                name="rate_code" 
                                                value="{{ $rate->rate_code }}" 
                                                data-price="{{ (float) $rate->price }}"
                                                data-duration="{{ (int) $rate->duration_hours }}"
                                                data-label="{{ $rate->rate_label }}"
                                                {{ $preselectedRateCode === $rate->rate_code ? 'checked' : '' }}
                                                class="peer sr-only"
                                                onchange="updateCalculations()"
                                            >
                                            <div class="p-2.5 rounded-xl border border-slate-200 hover:border-slate-300 peer-checked:border-revRed peer-checked:bg-rose-50/60 peer-checked:text-revRed text-slate-700 transition text-center font-heading">
                                                <span class="font-bold block text-xs">{{ $rate->rate_label }}</span>
                                                <span class="text-[11px] text-slate-500 peer-checked:text-revRed font-sans">Rp {{ number_format($rate->price, 0, ',', '.') }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                <p id="duration-warning" class="hidden text-[11px] text-revRed font-semibold mt-1.5">
                                    Silakan pilih durasi sewa terlebih dahulu.
                                </p>
                            </div>

                            <!-- Date & Time Inputs -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3 rounded-xl border border-slate-200 bg-[#F8F8F8]">
                                    <label class="text-[10px] font-bold text-slate-600 block mb-1 font-heading">Tanggal ambil</label>
                                    <input 
                                        type="date" 
                                        name="start_date" 
                                        id="input-start-date"
                                        value="{{ old('start_date', now()->addDay()->toDateString()) }}" 
                                        min="{{ now()->toDateString() }}"
                                        class="w-full bg-transparent text-xs font-bold text-slate-900 focus:outline-none"
                                        onchange="updateCalculations()"
                                        required
                                    >
                                    <div class="mt-1">
                                        <select 
                                            name="start_time" 
                                            id="input-start-time"
                                            class="w-full bg-transparent text-[11px] font-semibold text-neutral-600 focus:outline-none"
                                            onchange="updateCalculations()"
                                            required
                                        >
                                            @php
                                                $times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00', '22:00'];
                                                $selectedTime = old('start_time', '10:00');
                                            @endphp
                                            @foreach($times as $t)
                                                <option value="{{ $t }}" {{ $t === $selectedTime ? 'selected' : '' }}>{{ $t }} WIB</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="p-3 rounded-xl border border-slate-200 bg-[#F8F8F8]">
                                    <label class="text-[10px] font-bold text-slate-600 block mb-1 font-heading">Tanggal kembali</label>
                                    <div class="flex items-center justify-between">
                                        <span id="display-return-date" class="text-xs font-bold text-slate-400 block truncate">
                                            Pilih durasi dahulu
                                        </span>
                                    </div>
                                    <span id="display-return-time" class="text-[11px] font-semibold text-neutral-400 block mt-1">--:-- WIB</span>
                                </div>
                            </div>

                            <!-- Jumlah Hari Sewa (Aktif saat paket Harian / 1 Hari dipilih) -->
                            <div id="days-selector-wrapper" class="hidden p-3 rounded-xl border border-slate-200 bg-[#F8F8F8]">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <label for="input-days" class="text-[11px] font-bold text-slate-800 block font-heading">Jumlah Hari Sewa</label>
                                        <p class="text-[10px] text-neutral-500">Tambah durasi sewa harian (1 – 30 hari)</p>
                                    </div>
                                    <div class="flex items-center justify-between border border-slate-200 rounded-xl px-2 py-1 bg-white w-28 shrink-0">
                                        <button type="button" onclick="adjustDays(-1)" class="w-6 h-6 flex items-center justify-center text-slate-600 hover:bg-slate-100 rounded font-bold transition cursor-pointer">&minus;</button>
                                        <input
                                            type="number"
                                            name="days"
                                            id="input-days"
                                            value="{{ old('days', 1) }}"
                                            min="1"
                                            max="30"
                                            oninput="updateCalculations()"
                                            class="w-10 text-center font-bold text-slate-900 text-xs bg-transparent focus:outline-none"
                                        >
                                        <button type="button" onclick="adjustDays(1)" class="w-6 h-6 flex items-center justify-center text-slate-600 hover:bg-slate-100 rounded font-bold transition cursor-pointer">+</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Jumlah Unit & Metode Pengambilan -->
                            <div class="grid grid-cols-2 gap-3 items-start">
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-bold text-slate-800 font-heading">Jumlah unit</label>
                                        <span id="stock-count-label" class="text-[10px] {{ $currentReadyUnits > 0 ? 'text-emerald-700 font-semibold' : 'text-revRed font-bold' }}">
                                            {{ $currentReadyUnits > 0 ? "Ready: {$currentReadyUnits}" : 'Unready (0)' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between border border-slate-200 rounded-xl px-2 py-1.5 bg-[#F8F8F8]">
                                        <button type="button" onclick="adjustQty(-1)" class="w-6 h-6 flex items-center justify-center text-slate-600 hover:bg-slate-200 rounded font-bold transition cursor-pointer">&minus;</button>
                                        <input
                                            type="number"
                                            name="quantity"
                                            id="input-qty"
                                            value="{{ old('quantity', 1) }}"
                                            min="1"
                                            max="{{ $maxStockUnits }}"
                                            oninput="onManualQtyInput()"
                                            class="w-10 text-center font-bold text-slate-900 text-xs bg-transparent focus:outline-none"
                                        >
                                        <button type="button" onclick="adjustQty(1)" class="w-6 h-6 flex items-center justify-center text-slate-600 hover:bg-slate-200 rounded font-bold transition cursor-pointer">+</button>
                                    </div>
                                    <p id="qty-stock-hint" class="hidden text-[10px] text-revRed font-medium mt-1">
                                        {{ $currentReadyUnits > 0 ? "Maksimal stok tersedia: {$currentReadyUnits} " . ($product->is_package ? 'set' : 'unit') . '.' : 'Stok habis (0 unit) pada jadwal ini.' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold text-slate-800 block mb-1 font-heading">Metode pengambilan</label>
                                    @if($isB2BCustomer)
                                        <div class="border border-slate-200 rounded-xl px-3 py-1.5 bg-[#F8F8F8]">
                                            <select name="pickup_method" class="w-full bg-transparent text-xs font-semibold text-slate-900 focus:outline-none cursor-pointer">
                                                <option value="pickup" {{ old('pickup_method') === 'pickup' ? 'selected' : '' }}>Ambil di tempat</option>
                                                <option value="delivery" {{ old('pickup_method') === 'delivery' ? 'selected' : '' }}>Kirim ke lokasi (Medan)</option>
                                            </select>
                                        </div>
                                        <p class="text-[10px] text-emerald-700 font-medium mt-1">Akun Korporat/PH dapat memilih pengantaran.</p>
                                    @else
                                        <input type="hidden" name="pickup_method" value="pickup">
                                        <div class="border border-slate-200 rounded-xl px-3 py-1.5 bg-neutral-100 flex items-center justify-between text-slate-700 select-none" title="Wajib ambil di tempat untuk penyewa personal">
                                            <span class="text-xs font-bold text-slate-800">Ambil di tempat</span>
                                            <svg class="w-3.5 h-3.5 text-neutral-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                        </div>
                                        <p class="text-[10px] text-neutral-400 mt-1 leading-tight">Wajib ambil di store (antar khusus Korporat/Perusahaan).</p>
                                    @endif
                                </div>
                            </div>

                            <!-- Ringkasan Sewa (Figma Screen 3) -->
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <span class="font-bold text-slate-900 block text-xs font-heading">Ringkasan sewa</span>
                                <div class="flex justify-between text-neutral-600 text-xs gap-2">
                                    <span id="summary-calc-breakdown" class="text-neutral-400 italic">Pilih durasi 8 Jam / 1 Hari terlebih dahulu</span>
                                    <span id="summary-calc-total" class="font-bold text-slate-400 shrink-0">&mdash;</span>
                                </div>
                                <div id="summary-crew-row" class="hidden flex justify-between text-neutral-600 text-xs gap-2">
                                    <span id="summary-crew-label">Biaya pengawal wajib</span>
                                    <span id="summary-crew-total" class="font-bold text-slate-900 shrink-0">Rp 0</span>
                                </div>
                                <div class="flex justify-between text-neutral-400 text-[11px]">
                                    <span id="summary-duration">Belum ada durasi dipilih &bull; 1 {{ $product->is_package ? 'set' : 'unit' }}</span>
                                </div>
                                <div class="flex justify-between items-baseline text-sm font-black text-slate-900 pt-2 border-t border-slate-100">
                                    <span class="font-heading">Estimasi total</span>
                                    <span id="summary-total" class="text-base text-neutral-400 font-heading">&mdash;</span>
                                </div>
                            </div>

                            <!-- Red Action Button (Figma Screen 3) -->
                            <button
                                type="submit"
                                id="btn-booking-submit"
                                {{ $currentReadyUnits <= 0 ? 'disabled' : '' }}
                                class="w-full py-3.5 rounded-full font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 font-heading {{ $currentReadyUnits > 0 ? 'bg-revRed hover:bg-revRedHover text-white shadow-md shadow-revRed/20 cursor-pointer' : 'bg-rose-100 text-revRed border border-rose-200 cursor-not-allowed' }}"
                            >
                                <span id="btn-booking-label">{{ $currentReadyUnits > 0 ? 'Booking sekarang →' : 'Unready — Stok Habis' }}</span>
                            </button>
                            <p class="text-[10px] text-neutral-400 text-center leading-normal">
                                Belum ada pembayaran. Ketersediaan dan harga akhir dikonfirmasi oleh tim.
                            </p>
                        </form>
                    </div>
                    @endif

                    <div class="text-[11px] text-slate-500 flex items-center gap-2 pt-2 border-t border-slate-100">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <span>Peralatan terverifikasi berfungsi baik sebelum pengambilan.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentAvailableStock = {{ $currentReadyUnits }};
        let maxStockUnits = Math.max(1, currentAvailableStock);
        const UNIT_NOUN = @js($product->is_package ? 'set' : 'unit');
        const UNIT_TITLE = @js($unitTitle);
        const UNIT_SHORT = @js($product->is_package ? 'Set' : 'Unit');
        const AVAILABILITY_URL = @js(route('catalog.availability', $product->slug));
        const CREW_COUNT = {{ (int) ($product->required_crew_count ?? 0) }};
        const CREW_DAILY_FEE = {{ (float) ($product->crew_daily_fee ?? 0) }};

        function switchProductGallery(btn, url) {
            const mainImg = document.getElementById('main-preview-img');
            if (mainImg) mainImg.src = url;
            document.querySelectorAll('.gallery-thumb-btn').forEach(b => {
                b.className = 'gallery-thumb-btn w-16 h-16 rounded-lg bg-neutral-100 overflow-hidden transition cursor-pointer border border-revBorder hover:border-neutral-400';
            });
            btn.className = 'gallery-thumb-btn w-16 h-16 rounded-lg bg-neutral-100 overflow-hidden transition cursor-pointer border-2 border-revRed';
        }

        function formatRupiah(amount) {
            return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
        }

        function applyStockStatusUI(availCount) {
            currentAvailableStock = Math.max(0, parseInt(availCount, 10) || 0);
            maxStockUnits = Math.max(1, currentAvailableStock);

            const isReady = currentAvailableStock > 0;
            const qtyInput = document.getElementById('input-qty');
            if (qtyInput) {
                qtyInput.max = maxStockUnits;
                if (parseInt(qtyInput.value, 10) > maxStockUnits) {
                    qtyInput.value = maxStockUnits;
                }
            }

            // 1. Kotak Status Ketersediaan di Tentang Produk
            const specBox = document.getElementById('spec-availability-box');
            const specTitle = document.getElementById('spec-availability-title');
            const specText = document.getElementById('spec-availability-text');
            const specDot = document.getElementById('spec-availability-dot');
            const specLabel = document.getElementById('spec-availability-label');

            if (specBox) {
                specBox.className = 'p-3 rounded-xl border transition ' + (isReady ? 'bg-slate-50 border-slate-100' : 'bg-rose-50/80 border-rose-200');
            }
            if (specTitle) {
                specTitle.className = 'text-[10px] block uppercase font-bold ' + (isReady ? 'text-slate-400' : 'text-rose-500');
            }
            if (specText) {
                specText.className = 'text-xs font-bold mt-0.5 flex items-center gap-1.5 ' + (isReady ? 'text-emerald-600' : 'text-revRed');
            }
            if (specDot) {
                specDot.className = 'w-2 h-2 rounded-full inline-block ' + (isReady ? 'bg-emerald-500 animate-pulse' : 'bg-revRed');
            }
            if (specLabel) {
                specLabel.textContent = isReady
                    ? `Ready (${currentAvailableStock} ${UNIT_TITLE} Tersedia)`
                    : `Unready (0 ${UNIT_TITLE} Tersedia)`;
            }

            // 2. Badge Header Kartu Booking Kanan
            const headerBadge = document.getElementById('header-stock-badge');
            const headerDot = document.getElementById('header-stock-dot');
            const headerText = document.getElementById('header-stock-text');
            if (headerBadge) {
                headerBadge.className = 'px-3 py-1 rounded-full border text-[10px] font-bold uppercase tracking-wider inline-flex items-center gap-1.5 mb-2 font-heading '
                    + (isReady ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-revRed text-white border-revRed');
            }
            if (headerDot) {
                headerDot.className = 'w-1.5 h-1.5 rounded-full ' + (isReady ? 'bg-emerald-500 animate-pulse' : 'bg-white');
            }
            if (headerText) {
                headerText.textContent = isReady
                    ? `Ready (${currentAvailableStock} ${UNIT_SHORT})`
                    : `Unready (0 ${UNIT_SHORT})`;
            }

            // 3. Label Jumlah Unit & Tombol Submit
            const stockCountLabel = document.getElementById('stock-count-label');
            const hint = document.getElementById('qty-stock-hint');
            const submitBtn = document.getElementById('btn-booking-submit');
            const submitLabel = document.getElementById('btn-booking-label');

            if (stockCountLabel) {
                stockCountLabel.textContent = isReady ? `Ready: ${currentAvailableStock}` : 'Unready (0)';
                stockCountLabel.className = 'text-[10px] ' + (isReady ? 'text-emerald-700 font-semibold' : 'text-revRed font-bold');
            }
            if (hint) {
                hint.textContent = isReady
                    ? `Maksimal stok tersedia: ${currentAvailableStock} ${UNIT_NOUN}.`
                    : 'Stok habis (0 unit) pada jadwal ini.';
                if (!isReady) hint.classList.remove('hidden');
            }
            if (submitBtn && submitLabel) {
                submitBtn.disabled = !isReady;
                submitBtn.className = 'w-full py-3.5 rounded-full font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 font-heading '
                    + (isReady
                        ? 'bg-revRed hover:bg-revRedHover text-white shadow-md shadow-revRed/20 cursor-pointer'
                        : 'bg-rose-100 text-revRed border border-rose-200 cursor-not-allowed');
                submitLabel.textContent = isReady ? 'Booking sekarang →' : 'Unready — Stok Habis';
            }
        }

        async function refreshAvailability() {
            const startDateVal = document.getElementById('input-start-date')?.value || '';
            const startTimeVal = document.getElementById('input-start-time')?.value || '10:00';
            const selectedRate = document.querySelector('input[name="rate_code"]:checked');
            const rateCode = selectedRate ? selectedRate.value : '1_day';
            const days = document.getElementById('input-days')?.value || '1';

            try {
                const params = new URLSearchParams({
                    start_date: startDateVal,
                    start_time: startTimeVal,
                    rate_code: rateCode,
                    days: days,
                });
                const res = await fetch(`${AVAILABILITY_URL}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    applyStockStatusUI(data.available_count);
                    renderSummaryTotals();
                }
            } catch (e) {}
        }

        function adjustDays(delta) {
            const input = document.getElementById('input-days');
            if (!input) return;
            const current = parseInt(input.value, 10) || 1;
            const nextVal = Math.min(30, Math.max(1, current + delta));
            input.value = nextVal;
            updateCalculations();
        }

        function adjustQty(delta) {
            if (currentAvailableStock <= 0) {
                document.getElementById('qty-stock-hint')?.classList.remove('hidden');
                return;
            }
            const el = document.getElementById('input-qty');
            const hint = document.getElementById('qty-stock-hint');
            let current = parseInt(el.value, 10) || 1;
            let next = current + delta;

            if (next < 1) {
                next = 1;
                hint?.classList.add('hidden');
            } else if (next > maxStockUnits) {
                next = maxStockUnits;
                hint?.classList.remove('hidden');
            } else {
                hint?.classList.add('hidden');
            }

            el.value = next;
            renderSummaryTotals();
        }

        function onManualQtyInput() {
            const el = document.getElementById('input-qty');
            const hint = document.getElementById('qty-stock-hint');
            let val = parseInt(el.value, 10);

            if (isNaN(val) || val < 1) {
                val = 1;
                hint?.classList.add('hidden');
            } else if (val > maxStockUnits) {
                val = maxStockUnits;
                hint?.classList.remove('hidden');
            } else {
                hint?.classList.add('hidden');
            }

            el.value = val;
            renderSummaryTotals();
        }

        function updateCalculations() {
            renderSummaryTotals();
            refreshAvailability();
        }

        function renderSummaryTotals() {
            const selectedRate = document.querySelector('input[name="rate_code"]:checked');
            const qty = Math.min(maxStockUnits, Math.max(1, parseInt(document.getElementById('input-qty').value, 10) || 1));

            const breakdownEl = document.getElementById('summary-calc-breakdown');
            const calcTotalEl = document.getElementById('summary-calc-total');
            const durationEl = document.getElementById('summary-duration');
            const totalEl = document.getElementById('summary-total');
            const returnDateEl = document.getElementById('display-return-date');
            const returnTimeEl = document.getElementById('display-return-time');
            const crewRowEl = document.getElementById('summary-crew-row');

            // Jika belum memilih 8 Jam / 1 Hari, jangan tampilkan nominal estimasi total dulu
            if (!selectedRate) {
                breakdownEl.textContent = 'Pilih durasi 8 Jam / 1 Hari terlebih dahulu';
                breakdownEl.className = 'text-neutral-400 italic';
                calcTotalEl.innerHTML = '&mdash;';
                calcTotalEl.className = 'font-bold text-slate-400 shrink-0';
                crewRowEl.classList.add('hidden');
                durationEl.innerHTML = `Belum ada durasi dipilih &bull; ${qty} ${UNIT_NOUN}`;
                totalEl.innerHTML = '&mdash;';
                totalEl.className = 'text-base text-neutral-400 font-heading';
                returnDateEl.textContent = 'Pilih durasi dahulu';
                returnDateEl.className = 'text-xs font-bold text-slate-400 block truncate';
                returnTimeEl.textContent = '--:-- WIB';
                returnTimeEl.className = 'text-[11px] font-semibold text-neutral-400 block mt-1';
                return;
            }

            document.getElementById('duration-warning')?.classList.add('hidden');

            const unitPrice = parseFloat(selectedRate.dataset.price) || 0;
            const rateCode = selectedRate.value;
            const daysInput = document.getElementById('input-days');
            let days = Math.max(1, parseInt(daysInput.value, 10) || 1);
            const startDateVal = document.getElementById('input-start-date').value;
            const startTimeVal = document.getElementById('input-start-time').value || '10:00';

            let totalHours = 24;
            let baseSubtotal = 0;
            let crewFeeTotal = 0;
            let breakdownText = '';
            let durationText = '';

            const daysWrapper = document.getElementById('days-selector-wrapper');

            if (rateCode === '8_hours') {
                if (daysWrapper) daysWrapper.classList.add('hidden');
                days = 1;
                daysInput.value = 1;
                totalHours = 8;
                baseSubtotal = unitPrice * qty;
                crewFeeTotal = (CREW_COUNT > 0 && CREW_DAILY_FEE > 0) ? (CREW_COUNT * CREW_DAILY_FEE * qty) : 0;
                breakdownText = `${formatRupiah(unitPrice)} × 8 jam × ${qty} ${UNIT_NOUN}`;
                durationText = `Durasi 8 jam • ${qty} ${UNIT_NOUN}`;
                document.getElementById('display-rate-label').textContent = '/ 8 jam';
            } else if (rateCode === '7_days') {
                if (daysWrapper) daysWrapper.classList.add('hidden');
                days = 7;
                daysInput.value = 7;
                totalHours = 168;
                baseSubtotal = unitPrice * qty;
                crewFeeTotal = (CREW_COUNT > 0 && CREW_DAILY_FEE > 0) ? (CREW_COUNT * CREW_DAILY_FEE * 7 * qty) : 0;
                breakdownText = `${formatRupiah(unitPrice)} × 7 hari × ${qty} ${UNIT_NOUN}`;
                durationText = `Durasi 7 hari (168 jam) • ${qty} ${UNIT_NOUN}`;
                document.getElementById('display-rate-label').textContent = '/ 7 hari';
            } else {
                if (daysWrapper) daysWrapper.classList.remove('hidden');
                days = Math.min(30, Math.max(1, parseInt(daysInput.value, 10) || 1));
                daysInput.value = days;
                totalHours = 24 * days;
                baseSubtotal = unitPrice * days * qty;
                crewFeeTotal = (CREW_COUNT > 0 && CREW_DAILY_FEE > 0) ? (CREW_COUNT * CREW_DAILY_FEE * days * qty) : 0;
                breakdownText = `${formatRupiah(unitPrice)} × ${days} hari × ${qty} ${UNIT_NOUN}`;
                durationText = `Durasi ${days} hari (${totalHours} jam) • ${qty} ${UNIT_NOUN}`;
                document.getElementById('display-rate-label').textContent = '/ hari';
            }

            const grandTotal = baseSubtotal + crewFeeTotal;

            // Update tanggal & jam pengembalian
            if (startDateVal) {
                const startDateTime = new Date(`${startDateVal}T${startTimeVal}:00`);
                if (!isNaN(startDateTime.getTime())) {
                    const returnDateTime = new Date(startDateTime.getTime() + totalHours * 3600 * 1000);
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const d = String(returnDateTime.getDate()).padStart(2, '0');
                    const m = monthNames[returnDateTime.getMonth()];
                    const y = returnDateTime.getFullYear();
                    const hh = String(returnDateTime.getHours()).padStart(2, '0');
                    const mm = String(returnDateTime.getMinutes()).padStart(2, '0');

                    returnDateEl.textContent = `${d} ${m} ${y}`;
                    returnDateEl.className = 'text-xs font-bold text-slate-900 block truncate';
                    returnTimeEl.textContent = `${hh}:${mm} WIB`;
                    returnTimeEl.className = 'text-[11px] font-semibold text-neutral-600 block mt-1';
                }
            }

            // Update harga utama & ringkasan sewa
            document.getElementById('display-price').textContent = formatRupiah(unitPrice);
            breakdownEl.textContent = breakdownText;
            breakdownEl.className = 'text-neutral-600';
            calcTotalEl.textContent = formatRupiah(baseSubtotal);
            calcTotalEl.className = 'font-bold text-slate-900 shrink-0';

            if (crewFeeTotal > 0) {
                crewRowEl.classList.remove('hidden');
                document.getElementById('summary-crew-label').textContent = `Wajib ${CREW_COUNT} pengawal (${formatRupiah(CREW_DAILY_FEE)}/hari × ${qty})`;
                document.getElementById('summary-crew-total').textContent = formatRupiah(crewFeeTotal);
            } else {
                crewRowEl.classList.add('hidden');
            }

            durationEl.textContent = durationText;
            totalEl.textContent = formatRupiah(grandTotal);
            totalEl.className = 'text-base text-revRed font-heading';
        }

        document.getElementById('booking-form')?.addEventListener('submit', function (e) {
            if (currentAvailableStock <= 0) {
                e.preventDefault();
                return;
            }
            const selectedRate = document.querySelector('input[name="rate_code"]:checked');
            if (!selectedRate) {
                e.preventDefault();
                const warn = document.getElementById('duration-warning');
                warn?.classList.remove('hidden');
                document.getElementById('duration-selector-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (!document.getElementById('booking-form')) {
                return;
            }
            applyStockStatusUI(currentAvailableStock);
            renderSummaryTotals();
        });
    </script>
@endsection
