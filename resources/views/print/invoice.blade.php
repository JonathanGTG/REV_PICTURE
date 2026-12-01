<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Resmi {{ $receipt->receipt_number ?? ('INV-' . $order->order_code) }} — REVPICTURES</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Kanit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        revRed: '#C81E1E',
                        revRedLight: '#FEF2F2',
                        revText: '#111827',
                        revSubtext: '#6B7280',
                        revBorder: '#E5E7EB',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Kanit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 min-h-screen text-revText font-sans antialiased py-6 px-4 sm:px-8">

    @php
        $invoiceNo = $receipt->receipt_number ?? ('INV-' . $order->order_code);
        $customerName = $order->customerProfile->full_name ?? $order->walkin_customer_name ?? '-';
        $customerNik = $order->customerProfile->nik ?? '-';
        $customerPhone = $order->customerProfile->phone_whatsapp ?? $order->walkin_customer_phone ?? '-';
        $customerIg = $order->customerProfile->instagram_handle ?? $order->walkin_instagram ?? '-';
        $customerAddress = $order->customerProfile->address ?? '-';
        $isB2B = $order->customerProfile && $order->customerProfile->isB2B();
        $verifiedPayments = $order->payments->where('status', 'verified')->sortBy('paid_at');
        $totalVerifiedPaid = $verifiedPayments->sum('amount');
        $latestVerifier = optional($verifiedPayments->last()?->verifiedBy)->name ?? (auth()->user()->name ?? 'Admin Kasir REVPICTURES');
        $docLabels = [
            'ktp' => 'KTP Asli',
            'sim' => 'SIM A / C Asli',
            'kk' => 'Kartu Keluarga (KK)',
            'stnk' => 'STNK Kendaraan',
            'bpkb' => 'BPKB Kendaraan',
            'ijazah' => 'Ijazah Asli',
            'paspor' => 'Paspor Asli',
            'npwp' => 'NPWP Fisik',
        ];
    @endphp

    <!-- Top Action Bar (Hidden when printing) -->
    <div class="no-print max-w-4xl mx-auto mb-5 bg-white rounded-2xl border border-revBorder shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('orders.show', $order->order_code) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-neutral-300 hover:bg-neutral-50 text-xs font-bold text-neutral-700 transition">
                &larr; Kembali ke Detail Pembayaran
            </a>
            <span class="text-xs text-neutral-500 hidden sm:inline">
                Dokumen siap cetak ukuran <strong>A4</strong> atau simpan sebagai PDF.
            </span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-revRed hover:bg-red-800 text-white text-xs font-extrabold tracking-wide shadow-sm transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak Invoice / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Main Printable A4 Sheet -->
    <div class="invoice-sheet max-w-4xl mx-auto bg-white rounded-2xl border border-revBorder shadow-md p-6 sm:p-10 space-y-6">

        <!-- Official Brand Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-6 border-b-2 border-neutral-900">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl sm:text-3xl font-black tracking-tight font-heading text-neutral-900">REV<span class="text-revRed">PICTURES</span></span>
                    <span class="px-2.5 py-0.5 rounded bg-neutral-900 text-white text-[10px] font-bold uppercase tracking-widest">Official Invoice</span>
                </div>
                <p class="text-xs font-semibold text-neutral-700">Multimedia &amp; Broadcast Equipment Rental — Medan</p>
                <p class="text-[11px] text-neutral-500">De Residence 2 No. 7F, Jl. Sei Belutu, Medan Selayang, Sumatera Utara</p>
                <p class="text-[11px] text-neutral-500">Operasional: 09.00 – 23.00 WIB &bull; Pemesanan Resmi Website REVPICTURES</p>
            </div>

            <div class="sm:text-right space-y-1.5">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-extrabold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    LUNAS 100% &bull; VERIFIED
                </div>
                <div class="text-xs space-y-0.5 pt-1">
                    <p><span class="text-neutral-500">No. Invoice:</span> <strong class="font-mono text-neutral-900">{{ $invoiceNo }}</strong></p>
                    <p><span class="text-neutral-500">Kode Booking:</span> <strong class="font-mono text-revRed">{{ $order->order_code }}</strong></p>
                    <p><span class="text-neutral-500">Tanggal Cetak:</span> <strong>{{ ($receipt?->printed_at ?? now())->format('d M Y, H:i') }} WIB</strong></p>
                </div>
            </div>
        </div>

        <!-- Customer & Verification Summary Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-xs">
            <!-- Penyewa -->
            <div class="p-4 rounded-xl bg-neutral-50 border border-neutral-200 space-y-1.5">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-neutral-400">Data Penyewa Terdaftar</p>
                <p class="text-sm font-extrabold text-neutral-900">{{ $customerName }}</p>
                @if($isB2B)
                    <p class="text-[11px] font-bold text-revRed">
                        {{ $order->customerProfile->customer_type === 'production_house' ? 'Production House (B2B)' : 'Corporate / Instansi' }}:
                        {{ $order->customerProfile->company_name ?? '-' }}
                        @if($order->customerProfile->corporate_po_number)
                            (PO: {{ $order->customerProfile->corporate_po_number }})
                        @endif
                    </p>
                @else
                    <p class="text-[11px] font-semibold text-neutral-600">Kategori: Penyewa Personal (Ambil di Tempat)</p>
                @endif
                <div class="pt-1 space-y-0.5 text-[11px] text-neutral-600">
                    <p><span class="text-neutral-400">NIK KTP:</span> <span class="font-mono font-semibold text-neutral-800">{{ $customerNik }}</span></p>
                    <p><span class="text-neutral-400">WhatsApp:</span> <span class="font-semibold text-neutral-800">{{ $customerPhone }}</span> &bull; <span class="text-neutral-400">IG:</span> <span class="font-semibold text-neutral-800">{{ $customerIg }}</span></p>
                    <p><span class="text-neutral-400">Alamat:</span> {{ $customerAddress }}</p>
                </div>
            </div>

            <!-- Ceklis Data & Jaminan Pembeli yang Diverifikasi Admin -->
            <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">Verifikasi Data &amp; Jaminan Pembeli</p>
                    <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold">TERVERIFIKASI</span>
                </div>

                @if($order->collaterals && $order->collaterals->count() > 0)
                    <p class="text-[11px] text-emerald-900 font-semibold">Dokumen fisik asli yang diserahkan &amp; disimpan di brankas:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($order->collaterals as $col)
                            <span class="px-2 py-0.5 rounded-md bg-white border border-emerald-300 text-emerald-900 font-bold text-[10px]">
                                &check; {{ $docLabels[$col->document_type] ?? strtoupper($col->document_type) }}
                            </span>
                        @endforeach
                    </div>
                @elseif($isB2B)
                    <p class="text-[11px] text-emerald-900 font-semibold">
                        &check; Jaminan Korporat / PH Terverifikasi (Surat Tugas &amp; PO: <span class="font-mono">{{ $order->customerProfile->corporate_po_number ?? 'Resmi' }}</span>)
                    </p>
                @endif

                <div class="pt-1 border-t border-emerald-200/80 text-[10px] text-emerald-900 space-y-0.5">
                    <p>&check; Kesesuaian identitas asli penyewa telah diperiksa</p>
                    <p>&check; Kelengkapan &amp; fungsi unit alat telah diuji bersama pembeli</p>
                    <p>&check; Dokumentasi foto serah terima tersimpan di sistem</p>
                </div>
            </div>
        </div>

        <!-- Equipment & Rental Schedule Table -->
        <div class="space-y-2">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Rincian Alat &amp; Jadwal Sewa</h2>
            <div class="overflow-x-auto rounded-xl border border-neutral-200">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-neutral-900 text-white text-[10px] uppercase tracking-wider">
                            <th class="py-2.5 px-3.5">No</th>
                            <th class="py-2.5 px-3.5">Nama Alat &amp; Kode Unit</th>
                            <th class="py-2.5 px-3.5">Jadwal Ambil s/d Kembali</th>
                            <th class="py-2.5 px-3.5 text-center">Durasi</th>
                            <th class="py-2.5 px-3.5 text-center">Qty</th>
                            <th class="py-2.5 px-3.5 text-right">Harga Paket</th>
                            <th class="py-2.5 px-3.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @php $rowNo = 1; @endphp
                        @foreach($order->rentals as $sub)
                            @foreach($sub->items as $item)
                                <tr class="align-top">
                                    <td class="py-3 px-3.5 font-semibold text-neutral-500">{{ $rowNo++ }}</td>
                                    <td class="py-3 px-3.5">
                                        <p class="font-bold text-neutral-900">{{ $item->product->name }}</p>
                                        @if($item->allocations && $item->allocations->count() > 0)
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach($item->allocations as $alloc)
                                                    <span class="px-1.5 py-0.5 rounded bg-neutral-100 border border-neutral-300 font-mono text-[10px] font-bold text-neutral-800">
                                                        {{ $alloc->productUnit->unit_code }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3.5 text-[11px] text-neutral-700 whitespace-nowrap">
                                        <div><span class="text-neutral-400">Ambil:</span> <strong>{{ $sub->start_at->format('d M Y, H:i') }}</strong></div>
                                        <div><span class="text-neutral-400">Kembali:</span> <strong class="text-revRed">{{ $sub->due_at->format('d M Y, H:i') }}</strong></div>
                                    </td>
                                    <td class="py-3 px-3.5 text-center text-[11px] font-semibold text-neutral-700 whitespace-nowrap">
                                        {{ $sub->duration_type === '8_hours' ? 'Paket 8 Jam' : (($sub->rental_days_count ?? 1) . ' Hari (24 Jam)') }}
                                    </td>
                                    <td class="py-3 px-3.5 text-center font-bold text-neutral-900">{{ $item->quantity }}</td>
                                    <td class="py-3 px-3.5 text-right text-neutral-700 whitespace-nowrap">
                                        Rp {{ number_format($item->unit_price_snapshot, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3.5 text-right font-extrabold text-neutral-900 whitespace-nowrap">
                                        Rp {{ number_format($item->line_total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment History & Totals -->
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 pt-2 items-start">
            <!-- Left: Verified Payment Stages -->
            <div class="sm:col-span-7 space-y-2">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Riwayat Pembayaran Terverifikasi</h3>
                <div class="rounded-xl border border-neutral-200 divide-y divide-neutral-100 text-xs">
                    @forelse($verifiedPayments as $pay)
                        @php
                            $typeLabel = match($pay->payment_type) {
                                'down_payment_60' => 'Booking Fee / DP 60% (Website)',
                                'down_payment_50' => 'Down Payment 50% (Korporat)',
                                'final_settlement' => 'Pelunasan Sisa 40% (Kasir Toko)',
                                'full_payment' => 'Pembayaran Penuh 100%',
                                default => strtoupper(str_replace('_', ' ', $pay->payment_type)),
                            };
                            $methodText = match($pay->method) {
                                'cash' => 'Tunai (Cash)',
                                'qris' => 'QRIS Toko',
                                'transfer' => 'Transfer Bank',
                                'payment_gateway' => 'Payment Gateway Online',
                                default => strtoupper($pay->method),
                            };
                        @endphp
                        <div class="p-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-bold text-neutral-900">{{ $typeLabel }}</p>
                                <p class="text-[11px] text-neutral-500">
                                    Metode: <strong>{{ $methodText }}</strong> &bull;
                                    {{ ($pay->paid_at ?? $pay->created_at)->format('d M Y, H:i') }} WIB
                                </p>
                            </div>
                            <span class="font-extrabold text-emerald-700 whitespace-nowrap">
                                Rp {{ number_format($pay->amount, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="p-3 text-neutral-500 text-xs">Pembayaran lunas tercatat pada sistem.</div>
                    @endforelse
                </div>
            </div>

            <!-- Right: Grand Total Calculation -->
            <div class="sm:col-span-5 rounded-xl bg-neutral-900 text-white p-5 space-y-2.5 text-xs">
                <div class="flex justify-between text-neutral-300">
                    <span>Total Nilai Sewa</span>
                    <span class="font-bold text-white">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-neutral-300">
                    <span>Total Pembayaran Masuk</span>
                    <span class="font-bold text-emerald-400">Rp {{ number_format($totalVerifiedPaid > 0 ? $totalVerifiedPaid : $order->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="border-t border-neutral-700 pt-2.5 flex justify-between items-center text-sm font-black">
                    <span>Sisa Tagihan</span>
                    <span class="text-emerald-400">Rp 0 (LUNAS)</span>
                </div>
            </div>
        </div>

        <!-- Terms & Signatures -->
        <div class="pt-4 border-t border-neutral-200 space-y-6">
            <div class="text-[10px] text-neutral-500 leading-relaxed bg-neutral-50 p-3.5 rounded-xl border border-neutral-200">
                <strong class="text-neutral-700">Ketentuan Sewa &amp; Pengembalian REVPICTURES:</strong>
                1) Penyewa menyatakan telah memeriksa fisik &amp; fungsi seluruh unit peralatan dalam kondisi baik dan lengkap saat serah terima.
                2) Keterlambatan pengembalian dikenakan denda <em>overdue</em> sebesar <strong>10% per jam</strong> dari nilai sewa harian sesuai jadwal pada invoice ini.
                3) Dokumen jaminan asli dikembalikan utuh kepada penyewa setelah seluruh unit dinyatakan aman oleh QC Store Crew saat pengembalian.
            </div>

            <div class="grid grid-cols-2 gap-8 text-center text-xs pt-2">
                <div class="space-y-14">
                    <p class="font-bold text-neutral-700">Penyewa / Penerima Unit,</p>
                    <div>
                        <p class="font-extrabold text-neutral-900 underline underline-offset-4">{{ $customerName }}</p>
                        <p class="text-[10px] text-neutral-500 mt-0.5">Tanda Tangan &amp; Nama Jelas</p>
                    </div>
                </div>
                <div class="space-y-14">
                    <p class="font-bold text-neutral-700">Diverifikasi oleh Admin / Kasir,</p>
                    <div>
                        <p class="font-extrabold text-neutral-900 underline underline-offset-4">{{ $latestVerifier }}</p>
                        <p class="text-[10px] text-neutral-500 mt-0.5">REVPICTURES Medan</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
