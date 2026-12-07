@extends('layouts.app')

@section('title', 'REVPICTURES — Multimedia Rental Medan')

@section('content')
    <!-- ==================== HERO SECTION (FIGMA SCREEN 1) ==================== -->
    <section class="bg-revDark text-white hero-glow relative overflow-hidden py-14 sm:py-20 border-b border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 text-center relative z-10">
            <h1 class="text-3xl sm:text-5xl md:text-6xl font-black tracking-tight text-white uppercase mb-3 font-heading">
                MULTIMEDIA RENTAL
            </h1>
            <p class="text-neutral-300 text-sm sm:text-base font-normal tracking-wide mb-8">
                By <strong class="text-white font-bold font-heading">REVPICTURES</strong>
            </p>
            <div class="flex items-center justify-center gap-4">
                <a href="#katalog" class="px-8 py-3 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs sm:text-sm font-bold tracking-wider uppercase transition shadow-lg shadow-revRed/25 inline-flex items-center gap-2 font-heading">
                    <span>{{ auth()->check() && !auth()->user()->isCustomer() ? 'Lihat Katalog Alat' : 'Booking Now !' }}</span>
                </a>
            </div>

            <!-- Banner Showcase Carousel (Figma Style) -->
            <div class="mt-12 relative max-w-5xl mx-auto">
                <div class="relative rounded-2xl overflow-hidden border border-neutral-800 shadow-2xl bg-neutral-900 aspect-16/7 sm:aspect-21/9 flex items-center justify-center">
                    <img 
                        src="https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=1200&q=80" 
                        alt="REVPICTURES Gear Showcase" 
                        class="w-full h-full object-cover"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex items-end p-6 sm:p-10">
                        <div class="text-left">
                            <span class="px-3 py-1 rounded-full bg-revRed text-white text-[10px] font-extrabold uppercase tracking-wider mb-2 inline-block font-heading">
                                Official Store Medan
                            </span>
                            <h2 class="text-lg sm:text-2xl font-bold text-white font-heading">Peralatan Sinematografi & Broadcast Profesional</h2>
                            <p class="text-neutral-300 text-xs sm:text-sm mt-1 max-w-xl">Sony, Canon, Lensa Cine, Lighting Nanlux/Nanlite, Gimbal DJI, hingga Sound Recorder.</p>
                        </div>
                    </div>

                    <!-- Carousel Arrows (Figma Red Square Style) -->
                    <button class="absolute left-4 top-1/2 -translate-y-1/2 w-9 h-9 bg-revRed hover:bg-revRedHover text-white flex items-center justify-center shadow-md transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <button class="absolute right-4 top-1/2 -translate-y-1/2 w-9 h-9 bg-revRed hover:bg-revRedHover text-white flex items-center justify-center shadow-md transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
                <!-- Carousel Dots & Sub-link -->
                <div class="flex items-center justify-between px-2 pt-3 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-revRed"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-neutral-300"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-neutral-300"></span>
                    </div>
                    <a href="#katalog" class="text-[11px] font-semibold text-neutral-500 hover:text-revRed transition">Lihat Promo Lainnya</a>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-12 sm:space-y-16 py-10 sm:py-14">
        <!-- ==================== KATEGORI POPULER (FIGMA SCREEN 1) ==================== -->
        <section class="bg-white rounded-2xl border border-rose-200/80 p-6 sm:p-8 shadow-xs relative">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 font-heading">
                        <span class="text-revRed">Kategori</span> Populer
                    </h2>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-0.5">
                        Temukan perlengkapan untuk setiap ide kreatifmu.
                    </p>
                </div>
                <a href="#katalog" class="text-xs font-bold text-revRed hover:underline inline-flex items-center gap-1 font-heading">
                    <span>Lihat semua &rarr;</span>
                </a>
            </div>

            <!-- Category Grid Cards (6 items) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 sm:gap-4">
                @php
                    $popularCats = [
                        ['name' => 'Kamera', 'slug' => 'kamera', 'img' => 'https://images.unsplash.com/photo-1761062176618-b7659da625fc?auto=format&fit=crop&w=360&q=80'],
                        ['name' => 'Lensa', 'slug' => 'lensa', 'img' => 'https://images.unsplash.com/photo-1617005082133-548c4dd27f35?auto=format&fit=crop&w=360&q=80'],
                        ['name' => 'Lighting', 'slug' => 'lighting-studio', 'img' => 'https://images.unsplash.com/photo-1471341971476-ae15ff5dd4ea?auto=format&fit=crop&w=360&q=80'],
                        ['name' => 'Audio', 'slug' => 'audio-communication', 'img' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?auto=format&fit=crop&w=360&q=80'],
                        ['name' => 'Rig & Grip', 'slug' => 'stabilizer-grip', 'img' => 'https://images.unsplash.com/photo-1776294435314-53c9dcdedf6a?auto=format&fit=crop&w=360&q=80'],
                        ['name' => 'Stabilizer', 'slug' => 'gimbal-ronin', 'img' => 'https://images.unsplash.com/photo-1776658901346-5e39a5932ad4?auto=format&fit=crop&w=360&q=80'],
                    ];
                @endphp

                @foreach($popularCats as $cat)
                    <a href="{{ route('catalog.index', ['category' => $cat['slug']]) }}#katalog" class="group flex flex-col items-center p-3 sm:p-4 rounded-xl bg-[#F8F8F8] hover:bg-rose-50/60 border border-slate-200/80 hover:border-revRed/50 transition text-center">
                        <div class="w-full aspect-square rounded-lg bg-white border border-slate-200 flex items-center justify-center mb-3 overflow-hidden shadow-2xs group-hover:scale-105 transition">
                            <img src="{{ $cat['img'] }}" alt="{{ $cat['name'] }}" loading="lazy" class="w-full h-full object-cover">
                        </div>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-revRed transition font-heading">{{ $cat['name'] }}</h3>
                        <span class="text-[10px] text-neutral-400 mt-0.5">Jelajahi peralatan</span>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- ==================== "FOR YOU" SECTION (FIGMA SCREEN 1) ==================== -->
        <section>
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 font-heading">
                        For You
                    </h2>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-0.5">
                        Peralatan pilihan untuk produksi berikutnya.
                    </p>
                </div>
                <a href="#katalog" class="text-xs font-bold text-revRed hover:underline inline-flex items-center gap-1 font-heading">
                    <span>Lihat katalog &rarr;</span>
                </a>
            </div>

            <!-- Curated 4-column Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 sm:gap-5">
                @foreach($products->take(4) as $p)
                    @php
                        $forYouAvail = (int) ($availabilityMap[$p->id] ?? $p->units->where('condition_status', 'available')->count());
                        $forYouUnitLabel = $p->is_package ? 'Set' : 'Unit';
                    @endphp
                    <div class="bg-white rounded-xl border border-revBorder hover:border-neutral-400 p-4 flex flex-col justify-between transition shadow-2xs hover:shadow-md group">
                        <div>
                            <!-- Image Frame with tag -->
                            <div class="aspect-square rounded-lg bg-[#F8F8F8] flex items-center justify-center mb-3 relative overflow-hidden">
                                <span class="absolute top-2.5 left-2.5 z-10 px-2 py-0.5 rounded-full bg-white text-revRed text-[9px] font-bold border border-rose-100 uppercase tracking-wider font-heading shadow-2xs">
                                    {{ $p->category->name ?? 'Gear' }}
                                </span>
                                <span class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded-full text-[9px] font-bold inline-flex items-center gap-1 shadow-2xs {{ $forYouAvail > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-revRed text-white border border-revRed' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $forYouAvail > 0 ? 'bg-emerald-500' : 'bg-white' }}"></span>
                                    {{ $forYouAvail > 0 ? "Ready ({$forYouAvail} {$forYouUnitLabel})" : "Unready (0 {$forYouUnitLabel})" }}
                                </span>
                                <img 
                                    src="{{ $p->imageUrl(480) }}" 
                                    alt="{{ $p->name }}" 
                                    loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                >
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-revRed transition mb-0.5 font-heading">
                                {{ $p->name }}
                            </h3>
                            <p class="text-xs text-neutral-500 line-clamp-1 mb-3">
                                @if(!empty($p->specifications))
                                    {{ implode(' • ', array_slice(array_values($p->specifications), 0, 2)) }}
                                @else
                                    Foto & video &bull; Body + kit lens
                                @endif
                            </p>
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-revRed block font-heading">
                                    Mulai Rp{{ number_format($p->rates->min('price') ?? 250000, 0, ',', '.') }}
                                </span>
                                <span class="text-[10px] text-neutral-400 font-normal">/ hari</span>
                            </div>
                            <a href="{{ route('catalog.show', $p->slug) }}" class="px-4 py-1.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold transition shadow-xs font-heading inline-flex items-center gap-1">
                                <span>Pilih alat &rarr;</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- ==================== VALUE PROPOSITION / FEATURES BAR (FIGMA SCREEN 1) ==================== -->
        <section class="bg-[#F8F8F8] rounded-2xl border border-revBorder p-6 sm:p-8 shadow-xs">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 items-center">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 font-heading leading-tight">
                        Sewa jadi mudah.
                    </h3>
                    <p class="text-xs text-neutral-500 mt-1">Dari ide ke produksi.</p>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-xl font-black text-revRed font-heading">01</span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 font-heading">Pilih peralatan</h4>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Sesuai kebutuhan produksimu</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-xl font-black text-revRed font-heading">02</span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 font-heading">Tentukan tanggal</h4>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Cek ketersediaan bersama tim</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-xl font-black text-revRed font-heading">03</span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 font-heading">Konfirmasi booking</h4>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Siap untuk mulai berkarya</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================== KATALOG UTAMA DENGAN FILTER (FIGMA SCREEN 2) ==================== -->
        <section id="katalog" class="pt-4 scroll-mt-20">
            <!-- Header Katalog -->
            <div class="mb-8">
                <nav class="flex items-center gap-2 text-xs text-revSubtext mb-1.5">
                    <a href="{{ route('catalog.index') }}" class="hover:text-revRed transition">Beranda</a>
                    <span>/</span>
                    <span class="text-slate-900 font-semibold">Katalog</span>
                </nav>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900">
                    <span class="text-revRed">Katalog</span> Peralatan
                </h2>
                <p class="text-xs sm:text-sm text-revSubtext mt-1">
                    Temukan perlengkapan yang tepat untuk setiap cerita
                </p>
            </div>

            <!-- Two Column Layout: Filter Sidebar (Left) + Product Grid (Right) -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 sm:gap-8 items-start">
                <!-- Left Sidebar Filter (Figma Screen 2) -->
                <aside class="bg-white rounded-2xl border border-revBorder p-5 shadow-xs lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <svg class="w-4 h-4 text-revRed" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                            Filter
                        </h3>
                        <a href="{{ route('catalog.index') }}#katalog" class="text-[11px] font-bold text-revRed hover:underline">
                            Reset
                        </a>
                    </div>

                    <form action="{{ route('catalog.index') }}#katalog" method="GET" class="space-y-5 text-xs">
                        <!-- Filter Kategori -->
                        <div>
                            <span class="font-bold text-slate-900 block mb-2">Kategori</span>
                            <div class="space-y-1">
                                <a 
                                    href="{{ route('catalog.index', array_merge(request()->except('category', 'page'))) }}#katalog"
                                    class="flex items-center justify-between py-1.5 px-2.5 rounded-lg text-xs font-semibold {{ !request('category') ? 'bg-revRed text-white' : 'text-slate-700 hover:bg-slate-100' }} transition"
                                >
                                    <span>Semua Kategori</span>
                                    <span>›</span>
                                </a>
                                @foreach($parentCategories as $parentCat)
                                    <div class="pt-1">
                                        <a 
                                            href="{{ route('catalog.index', array_merge(request()->except('page'), ['category' => $parentCat->slug])) }}#katalog"
                                            class="flex items-center justify-between py-1 px-2.5 rounded-lg text-xs font-bold {{ request('category') === $parentCat->slug ? 'bg-rose-50 text-revRed' : 'text-slate-800 hover:text-revRed' }} transition"
                                        >
                                            <span>{{ $parentCat->name }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $parentCat->children->count() }})</span>
                                        </a>
                                        @if($parentCat->children->isNotEmpty())
                                            <div class="pl-3.5 mt-0.5 space-y-0.5 border-l border-slate-100 ml-2">
                                                @foreach($parentCat->children as $sub)
                                                    <a 
                                                        href="{{ route('catalog.index', array_merge(request()->except('page'), ['category' => $sub->slug])) }}#katalog"
                                                        class="block py-0.5 text-[11px] {{ request('category') === $sub->slug ? 'text-revRed font-bold' : 'text-slate-500 hover:text-slate-800' }} transition"
                                                    >
                                                        • {{ $sub->name }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Filter Jadwal Sewa -->
                        <div class="pt-3 border-t border-slate-100">
                            <span class="font-bold text-slate-900 block mb-2">Tanggal Sewa</span>
                            <div class="space-y-2">
                                <div>
                                    <label class="text-[10px] text-slate-500 block">Tgl Ambil</label>
                                    <input 
                                        type="date" 
                                        name="start_date" 
                                        value="{{ request('start_date', now()->addDay()->toDateString()) }}"
                                        class="w-full p-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-revRed"
                                    >
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-[10px] text-slate-500 block">Durasi</label>
                                        <select name="duration_type" class="w-full p-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-revRed">
                                            <option value="1_day" {{ request('duration_type') === '1_day' ? 'selected' : '' }}>Harian (24 Jam)</option>
                                            <option value="8_hours" {{ request('duration_type') === '8_hours' ? 'selected' : '' }}>Paket 8 Jam</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-slate-500 block">Jml Hari</label>
                                        <input 
                                            type="number" 
                                            name="days_count" 
                                            min="1" 
                                            max="30" 
                                            value="{{ request('days_count', 1) }}"
                                            class="w-full p-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-revRed"
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Merek -->
                        <div class="pt-3 border-t border-slate-100">
                            <span class="font-bold text-slate-900 block mb-2">Merek</span>
                            <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                                @php
                                    $allBrands = ['Sony', 'Canon', 'Nikon', 'Fujifilm', 'Lumix', 'Sigma', 'Zeiss', 'Tamron', 'Samyang', 'GoPro', 'Insta360', 'DJI', 'Nanlux', 'Nanlite', 'Saramonic', 'Hollyland', 'Blackmagic', 'Feelworld', 'SanDisk', 'Starlink', 'Silent Pro'];
                                @endphp
                                @foreach($allBrands as $brand)
                                    <label class="flex items-center gap-2 cursor-pointer text-[11px] text-slate-700 hover:text-slate-900">
                                        <input 
                                            type="checkbox" 
                                            name="brand[]" 
                                            value="{{ $brand }}"
                                            {{ in_array($brand, (array)request('brand', [])) ? 'checked' : '' }}
                                            class="rounded text-revRed focus:ring-revRed"
                                        >
                                        <span>{{ $brand }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white font-bold text-xs transition shadow-sm">
                            Terapkan Filter
                        </button>
                    </form>
                </aside>

                <!-- Right Main Product Grid (Figma Screen 2) -->
                <div class="lg:col-span-3 space-y-6">
                    <!-- Top Bar: Result Info & Sorting -->
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white p-4 rounded-xl border border-revBorder shadow-2xs">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">
                                @if(request('category'))
                                    Kategori: <span class="text-revRed capitalize">{{ str_replace('-', ' ', request('category')) }}</span>
                                @else
                                    Semua Peralatan
                                @endif
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Menampilkan {{ method_exists($products, 'total') ? $products->total() : $products->count() }} perlengkapan siap sewa
                            </p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="text-slate-500">Urutkan:</span>
                            <select 
                                onchange="location = this.value;"
                                class="p-1.5 px-3 rounded-lg border border-slate-200 text-xs font-semibold focus:outline-none focus:border-revRed"
                            >
                                <option value="{{ request()->fullUrlWithQuery(['sort' => 'recommended']) }}#katalog" {{ request('sort') === 'recommended' ? 'selected' : '' }}>Rekomendasi</option>
                                <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_asc']) }}#katalog" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Harga Terendah</option>
                                <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_desc']) }}#katalog" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                            </select>
                        </div>
                    </div>

                    <!-- 3-Column Product Grid -->
                    @if($products->isEmpty())
                        <div class="bg-white rounded-2xl border border-revBorder p-12 text-center">
                            <span class="text-4xl block mb-2">🔍</span>
                            <h4 class="font-bold text-slate-800 text-sm">Tidak ada alat yang cocok</h4>
                            <p class="text-xs text-slate-500 mt-1">Coba sesuaikan kata kunci atau reset filter pencarian Anda.</p>
                            <a href="{{ route('catalog.index') }}#katalog" class="mt-4 inline-block px-4 py-2 rounded-full bg-revRed text-white text-xs font-bold">Reset Filter</a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 sm:gap-5">
                            @foreach($products as $product)
                                @php
                                    $minRate = $product->rates->min('price') ?? 0;
                                    $cardAvail = (int) ($availabilityMap[$product->id] ?? $product->units->where('condition_status', 'available')->count());
                                    $cardUnitLabel = $product->is_package ? 'Set' : 'Unit';
                                @endphp
                                <div class="bg-white rounded-2xl border border-revBorder hover:border-neutral-400 p-3.5 flex flex-col justify-between transition duration-200 shadow-2xs hover:shadow-md group">
                                    <div>
                                        <!-- Image Container with soft grey background -->
                                        <div class="aspect-4/3 rounded-xl bg-neutral-100 flex items-center justify-center relative overflow-hidden mb-3">
                                            <span class="absolute top-2 left-2 z-10 px-2 py-0.5 rounded {{ $product->is_package ? 'bg-purple-600 text-white shadow-xs' : 'bg-revRed text-white' }} text-[9px] font-extrabold uppercase tracking-wider">
                                                {{ $product->is_package ? '🎁 PAKET BUNDLE' : ($product->category->name ?? 'Gear') }}
                                            </span>
                                            <span class="absolute top-2 right-2 z-10 px-2 py-0.5 rounded-full text-[9px] font-extrabold tracking-wide shadow-xs inline-flex items-center gap-1 {{ $cardAvail > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-revRed text-white border border-revRed' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $cardAvail > 0 ? 'bg-emerald-500' : 'bg-white' }}"></span>
                                                {{ $cardAvail > 0 ? "Ready ({$cardAvail} {$cardUnitLabel})" : "Unready (0 {$cardUnitLabel})" }}
                                            </span>
                                            <img 
                                                src="{{ $product->imageUrl(520) }}" 
                                                alt="{{ $product->name }}" 
                                                loading="lazy"
                                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                            >
                                        </div>

                                        <div class="space-y-1">
                                            <span class="text-[10px] text-revSubtext uppercase font-bold">{{ $product->brand }}</span>
                                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-revRed transition line-clamp-2">
                                                {{ $product->name }}
                                            </h4>
                                            
                                            <!-- Specifications Snippet -->
                                            <p class="text-[11px] text-slate-500 line-clamp-1">
                                                @if(!empty($product->specifications))
                                                    {{ implode(' • ', array_slice(array_values($product->specifications), 0, 2)) }}
                                                @else
                                                    Kelengkapan standar resmi
                                                @endif
                                            </p>

                                            <!-- Inclusions Pill / Joined Components -->
                                            @if($product->inclusions->isNotEmpty())
                                                <div class="flex flex-wrap gap-1 pt-1">
                                                    @foreach($product->inclusions->take(2) as $inc)
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-medium {{ $inc->includedProduct ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                                            {{ $inc->item_name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Price & CTA Button (Figma Style) -->
                                    <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-xs font-bold text-revRed block font-heading">
                                                Mulai Rp{{ number_format($minRate, 0, ',', '.') }}
                                            </span>
                                            <span class="text-[10px] text-neutral-400 font-normal">/ hari</span>
                                        </div>
                                        <a href="{{ route('catalog.show', $product->slug) }}" class="px-4 py-1.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold transition shadow-xs font-heading inline-flex items-center gap-1">
                                            <span>Pilih alat &rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if(method_exists($products, 'links'))
                            <!-- Pagination (Figma Screen 2) -->
                            <div class="pt-6 flex justify-center">
                                {{ $products->links() }}
                            </div>
                        @endif
                    @endif

                    <!-- Bottom CTA Banner (Figma Screen 2) -->
                    <div class="bg-[#F8F8F8] rounded-2xl p-6 sm:p-8 text-slate-900 flex flex-col sm:flex-row items-center justify-between gap-4 border border-revBorder shadow-2xs">
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-900 font-heading">Butuh bantuan memilih peralatan?</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Ceritakan kebutuhan produksimu. Tim kami siap membantu.</p>
                        </div>
                        <a href="https://wa.me/6281374740686" target="_blank" class="px-6 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold font-heading transition shrink-0 shadow-xs inline-flex items-center gap-1.5">
                            <span>Hubungi tim kami &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Jika ada query filter atau sorting di URL, otomatis scroll langsung ke section katalog
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.toString().length > 0 && !window.location.hash) {
                const katalogSection = document.getElementById('katalog');
                if (katalogSection) {
                    katalogSection.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    </script>
@endsection
