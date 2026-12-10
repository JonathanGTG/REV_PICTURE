<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Serah Terima Alat A4 - {{ $orderCode ?? '#RP-1056' }} - REVPICTURES</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Space Grotesk"', 'sans-serif'],
                        heading: ['"Space Grotesk"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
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
            .a4-paper {
                box-shadow: none !important;
                border: none !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
        }
        body {
            font-family: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .font-heading {
            font-family: 'Space Grotesk', sans-serif;
        }
    </style>
</head>
<body class="bg-neutral-200 min-h-screen text-neutral-900 font-sans text-xs antialiased p-4 sm:p-8 flex flex-col items-center">

    <!-- Screen Toolbar (Hidden on print) -->
    <div class="no-print w-full max-w-[794px] mb-4 bg-white rounded-xl shadow-sm border border-neutral-300 p-3 flex items-center justify-between gap-3 text-xs">
        <button onclick="window.close()" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 font-medium">
            &larr; Tutup
        </button>
        <span class="font-bold text-neutral-800">Pratinjau Packing Slip A4 (Surat Serah Terima Alat)</span>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold shadow-xs">
                Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- A4 Paper Container (Figma Frame 173:2074, 794px width) -->
    <div class="a4-paper w-full max-w-[794px] bg-white p-8 sm:p-12 shadow-lg border border-neutral-300 space-y-6">
        
        <!-- Header (2 Columns) -->
        <div class="flex items-start justify-between pb-4 border-b border-neutral-800">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight font-heading text-neutral-950">REVPICTURES</h1>
                <p class="text-xs text-neutral-600 mt-0.5">Rental Multimedia</p>
                <p class="text-xs text-neutral-500">Jl. Sei Belutu, Medan</p>
            </div>
            <div class="text-right">
                <h2 class="text-base font-extrabold font-heading tracking-tight text-neutral-950">SURAT SERAH TERIMA ALAT</h2>
                <p class="text-xs font-semibold text-neutral-800 mt-0.5">#SJ-1056 / {{ $orderCode ?? '#RP-1056' }}</p>
                <p class="text-[11px] text-neutral-500 mt-0.5">DRAF &bull; Tanda tangan belum lengkap</p>
            </div>
        </div>

        <!-- Party Info (Penyewa & Petugas) -->
        <div class="grid grid-cols-2 gap-8">
            <div class="space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">PENYEWA</span>
                <p class="text-base font-bold text-neutral-950">Nabila Putri</p>
                <p class="text-xs text-neutral-600">WhatsApp: 0812 &bull;&bull;&bull;&bull; 4820</p>
            </div>
            <div class="space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">PETUGAS TOKO</span>
                <p class="text-base font-bold text-neutral-950">Dina / Kasir</p>
                <p class="text-xs text-neutral-600">Lokasi: Jl. Sei Belutu, Medan</p>
            </div>
        </div>

        <!-- Schedule Box -->
        <div class="bg-neutral-50 rounded-lg p-4 border border-neutral-200 grid grid-cols-2 gap-4">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">JADWAL AMBIL</span>
                <p class="text-xs font-bold text-neutral-950 mt-0.5">20 November 2026 &bull; 10.00 WIB</p>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">BATAS KEMBALI</span>
                <p class="text-xs font-bold text-neutral-950 mt-0.5">22 November 2026 &bull; 10.00 WIB</p>
            </div>
        </div>

        <!-- Table: Unit & Initial Condition -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700">DAFTAR UNIT &amp; KONDISI AWAL</h3>
            <div class="border border-neutral-200 rounded-lg overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-neutral-100 text-[11px] font-bold text-neutral-700 border-b border-neutral-200">
                        <tr>
                            <th class="py-2.5 px-3 w-12">No.</th>
                            <th class="py-2.5 px-3">Peralatan</th>
                            <th class="py-2.5 px-3">Kode unit</th>
                            <th class="py-2.5 px-3 w-16">Jml</th>
                            <th class="py-2.5 px-3">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        <tr>
                            <td class="py-3 px-3 font-semibold text-neutral-500 align-top">01</td>
                            <td class="py-3 px-3 font-bold text-neutral-900 align-top">
                                Sony A6400<br>
                                <span class="font-normal text-neutral-500">+ kit 16&ndash;50 mm</span>
                            </td>
                            <td class="py-3 px-3 font-mono font-bold text-neutral-800 align-top">CAM-A6400-01</td>
                            <td class="py-3 px-3 font-semibold text-neutral-700 align-top">1</td>
                            <td class="py-3 px-3 align-top">
                                <span class="font-semibold text-neutral-900">Baik</span><br>
                                <span class="text-[11px] text-neutral-500">Uji fungsi lulus</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Package Accessories Checklist -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700">KELENGKAPAN PAKET</h3>
            <div class="grid grid-cols-2 gap-2 text-xs text-neutral-800">
                <div class="flex items-center gap-2">
                    <span class="text-neutral-900 font-bold">&check;</span>
                    <span>Lensa kit 16&ndash;50 mm terpasang</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-neutral-900 font-bold">&check;</span>
                    <span>Baterai NP-FW50 &bull; 1 buah</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-neutral-900 font-bold">&check;</span>
                    <span>Tutup lensa &bull; 1 buah</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-neutral-900 font-bold">&check;</span>
                    <span>Tas kamera &bull; 1 buah</span>
                </div>
            </div>
        </div>

        <!-- Collateral Documents (Brankas) -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700">JAMINAN DOKUMEN</h3>
            <div class="bg-neutral-50 rounded-lg p-3.5 border border-neutral-200 text-xs text-neutral-800 space-y-1">
                <p class="font-semibold">4 dokumen fisik asli atas nama NABILA PUTRI: KTP, SIM A, STNK, Paspor.</p>
                <p class="text-[11px] text-neutral-500">Amplop VLT-0056 &bull; Loker B-03. Nomor identitas tidak dicetak demi privasi.</p>
            </div>
        </div>

        <!-- Terms of Inspection -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700">PERNYATAAN PEMERIKSAAN</h3>
            <p class="text-[11px] text-neutral-600 leading-relaxed">
                Penyewa dan petugas memeriksa kode unit, fungsi alat, serta kelengkapan sesuai daftar. Setiap perbedaan kondisi dicatat sebelum penyerahan.
            </p>
            <p class="text-[11px] text-neutral-600 leading-relaxed">
                Foto pelanggan memegang unit wajib dilengkapi di toko sesuai Pasal 1.2. Denda keterlambatan: 10% dari tarif sewa per 24 jam untuk setiap jam telat.
            </p>
            <div class="pt-2 space-y-2 text-[11px] text-neutral-700">
                <p>Catatan kondisi / waktu serah aktual: ____________________________________________________</p>
                <p>__________________________________________________________________________________</p>
            </div>
        </div>

        <!-- Signatures (2 Cols) -->
        <div class="grid grid-cols-2 gap-12 pt-6">
            <div class="space-y-12">
                <p class="text-xs font-bold text-neutral-900">Penyewa</p>
                <div class="border-b border-neutral-400 w-48"></div>
                <div class="space-y-1 text-xs">
                    <p class="font-bold text-neutral-950">Nabila Putri</p>
                    <p class="text-neutral-500 text-[11px]">Tanggal: _______________</p>
                </div>
            </div>
            <div class="space-y-12">
                <p class="text-xs font-bold text-neutral-900">Petugas toko</p>
                <div class="border-b border-neutral-400 w-48"></div>
                <div class="space-y-1 text-xs">
                    <p class="font-bold text-neutral-950">Dina / Kasir</p>
                    <p class="text-neutral-500 text-[11px]">Tanggal: _______________</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="pt-6 border-t border-neutral-800 text-[10px] text-neutral-500 flex items-center justify-between">
            <p>Draf ini menjadi serah terima sah setelah pemeriksaan, foto, dan tanda tangan lengkap.</p>
            <p class="font-semibold text-neutral-700">Pembayaran: LUNAS Rp500.000 &bull; Struk terpisah #RP-1056 &bull; 1 / 1</p>
        </div>

    </div>

</body>
</html>
