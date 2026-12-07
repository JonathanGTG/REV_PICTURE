@extends('layouts.app')

@section('title', 'Profil Akun — REVPICTURES')

@section('content')
@php
    $isCustomer = $user->role === 'customer';
    $isCrew = $user->role === 'crew';
    $roleBadge = match($user->role) {
        'owner' => ['👑 OWNER TOKO', 'bg-amber-500/20 text-amber-300 border-amber-500/30'],
        'admin' => ['🛠️ ADMIN & KASIR', 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30'],
        'crew' => ['🎬 CREW LAPANGAN', 'bg-sky-500/20 text-sky-300 border-sky-500/30'],
        default => [null, ''],
    };
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 w-full">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-revSubtext mb-6">
        @if($user->role === 'owner')
            <a href="{{ route('owner.dashboard') }}" class="hover:text-revRed transition">Dashboard Owner</a>
        @elseif($user->role === 'admin')
            <a href="{{ route('admin.dashboard') }}" class="hover:text-revRed transition">Admin Panel</a>
        @elseif($user->role === 'crew')
            <a href="{{ route('crew.dashboard') }}" class="hover:text-revRed transition">Portal Crew</a>
        @else
            <a href="{{ route('catalog.index') }}" class="hover:text-revRed transition">Beranda</a>
        @endif
        <span>/</span>
        <span class="text-slate-900 font-bold">Profil &amp; Akun Saya</span>
    </nav>

    <!-- Header Banner Profil -->
    <div class="bg-revDark text-white rounded-3xl p-6 sm:p-8 mb-8 border border-neutral-800 shadow-md relative overflow-hidden">
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-revRed text-white font-black text-2xl sm:text-3xl flex items-center justify-center shadow-lg shadow-revRed/30 shrink-0">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-black text-white">{{ $user->name }}</h1>
                        @if(!$isCustomer)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $roleBadge[1] }}">
                                {{ $roleBadge[0] }}
                            </span>
                        @elseif($reputation && $reputation->customer_tier === 'PLATINUM VIP')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                👑 PLATINUM VIP
                            </span>
                        @elseif($reputation && $reputation->customer_tier === 'GOLD REGULAR')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                🎖️ GOLD REGULAR
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-neutral-800 text-neutral-300 border border-neutral-700">
                                MEMBER STANDARD
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-neutral-400 mt-1">{{ $user->email }} &bull; {{ $user->phone }}</p>
                    <p class="text-[11px] text-neutral-500 mt-0.5 uppercase tracking-wider font-semibold">Peran Akun: <span class="text-revRed">{{ $user->role }}</span></p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if($user->role === 'owner')
                    <a href="{{ route('owner.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-neutral-800 hover:bg-neutral-700 text-white text-xs font-bold transition flex items-center gap-1.5 border border-neutral-700">
                        <span>👑 Dashboard Owner</span>
                    </a>
                @elseif($user->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-neutral-800 hover:bg-neutral-700 text-white text-xs font-bold transition flex items-center gap-1.5 border border-neutral-700">
                        <span>🛠️ Panel Kasir &amp; Admin</span>
                    </a>
                @elseif($user->role === 'crew')
                    <a href="{{ route('crew.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-neutral-800 hover:bg-neutral-700 text-white text-xs font-bold transition flex items-center gap-1.5 border border-neutral-700">
                        <span>🎬 Portal Crew</span>
                    </a>
                @else
                    <a href="{{ route('orders.index') }}" class="px-4 py-2.5 rounded-xl bg-neutral-800 hover:bg-neutral-700 text-white text-xs font-bold transition flex items-center gap-1.5 border border-neutral-700">
                        <span>📦 Riwayat Transaksi</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- 2 Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Column (5 Cols) -->
        <div class="lg:col-span-5 space-y-6">
            @if($isCrew)
                <!-- Statistik Tugas & Honor Crew -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Statistik Penugasan &amp; Honor Saya</h3>
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-100">
                            <span class="text-lg font-black text-slate-900 block">{{ $crewStats['total_jobs'] ?? 0 }}</span>
                            <span class="text-[10px] text-slate-500">Total Job</span>
                        </div>
                        <div class="p-3 rounded-xl bg-sky-50 border border-sky-100">
                            <span class="text-lg font-black text-sky-700 block">{{ $crewStats['accepted_jobs'] ?? 0 }}</span>
                            <span class="text-[10px] text-sky-800 font-semibold">Diterima</span>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                            <span class="text-lg font-black text-emerald-600 block">{{ $crewStats['completed_jobs'] ?? 0 }}</span>
                            <span class="text-[10px] text-emerald-700 font-semibold">Selesai</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 text-xs space-y-1.5 text-slate-600">
                        <div class="flex justify-between items-center">
                            <span>Total Honor Sudah Dicairkan:</span>
                            <span class="font-extrabold text-emerald-700">Rp {{ number_format($crewStats['paid_honor'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>Honor Menunggu Pencairan:</span>
                            <span class="font-extrabold text-amber-700">Rp {{ number_format($crewStats['pending_honor'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-2.5">
                    <h3 class="text-xs font-bold text-slate-900">Info Akun Kru Lapangan</h3>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Penugasan job, negosiasi nominal honorarium, dan pencairan honor dikelola langsung oleh <strong>Owner REVPICTURES</strong>. Pastikan nomor WhatsApp Anda selalu aktif agar mudah dihubungi untuk <em>call sheet</em>.
                    </p>
                </div>
            @elseif(!$isCustomer)
                <!-- Info Akun Staff Internal (Admin / Owner) -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Informasi Akun Internal</h3>
                    <div class="space-y-2 text-xs text-slate-600">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span>Peran / Otoritas</span>
                            <strong class="uppercase text-slate-900">{{ $user->role }}</strong>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span>Status Akun</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Aktif</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span>Email Login</span>
                            <strong class="font-mono text-slate-800">{{ $user->email }}</strong>
                        </div>
                    </div>
                </div>
            @else
                <!-- Kartu Reputasi Rental (Khusus Customer) -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-4">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Statistik Sewa Saya</h3>
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="p-3 rounded-xl bg-neutral-50 border border-neutral-100">
                            <span class="text-lg font-black text-slate-900 block">{{ $reputation->total_orders_count ?? 0 }}</span>
                            <span class="text-[10px] text-slate-500">Total Booking</span>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                            <span class="text-lg font-black text-emerald-600 block">{{ $reputation->successful_returns_count ?? 0 }}</span>
                            <span class="text-[10px] text-emerald-700 font-semibold">Tepat Waktu</span>
                        </div>
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-100">
                            <span class="text-lg font-black text-revRed block">{{ $reputation->late_incidents_count ?? 0 }}</span>
                            <span class="text-[10px] text-rose-700">Insiden Telat</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 text-xs flex justify-between items-center text-slate-600">
                        <span>Akumulasi Belanja Sewa:</span>
                        <span class="font-extrabold text-slate-900">Rp {{ number_format($reputation->lifetime_spending ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Ketentuan Jaminan Fisik Pelanggan -->
                <div class="bg-white rounded-2xl border border-revBorder p-6 shadow-xs space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-rose-50 text-revRed font-bold flex items-center justify-center text-xs">🔒</span>
                        <h3 class="text-xs font-bold text-slate-900">SOP Jaminan Fisik Toko</h3>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        Saat pengambilan unit di store REV PICTURE Medan, pastikan membawa <strong>4 dokumen fisik asli</strong> atas 1 nama yang sama (KTP, SIM, Paspor, Kartu Keluarga, STNK, atau NPWP) untuk dititipkan di toko selama masa sewa berjalan.
                    </p>
                </div>
            @endif
        </div>

        <!-- Right Column: Form Edit Akun (7 Cols) -->
        <div class="lg:col-span-7">
            <div class="bg-white rounded-2xl border border-revBorder p-6 sm:p-8 shadow-xs">
                <div class="mb-6 pb-4 border-b border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">
                        {{ $isCustomer ? 'Informasi Identitas & Kontak Penyewa' : 'Pengaturan Akun & Kontak' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $isCustomer ? 'Pastikan nomor WhatsApp dan identitas KTP Anda valid untuk mempercepat verifikasi serah-terima unit.' : 'Perbarui nama tampilan, nomor WhatsApp aktif, atau kata sandi akun Anda.' }}
                    </p>
                </div>

                <form action="{{ route('user.profile.update') }}" method="POST" class="space-y-4 text-xs" @if($isCustomer) x-data="{ cType: '{{ old('customer_type', $profile->customer_type ?? 'personal') }}' }" @endif>
                    @csrf

                    @if($isCustomer)
                        <!-- Segmentasi Pelanggan (Hanya untuk Role Customer) -->
                        <div class="p-3.5 bg-neutral-50 rounded-2xl border border-neutral-200 space-y-3">
                            <label class="block font-bold text-slate-800">Kategori Profil Penyewa *</label>
                            <select name="customer_type" x-model="cType" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-revRed bg-white">
                                <option value="personal">Personal / Perorangan (Jaminan 4 ID Fisik)</option>
                                <option value="production_house">Production House / PH (Jaminan PO Resmi)</option>
                                <option value="corporate_agency">Corporate / Agensi / Instansi (Jaminan PO Resmi)</option>
                            </select>

                            <div x-show="cType !== 'personal'" x-cloak class="space-y-2.5 pt-2 border-t border-neutral-200">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-0.5">Nama Instansi / Production House *</label>
                                    <input type="text" name="company_name" value="{{ old('company_name', $profile->company_name ?? '') }}" placeholder="PT / CV / Studio Multimedia" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">Jabatan PIC *</label>
                                        <input type="text" name="pic_position" value="{{ old('pic_position', $profile->pic_position ?? '') }}" placeholder="Producer / Manajer Operasional" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">No. Rekanan / PO Default</label>
                                        <input type="text" name="corporate_po_number" value="{{ old('corporate_po_number', $profile->corporate_po_number ?? '') }}" placeholder="PO-2026/REV/..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-0.5">NPWP Instansi (Opsional)</label>
                                    <input type="text" name="company_npwp" value="{{ old('company_npwp', $profile->company_npwp ?? '') }}" placeholder="Nomor Pokok Wajib Pajak" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                                </div>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block font-bold text-slate-800 mb-1">
                            @if($isCustomer)
                                <span x-text="cType === 'personal' ? 'Nama Lengkap Sesuai KTP *' : 'Nama PIC / Penanggung Jawab *'">Nama Lengkap Sesuai KTP *</span>
                            @else
                                Nama Lengkap *
                            @endif
                        </label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed"
                        >
                        @error('name')
                            <p class="text-[11px] text-revRed font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-800 mb-1">Alamat Email Terdaftar</label>
                            <input
                                type="email"
                                value="{{ $user->email }}"
                                disabled
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-500 text-xs cursor-not-allowed"
                            >
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Email tidak dapat diubah</span>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-800 mb-1">Nomor WhatsApp Aktif *</label>
                            <input
                                type="text"
                                name="phone"
                                value="{{ old('phone', $user->phone) }}"
                                required
                                placeholder="0812xxxxxxxx"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed"
                            >
                            @error('phone')
                                <p class="text-[11px] text-revRed font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if($isCustomer)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Nomor Induk Kependudukan (NIK)</label>
                                <input
                                    type="text"
                                    name="nik"
                                    value="{{ old('nik', $profile->nik ?? '') }}"
                                    placeholder="16 Digit NIK KTP"
                                    maxlength="16"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed"
                                >
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Akun Instagram Aktif</label>
                                <input
                                    type="text"
                                    name="instagram_handle"
                                    value="{{ old('instagram_handle', $profile->instagram_handle ?? '') }}"
                                    placeholder="@username_anda"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-800 mb-1">Alamat Domisili Lengkap</label>
                            <textarea
                                name="address"
                                rows="3"
                                placeholder="Alamat lengkap sesuai KTP / domisili di Medan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-revRed focus:ring-1 focus:ring-revRed"
                            >{{ old('address', $profile->address ?? '') }}</textarea>
                        </div>
                    @endif

                    <!-- Opsional: Ganti Kata Sandi -->
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <p class="font-bold text-slate-800">Ubah Kata Sandi (Opsional)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kata Sandi Baru</label>
                                <input type="password" name="new_password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Konfirmasi Kata Sandi Baru</label>
                                <input type="password" name="new_password_confirmation" minlength="6" placeholder="Ulangi kata sandi baru" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
                            </div>
                        </div>
                        @error('new_password')
                            <p class="text-[11px] text-revRed font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-revRed hover:bg-revRedHover text-white font-bold text-xs shadow-sm transition cursor-pointer">
                            Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
