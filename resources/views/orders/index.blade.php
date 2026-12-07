@extends('layouts.app')

@section('title', 'Daftar Booking Saya — REVPICTURES')

@section('content')
    <div class="mb-6 pb-3 border-b border-revBorder flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-revText tracking-tight">Daftar Transaksi Booking</h1>
            <p class="text-xs text-revSubtext mt-0.5">Pantau status reservasi peralatan, pelunasan pembayaran, dan jadwal pengembalian unit.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="py-2.5 px-4 rounded-xl bg-revRed hover:bg-revRedHover text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Booking Alat Baru</span>
        </a>
    </div>

    @if(isset($reputation) && $reputation)
        <!-- Kartu Reputasi & Tier Member Pelanggan (Dari SQL View v_customer_rental_reputation) -->
        <div class="bg-white rounded-2xl border border-revBorder p-5 mb-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-revRed/10 text-revRed flex items-center justify-center text-xl font-bold">
                    🎖️
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-extrabold text-neutral-900">{{ $reputation->full_name }}</h3>
                        @if($reputation->customer_tier === 'PLATINUM VIP')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-purple-100 text-purple-900 border border-purple-200">
                                PLATINUM VIP
                            </span>
                        @elseif($reputation->customer_tier === 'GOLD REGULAR')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-200">
                                GOLD REGULAR
                            </span>
                        @elseif($reputation->customer_tier === 'BLACKLISTED')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-100 text-revRed border border-red-200">
                                BLACKLISTED
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-neutral-100 text-neutral-700">
                                MEMBER STANDARD
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-neutral-500 mt-0.5">
                        Tier reputasi terhubung otomatis dengan riwayat pengembalian alat & integritas jaminan fisik.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-6 text-xs border-t sm:border-t-0 pt-3 sm:pt-0 border-gray-100">
                <div>
                    <span class="text-[10px] text-neutral-400 block font-semibold uppercase">Total Sewa</span>
                    <span class="font-extrabold text-neutral-800 text-sm">{{ $reputation->total_orders_count }} Transaksi</span>
                </div>
                <div>
                    <span class="text-[10px] text-neutral-400 block font-semibold uppercase">Tepat Waktu</span>
                    <span class="font-extrabold text-emerald-600 text-sm">{{ $reputation->successful_returns_count }}x</span>
                </div>
                <div>
                    <span class="text-[10px] text-neutral-400 block font-semibold uppercase">Total Belanja</span>
                    <span class="font-extrabold text-revRed text-sm">Rp {{ number_format($reputation->lifetime_spending, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if($orders->isEmpty())
        <!-- Empty Orders State (Figma Style) -->
        <div class="bg-white rounded-2xl border border-revBorder p-12 text-center max-w-lg mx-auto my-12 shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-neutral-100 text-neutral-400 flex items-center justify-center mx-auto mb-4 border border-neutral-200">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            </div>
            <h2 class="text-lg font-extrabold text-revText mb-1">Belum Ada Transaksi</h2>
            <p class="text-xs text-revSubtext mb-6">Kamu belum memiliki riwayat sewa atau booking aktif di REV PICTURE.</p>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 py-3 px-6 rounded-xl bg-revRed text-white font-bold text-xs hover:bg-revRedHover shadow-md shadow-revRed/20 transition">
                <span>Eksplor Katalog Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    @else
        <!-- Transaction Cards List (Figma Style) -->
        <div class="space-y-4 max-w-4xl">
            @foreach($orders as $order)
                <div class="bg-white rounded-2xl border border-revBorder p-5 shadow-xs hover:shadow-md transition">
                    <!-- Card Top Header -->
                    <div class="flex flex-wrap items-center justify-between pb-3.5 border-b border-neutral-100 text-xs gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-revRed"></span>
                            <span class="font-extrabold text-revText">Booking Multimedia</span>
                            <span class="text-neutral-300">•</span>
                            <span class="text-neutral-500">{{ $order->created_at->format('d M Y, H:i') }} WIB</span>
                            <span class="text-neutral-300">•</span>
                            <span class="font-mono text-neutral-500 font-semibold">{{ $order->order_code }}</span>
                        </div>

                        <!-- Status Pill -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            @php
                                $orderDamageClaims = $order->rentals->flatMap(fn($r) => $r->damageClaims ?? collect());
                                $orderDamageRemaining = $orderDamageClaims->sum(fn($c) => max(0, (float) $c->total_claim_amount - (float) $c->paid_amount));
                            @endphp
                            @if($orderDamageClaims->isNotEmpty())
                                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-revRed text-[11px] font-extrabold border border-rose-300">
                                    {{ $orderDamageRemaining > 0 ? 'Kerusakan Barang • Tagihan Rp ' . number_format($orderDamageRemaining, 0, ',', '.') : 'Ada Laporan Kerusakan (Lunas)' }}
                                </span>
                            @endif
                            @if($order->payment_status === 'forfeited' || $order->rentals->contains(fn($r) => $r->status === 'no_show'))
                                <span class="px-3 py-1 rounded-full bg-rose-100 text-revRed text-[11px] font-extrabold border border-rose-300">
                                    No-Show (DP Hangus)
                                </span>
                            @elseif($order->rentals->contains(fn($r) => $r->status === 'cancelled'))
                                <span class="px-3 py-1 rounded-full bg-rose-50 text-revRed text-[11px] font-bold border border-rose-200">
                                    Dibatalkan (Cancelled)
                                </span>
                            @elseif(in_array($order->payment_status, ['paid', 'fully_paid'], true))
                                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                    Lunas 100%
                                </span>
                            @elseif($order->payment_status === 'dp_paid')
                                <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold border border-amber-300">
                                    DP 60% Terbayar • Booked (Sisa Kasir: Rp {{ number_format($order->balance_due, 0, ',', '.') }})
                                </span>
                            @elseif($order->hold_expires_at && $order->hold_expires_at->isPast())
                                <span class="px-3 py-1 rounded-full bg-rose-50 text-revRed text-[11px] font-bold border border-rose-200">
                                    Dibatalkan (Expired)
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200 animate-pulse">
                                    Menunggu Pembayaran
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Items Summary -->
                    <div class="py-4 space-y-3">
                        @foreach($order->rentals as $sub)
                            <div class="text-xs space-y-1">
                                <div class="text-[11px] font-bold text-neutral-500 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 font-semibold text-[10px]">
                                        {{ $sub->duration_type }} ({{ $sub->rental_days_count ?? 1 }}x)
                                    </span>
                                    <span>Jadwal: {{ $sub->start_at->format('d M H:i') }} &rarr; {{ $sub->due_at->format('d M H:i') }} WIB</span>
                                </div>
                                <div class="divide-y divide-neutral-50 pl-2">
                                    @foreach($sub->items as $item)
                                        <div class="py-1 flex items-center justify-between text-xs">
                                            <span class="font-semibold text-revText">{{ $item->product->name }} &times; {{ $item->quantity }}</span>
                                            <span class="text-neutral-500 font-mono">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Card Footer Actions -->
                    <div class="pt-3.5 border-t border-neutral-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] text-neutral-400 block">Total Tagihan</span>
                            <span class="text-base font-black text-revRed">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('orders.show', $order->order_code) }}" class="py-2 px-4 rounded-xl bg-neutral-900 hover:bg-neutral-800 text-white font-bold text-xs transition flex items-center gap-1.5">
                                <span>Lihat Detail & Invoice</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
