<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Thermal 80 mm - {{ $orderCode ?? '#RP-1056' }} - REVPICTURES</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Inter:wght@400;500;600;700&family=Kanit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .receipt-paper {
                box-shadow: none !important;
                border: none !important;
                margin: 0 auto !important;
                width: 80mm !important;
                max-width: 80mm !important;
                padding: 4mm !important;
            }
        }
        .font-receipt {
            font-family: 'Courier Prime', Courier, monospace;
        }
    </style>
</head>
<body class="bg-neutral-200 min-h-screen text-neutral-900 font-receipt text-xs antialiased p-4 sm:p-8 flex flex-col items-center">

    <!-- Screen Toolbar (Hidden on print) -->
    <div class="no-print w-full max-w-[450px] mb-4 bg-white rounded-xl shadow-sm border border-neutral-300 p-3 flex items-center justify-between gap-2 text-xs font-sans">
        <button onclick="window.close()" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-medium">
            &larr; Tutup
        </button>
        <span class="font-bold text-neutral-800">Pratinjau Struk 80 mm</span>
        <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold shadow-xs">
            Cetak
        </button>
    </div>

    <!-- Receipt 80mm Container (Figma Frame 173:2050, 302px width) -->
    <div class="receipt-paper w-full max-w-[302px] bg-white p-6 shadow-lg border border-neutral-300 leading-snug space-y-3.5">
        <!-- Header -->
        <div class="text-center space-y-0.5">
            <h1 class="text-base font-extrabold tracking-tight font-sans">REVPICTURES</h1>
            <p class="text-[10px] uppercase tracking-wider text-neutral-600">Rental Multimedia</p>
            <p class="text-[10px] text-neutral-600">Jl. Sei Belutu, Medan</p>
            <p class="font-bold text-xs pt-1">STRUK PEMBAYARAN</p>
        </div>

        <!-- Meta -->
        <div class="text-[11px] space-y-0.5">
            <p class="font-bold text-neutral-900">{{ $orderCode ?? '#RP-1056' }}</p>
            <p>20 Nov 2026 &bull; 10.04 WIB</p>
            <p>Kasir: Dina &bull; Booking Website</p>
        </div>

        <div class="border-t border-neutral-800"></div>

        <!-- Order Items -->
        <div class="space-y-1 text-[11px]">
            <p>Penyewa: <strong>Nabila Putri</strong></p>
            <p class="font-bold">Sony A6400 + kit 16&ndash;50 mm</p>
            <p class="text-neutral-600">Unit: CAM-A6400-01</p>
            <p class="text-[10px]">20 Nov 10:00 &ndash; 22 Nov 10:00 WIB</p>
            <p class="text-[10px]">Rp250.000 &times; 2 hari</p>
        </div>

        <!-- Calculations -->
        <div class="space-y-1 text-[11px] pt-1">
            <div class="flex justify-between">
                <span>Total sewa</span>
                <span class="font-bold">Rp500.000</span>
            </div>
            <div class="flex justify-between">
                <span>Tunai diterima</span>
                <span>Rp600.000</span>
            </div>
            <div class="flex justify-between">
                <span>Kembalian</span>
                <span>Rp100.000</span>
            </div>
            <div class="flex justify-between font-bold">
                <span>Sisa tagihan</span>
                <span>Rp0</span>
            </div>
        </div>

        <!-- Status Lunas -->
        <div class="text-center pt-2 pb-1">
            <span class="text-lg font-extrabold tracking-widest font-sans">LUNAS</span>
        </div>

        <!-- Terms & Footer -->
        <div class="text-center text-[10px] text-neutral-600 space-y-1 pt-2 border-t border-neutral-800">
            <p>Batas kembali: 22 Nov 2026, 10.00 WIB</p>
            <p>Denda/jam: 10% tarif sewa per 24 jam.</p>
            <p class="pt-1.5">Simpan struk ini sebagai bukti bayar.<br>Terima kasih telah menyewa.</p>
        </div>
    </div>

</body>
</html>
