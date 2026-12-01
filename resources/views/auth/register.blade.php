@extends('layouts.app')

@section('title', 'Buat Akun Baru — REVPICTURES')

@section('content')
    <div class="max-w-4xl mx-auto px-4 py-8 sm:py-12">
        <!-- Back Link (Figma Screen 5) -->
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-500 hover:text-revRed transition mb-6">
            <span>&larr;</span>
            <span>Kembali ke katalog</span>
        </a>

        <!-- Split Card Container (Figma Screen 5) -->
        <div class="bg-white rounded-3xl border border-revBorder shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-12">
            <!-- Left Dark Panel (Figma Screen 5) -->
            <div class="md:col-span-5 bg-[#181818] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
                <div class="relative z-10">
                    <span class="px-3 py-1 rounded-full bg-revRed text-white text-[10px] font-bold uppercase tracking-wider inline-block mb-4 font-heading">
                        REVPICTURES / MULTIMEDIA RENTAL
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black text-white leading-tight mb-2 font-heading">
                        Siapkan akunmu.<br>Wujudkan idemu.
                    </h2>
                    <p class="text-neutral-400 text-xs sm:text-sm leading-relaxed mt-2">
                        Daftar untuk mulai booking perlengkapan bagi produksi berikutnya.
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

            <!-- Right White Form Panel (Figma Screen 5) -->
            <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
                <div class="mb-5">
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 font-heading">
                        Buat akun
                    </h1>
                    <p class="text-xs sm:text-sm text-neutral-500 mt-1">
                        Daftar untuk memulai booking peralatanmu.
                    </p>
                </div>

                <form action="{{ route('register.submit') }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf

                    <div>
                        <label class="block font-bold text-slate-800 mb-1 font-heading">Nama lengkap</label>
                        <input 
                            type="text" 
                            name="name" 
                            value="{{ old('name') }}" 
                            placeholder="Masukkan nama lengkap"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                            required
                        >
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1 font-heading">Email</label>
                        <input 
                            type="email" 
                            name="email" 
                            value="{{ old('email') }}" 
                            placeholder="nama@email.com"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                            required
                        >
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1 font-heading">Nomor WhatsApp</label>
                        <input 
                            type="text" 
                            name="phone" 
                            value="{{ old('phone') }}" 
                            placeholder="Contoh: 0812 3456 7890"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                            required
                        >
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1 font-heading">Kata sandi</label>
                        <div class="relative">
                            <input 
                                type="password" 
                                name="password" 
                                id="reg-password-input"
                                placeholder="Buat kata sandi"
                                class="w-full px-4 py-2.5 pr-12 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                                required
                            >
                            <button 
                                type="button" 
                                onclick="togglePasswordVisibility('reg-password-input', this)" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-revRed hover:underline cursor-pointer"
                            >
                                Lihat
                            </button>
                        </div>
                        <p class="text-[10px] text-neutral-400 mt-1">Gunakan minimal 8 karakter.</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-800 mb-1 font-heading">Konfirmasi kata sandi</label>
                        <div class="relative">
                            <input 
                                type="password" 
                                name="password_confirmation" 
                                id="reg-password-confirm-input"
                                placeholder="Ulangi kata sandi"
                                class="w-full px-4 py-2.5 pr-12 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed bg-[#FAFAFA]"
                                required
                            >
                            <button 
                                type="button" 
                                onclick="togglePasswordVisibility('reg-password-confirm-input', this)" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-revRed hover:underline cursor-pointer"
                            >
                                Lihat
                            </button>
                        </div>
                    </div>

                    <!-- Terms & Conditions Checkbox (Figma Screen 5) -->
                    <div class="pt-1">
                        <label class="flex items-start gap-2 cursor-pointer text-[11px] text-slate-600">
                            <input type="checkbox" name="terms" value="1" required class="rounded text-revRed focus:ring-revRed mt-0.5" checked>
                            <span>Saya menyetujui <a href="#" class="text-revRed font-bold hover:underline">Syarat &amp; Ketentuan</a> serta <a href="#" class="text-revRed font-bold hover:underline">Kebijakan Privasi</a> REVPICTURES.</span>
                        </label>
                    </div>

                    <!-- Red Submit Button (Figma Screen 5) -->
                    <button 
                        type="submit" 
                        class="w-full py-3 rounded-full bg-revRed hover:bg-revRedHover text-white text-xs font-bold uppercase tracking-wider transition shadow-md shadow-revRed/20 mt-3 font-heading cursor-pointer"
                    >
                        Buat akun
                    </button>

                    <div class="text-center pt-2 text-xs text-neutral-600">
                        Sudah punya akun? 
                        <a href="{{ route('login') }}" class="font-bold text-revRed hover:underline font-heading">
                            Masuk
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
