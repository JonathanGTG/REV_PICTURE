<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'REVPICTURES — Multimedia Rental')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        revRed: '#B90000',       // Figma primary crimson red
                        revRedHover: '#9E0000',  // Figma dark red hover
                        revRedLight: '#FDF2F2',  // Light red tint
                        revDark: '#000000',      // Figma deep dark header/footer
                        revCardDark: '#101010',  // Figma dark split card
                        revGrayBg: '#FFFFFF',    // Page background
                        revBorder: '#E2E5EA',    // Border color
                        revText: '#111827',      // Primary body text
                        revSubtext: '#707070',   // Secondary subtext
                    },
                    fontFamily: {
                        heading: ['Kanit', 'sans-serif'],
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kanit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Kanit', sans-serif; }
        .hero-glow {
            background: radial-gradient(circle at 50% 30%, rgba(185, 0, 0, 0.22) 0%, rgba(0, 0, 0, 0.95) 70%);
        }
        @keyframes pageFadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        main { animation: pageFadeIn 0.22s cubic-bezier(0.16, 1, 0.3, 1); }
    </style>
</head>
<body class="bg-revGrayBg text-revText min-h-screen flex flex-col antialiased">
    @if(request()->routeIs('admin.*'))
        <!-- Admin Topbar (Figma Desktop - Admin pesanan & stok Frame 117:2 & 117:30) -->
        <header class="bg-revDark sticky top-0 z-50 border-b border-neutral-800 shadow-sm">
            <div class="max-w-[1440px] mx-auto px-6 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.dashboard') }}" class="text-xl sm:text-2xl font-black tracking-wide text-white font-heading">
                        REVPICTURES
                    </a>
                    <span class="text-neutral-600">|</span>
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-300 font-heading">ADMIN PANEL</span>
                </div>
                <div class="flex items-center gap-5">
                    <a href="{{ route('catalog.index') }}" class="px-4 py-1.5 rounded-full bg-neutral-900 border border-neutral-700 hover:border-neutral-500 text-xs text-white font-medium flex items-center gap-1.5 transition">
                        <span>Lihat katalog</span>
                        <span>&rarr;</span>
                    </a>
                    <div class="text-right">
                        <p class="text-xs font-bold text-white">{{ auth()->user()->name ?? 'Administrator' }}</p>
                        <p class="text-[10px] text-neutral-400">Akses admin</p>
                    </div>
                </div>
            </div>
        </header>
    @elseif(request()->routeIs('owner.*'))
        <!-- Owner Topbar (Figma Desktop - Owner Keuangan Frame 173:22) -->
        <header class="bg-revDark sticky top-0 z-50 border-b border-neutral-800 shadow-sm">
            <div class="max-w-[1440px] mx-auto px-6 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <a href="{{ route('owner.dashboard') }}" class="text-xl sm:text-2xl font-black tracking-wide text-white font-heading">
                        REVPICTURES
                    </a>
                    <span class="text-neutral-600">|</span>
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-300 font-heading">OWNER PANEL</span>
                </div>
                <div class="flex items-center">
                    <div class="relative" id="user-menu-wrapper">
                        <button type="button" onclick="toggleUserDropdown(event)" class="flex items-center gap-2 py-1 px-2.5 rounded-full bg-neutral-800 border border-neutral-700 text-xs font-medium text-white hover:border-neutral-500 transition cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-revRed text-white font-bold flex items-center justify-center text-[10px]">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="max-w-[120px] truncate">{{ auth()->user()->name ?? 'Pemilik Usaha' }}</span>
                            <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div id="user-menu-dropdown" class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-revBorder py-2 hidden text-xs z-50">
                            <div class="px-4 py-2 border-b border-gray-100">
                                <p class="font-bold text-gray-900 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-gray-500 text-[10px] uppercase font-bold text-revRed">Owner</p>
                            </div>
                            <a href="{{ route('user.profile') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-gray-50 text-gray-800 font-semibold border-b border-gray-50">
                                <span>👤</span>
                                <span>Profil &amp; Akun Saya</span>
                            </a>
                            <a href="{{ route('owner.dashboard') }}" class="block px-4 py-2 hover:bg-amber-50 text-amber-900 font-bold">👑 Dashboard Owner</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100 mt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-revRed hover:bg-red-50 font-semibold cursor-pointer">🚪 Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>
    @else
        <!-- Consumer Navbar (Figma Dark Style) -->
        <header class="bg-revDark sticky top-0 z-50 border-b border-neutral-800 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
                <!-- Brand Logo -->
                <a href="{{ route('catalog.index') }}" class="flex items-center gap-2 group shrink-0">
                    <span class="text-xl sm:text-2xl font-black tracking-wide text-white font-heading">
                        REVPICTURES
                    </span>
                </a>

                <!-- Search Bar (Centered Pill) -->
                <div class="flex-1 max-w-xl mx-2 hidden sm:block">
                    <form action="{{ route('catalog.index') }}" method="GET" class="relative">
                        <input 
                            type="text" 
                            name="q" 
                            value="{{ request('q') }}"
                            placeholder="Cari kamera, lensa, dan peralatan lainnya..."
                            class="w-full pl-11 pr-4 py-2 text-xs rounded-full bg-neutral-900 border border-neutral-700 text-neutral-100 placeholder-neutral-400 focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed transition"
                        >
                        <svg class="w-4 h-4 text-neutral-400 absolute left-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </form>
                </div>

                <!-- Navigation Actions -->
                <div class="flex items-center gap-3 shrink-0">
                    <!-- Keranjang (Hanya untuk Tamu & Customer) -->
                    @if(!auth()->check() || auth()->user()->role === 'customer')
                        <a href="{{ route('cart.index') }}" class="relative p-2 rounded-full hover:bg-neutral-800 text-neutral-300 hover:text-white transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            @php
                                $cartCount = count(session('rental_cart', []));
                            @endphp
                            @if($cartCount > 0)
                                <span class="absolute -top-1 -right-1 bg-revRed text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">
                                    {{ $cartCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    @auth
                        <!-- User Menu -->
                        <div class="flex items-center gap-3">
                            @if(auth()->user()->role === 'owner')
                                <a href="{{ route('owner.dashboard') }}" class="text-xs font-bold text-amber-400 hover:text-amber-300 hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-400/10 border border-amber-400/20">
                                    <span>👑 Dashboard Owner</span>
                                </a>
                            @elseif(auth()->user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" class="text-xs font-bold text-emerald-400 hover:text-emerald-300 hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-400/10 border border-emerald-400/20">
                                    <span>🛠️ Panel Kasir & Admin</span>
                                </a>
                            @elseif(auth()->user()->role === 'crew')
                                <a href="{{ route('crew.dashboard') }}" class="text-xs font-bold text-sky-400 hover:text-sky-300 hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sky-400/10 border border-sky-400/20">
                                    <span>🎬 Portal Crew & QC</span>
                                </a>
                            @else
                                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-neutral-300 hover:text-white hidden md:block">
                                    Pesanan Saya
                                </a>
                            @endif
                            <div class="relative" id="user-menu-wrapper">
                                <button type="button" onclick="toggleUserDropdown(event)" class="flex items-center gap-2 py-1 px-2.5 rounded-full bg-neutral-800 border border-neutral-700 text-xs font-medium text-white hover:border-neutral-500 transition cursor-pointer">
                                    <span class="w-5 h-5 rounded-full bg-revRed text-white font-bold flex items-center justify-center text-[10px]">
                                        {{ substr(auth()->user()->name, 0, 1) }}
                                    </span>
                                    <span class="max-w-[100px] truncate hidden sm:inline">{{ auth()->user()->name }}</span>
                                    <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                <div id="user-menu-dropdown" class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-revBorder py-2 hidden text-xs z-50">
                                    <div class="px-4 py-2 border-b border-gray-100">
                                        <p class="font-bold text-gray-900 truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-gray-500 text-[10px] uppercase font-bold text-revRed">{{ auth()->user()->role }}</p>
                                    </div>
                                    <a href="{{ route('user.profile') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-gray-50 text-gray-800 font-semibold border-b border-gray-50">
                                        <span>👤</span>
                                        <span>Profil & Akun Saya</span>
                                    </a>
                                    @if(auth()->user()->role === 'owner')
                                        <a href="{{ route('owner.dashboard') }}" class="block px-4 py-2 hover:bg-amber-50 text-amber-900 font-bold">👑 Dashboard Owner</a>
                                    @elseif(auth()->user()->role === 'admin')
                                        <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 hover:bg-emerald-50 text-emerald-900 font-bold">🛠️ Panel Kasir & Admin</a>
                                    @elseif(auth()->user()->role === 'crew')
                                        <a href="{{ route('crew.dashboard') }}" class="block px-4 py-2 hover:bg-sky-50 text-sky-900 font-bold">🎬 Portal Crew & QC Alat</a>
                                    @else
                                        <a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-gray-50 text-gray-700">📦 Daftar Transaksi Saya</a>
                                    @endif
                                    <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100 mt-1">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2 text-revRed hover:bg-red-50 font-semibold cursor-pointer">🚪 Keluar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Guest Buttons (Figma Style) -->
                        <div class="flex items-center gap-2.5 text-xs">
                            <a href="{{ route('register') }}" class="px-5 py-1.5 rounded-full font-medium text-white border border-neutral-600 hover:border-white bg-black transition text-xs font-heading">
                                Register
                            </a>
                            <a href="{{ route('login') }}" class="px-5 py-1.5 rounded-full font-bold bg-revRed hover:bg-revRedHover text-white transition text-xs font-heading shadow-xs">
                                Login
                            </a>
                        </div>
                    @endauth
                </div>
            </div>

            <!-- Mobile Search Bar -->
            <div class="px-4 pb-3 sm:hidden">
                <form action="{{ route('catalog.index') }}" method="GET" class="relative">
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ request('q') }}"
                        placeholder="Cari kamera, lensa..."
                        class="w-full pl-10 pr-4 py-2 text-xs rounded-full bg-neutral-900 border border-neutral-700 text-neutral-100 placeholder-neutral-400 focus:outline-none focus:border-revRed"
                    >
                    <svg class="w-4 h-4 text-neutral-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </form>
            </div>
        </header>
    @endif
    <!-- Flash Messages -->
        @if(session('success'))
            <div id="flash-success-toast" role="status" aria-live="polite" aria-atomic="true" class="fixed top-24 left-4 z-[60] w-[calc(100vw-2rem)] max-w-md p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-lg flex items-center gap-2 transition-all duration-300">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        <div class="max-w-7xl mx-auto px-4 sm:px-6 w-full {{ $errors->any() ? 'pt-4' : '' }}">
        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-xs mb-4">
                <div class="font-bold flex items-center gap-1.5 mb-1">
                    <svg class="w-4 h-4 text-revRed shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                    Mohon periksa kembali:
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-1 pb-16 {{ request()->routeIs('orders.show') ? 'w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8' : '' }} {{ request()->routeIs('cart.index', 'orders.index') ? 'px-4 sm:px-6 lg:px-8' : '' }}">
        @yield('content')
    </main>

    @if(!request()->routeIs('admin.*') && !request()->routeIs('owner.*'))
        <!-- Footer (Figma Dark Style) -->
        <footer class="bg-revDark text-neutral-400 text-xs border-t border-neutral-800 mt-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 pb-8 border-b border-neutral-800">
                    <div>
                        <span class="text-xl font-black tracking-wide text-white font-heading">
                            REVPICTURES
                        </span>
                        <p class="text-neutral-400 text-xs mt-1">Multimedia rental. Untuk setiap cerita.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-6 text-xs font-medium text-neutral-300">
                        <a href="{{ route('catalog.index') }}#katalog" class="hover:text-white transition">Katalog</a>
                        <a href="#cara-sewa" class="hover:text-white transition">Cara Sewa</a>
                        <a href="https://wa.me/6281374740686" target="_blank" class="hover:text-white transition">Hubungi Kami</a>
                    </div>
                </div>
                <div class="pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-[11px] text-neutral-500">
                    <p>&copy; REVPICTURES &bull; Semua hak dilindungi</p>
                    <p>De Residence 2 No. 7F, Jl. Sei Belutu, Medan &bull; Buka 09.00 - 23.00 WIB</p>
                </div>
            </div>
        </footer>
    @endif

    <script>
        function toggleUserDropdown(e) {
            e.stopPropagation();
            const menu = document.getElementById('user-menu-dropdown');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('user-menu-wrapper');
            const menu = document.getElementById('user-menu-dropdown');
            if (menu && wrapper && !wrapper.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });

        const successToast = document.getElementById('flash-success-toast');
        if (successToast) {
            window.setTimeout(() => {
                successToast.style.opacity = '0';
                successToast.style.transform = 'translateY(-0.5rem)';
                window.setTimeout(() => successToast.remove(), 300);
            }, 4000);
        }

        // Progressive Web (Browser-Only): Service Worker untuk caching aset statis & halaman offline
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }

        // Indikator koneksi offline ringan di browser
        (function () {
            function updateNetworkBanner() {
                let banner = document.getElementById('network-offline-banner');
                if (!navigator.onLine) {
                    if (!banner) {
                        banner = document.createElement('div');
                        banner.id = 'network-offline-banner';
                        banner.className = 'fixed bottom-4 left-1/2 -translate-x-1/2 z-[100] px-4 py-2 rounded-full bg-neutral-900 border border-revRed/60 text-white text-xs font-semibold shadow-xl flex items-center gap-2';
                        banner.innerHTML = '<span class="w-2 h-2 rounded-full bg-revRed animate-pulse"></span><span>Koneksi internet terputus — beberapa fitur memerlukan internet.</span>';
                        document.body.appendChild(banner);
                    }
                } else if (banner) {
                    banner.remove();
                }
            }
            window.addEventListener('offline', updateNetworkBanner);
            window.addEventListener('online', updateNetworkBanner);
        })();
    </script>
</body>
</html>
