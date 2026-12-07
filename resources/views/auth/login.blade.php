@extends('layouts.app')

@section('title', 'Masuk ke Akun — REVPICTURES')

@section('content')
    <div class="max-w-4xl mx-auto px-4 py-8 sm:py-12">
        <!-- Back Link (Figma Screen 4) -->
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-500 hover:text-revRed transition mb-6">
            <span>&larr;</span>
            <span>Kembali ke katalog</span>
        </a>

        <!-- Split Card Container (Figma Screen 4) -->
        <div class="bg-white rounded-3xl border border-revBorder shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-12">
            <!-- Left Dark Panel (Figma Screen 4) -->
            <div class="md:col-span-5 bg-[#181818] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
                <div class="relative z-10">
                    <span class="px-3 py-1 rounded-full bg-revRed text-white text-[10px] font-bold uppercase tracking-wider inline-block mb-4 font-heading">
                        REVPICTURES / MULTIMEDIA RENTAL
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-white leading-tight mb-2 font-heading">
                        Bawa idemu<br>jadi cerita.
                    </h2>
                    <p class="text-neutral-400 text-xs sm:text-sm leading-relaxed mt-2">
                        Masuk dan lanjutkan perjalanan kreatifmu bersama REVPICTURES.
                    </p>
                </div>

                <!-- Product Visual in Light Frame (Figma Style) -->
                <div class="my-6 p-6 rounded-2xl bg-[#F0F0F0] flex items-center justify-center relative z-10">
                    <img 
                        src="https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=400&q=80" 
                        alt="Sony Camera" 
                        class="w-full h-36 object-contain"
                    >
                </div>

                <div class="relative z-10 pt-3 border-t border-neutral-800 text-xs text-neutral-400">
                    <p class="font-bold text-neutral-300 font-heading">Kamera &bull; Lensa &bull; Lighting &bull; Audio</p>
                    <p class="text-[11px] text-neutral-500 mt-0.5">Perlengkapan untuk setiap cerita.</p>
                </div>
            </div>

            <!-- Right White Form Panel (Figma Screen 4) -->
            <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 font-heading">
                        Selamat datang kembali
                    </h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">
                        Masuk ke akunmu untuk melanjutkan booking.
                    </p>
                </div>

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1 font-heading">Email</label>
                        <input 
                            type="text" 
                            name="login" 
                            id="login-input"
                            value="{{ old('login', old('identity')) }}" 
                            placeholder="nama@email.com"
                            class="w-full px-4 py-2.5 rounded-xl border @error('login') border-revRed @else border-slate-200 @enderror text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                            required
                        >
                        @if($errors->has('login') || $errors->has('identity'))
                            <p class="text-[11px] text-revRed font-semibold mt-1">{{ $errors->first('login') ?: $errors->first('identity') }}</p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-800 mb-1 font-heading">Kata sandi</label>
                        <div class="relative">
                            <input 
                                type="password" 
                                name="password" 
                                id="password-input"
                                placeholder="Masukkan kata sandi"
                                class="w-full px-4 py-2.5 pr-12 rounded-xl border @error('password') border-revRed @else border-slate-200 @enderror text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                                required
                            >
                            <button 
                                type="button" 
                                onclick="togglePasswordVisibility('password-input', this)" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-revRed hover:underline cursor-pointer"
                            >
                                Lihat
                            </button>
                        </div>
                        @error('password')
                            <p class="text-[11px] text-revRed font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                            <input type="checkbox" name="remember" class="rounded text-revRed focus:ring-revRed">
                            <span>Ingat saya</span>
                        </label>
                        <a href="#" class="font-bold text-revRed hover:underline">Lupa kata sandi?</a>
                    </div>

                    <!-- Red Submit Button (Figma Screen 4) -->
                    <button 
                        type="submit" 
                        class="w-full py-3 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold uppercase tracking-wider transition shadow-md shadow-revRed/20 mt-3 font-heading cursor-pointer"
                    >
                        Masuk
                    </button>

                    <div class="text-center pt-2 text-xs text-neutral-600">
                        Belum punya akun? 
                        <a href="{{ route('register') }}" class="font-bold text-revRed hover:underline font-heading">
                            Daftar sekarang
                        </a>
                    </div>

                    <div class="text-center pt-2">
                        <a href="https://wa.me/6281374740686" target="_blank" class="text-[11px] text-neutral-400 hover:text-revRed transition">
                            Butuh bantuan? Hubungi tim kami.
                        </a>
                    </div>
                </form>

                <!-- Demo Quick Fill Buttons (For Testing & Presentation) -->
                <div class="mt-8 pt-6 border-t border-slate-100">
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block mb-2 text-center">
                        Demo Akun Pengujian (Klik untuk Isi):
                    </span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[10px]">
                        <button type="button" onclick="fillDemo('customer@gmail.com', 'password')" class="p-2 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 font-semibold text-slate-700 text-center cursor-pointer">
                            Customer
                        </button>
                        <button type="button" onclick="fillDemo('admin@revpicture.com', 'password')" class="p-2 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 font-semibold text-slate-700 text-center cursor-pointer">
                            Admin Kasir
                        </button>
                        <button type="button" onclick="fillDemo('crew1@revpicture.com', 'password')" class="p-2 rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200 font-semibold text-sky-800 text-center cursor-pointer">
                            Crew Lapangan
                        </button>
                        <button type="button" onclick="fillDemo('owner@revpicture.com', 'password')" class="p-2 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 font-semibold text-amber-800 text-center cursor-pointer">
                            Owner Toko
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(login, pwd) {
            document.getElementById('login-input').value = login;
            document.getElementById('password-input').value = pwd;
        }

        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Tutup';
            } else {
                input.type = 'password';
                btn.textContent = 'Lihat';
            }
        }
    </script>
@endsection
