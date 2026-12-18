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
                <div class="my-6 rounded-2xl bg-[#F0F0F0] relative z-10 overflow-hidden aspect-[4/3]">
                    <img 
                        src="https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=400&q=80" 
                        alt="Sony Camera" 
                        class="block w-full h-full object-cover"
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

                    <!-- Divider + Sign in with Google -->
                    <div class="relative flex items-center py-1">
                        <div class="flex-grow border-t border-slate-200"></div>
                        <span class="shrink mx-3 text-[11px] font-semibold text-neutral-400 uppercase tracking-wider">atau</span>
                        <div class="flex-grow border-t border-slate-200"></div>
                    </div>

                    <a 
                        href="{{ route('auth.google') }}" 
                        class="w-full py-2.5 px-4 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold transition flex items-center justify-center gap-2.5 shadow-2xs"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.48 1.16-4.22 1.16-3.24 0-5.99-2.19-6.97-5.13H1.04v3.14C3.05 21.15 7.21 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.03 14.02c-.25-.73-.39-1.52-.39-2.32s.14-1.59.39-2.32V6.24H1.04C.38 7.55 0 9.03 0 11.7s.38 4.15 1.04 5.46l3.99-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.85 1.04 7.06l3.99 3.14c.98-2.94 3.73-5.45 6.97-5.45Z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                    </a>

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
            </div>
        </div>
    </div>

    <script>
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
