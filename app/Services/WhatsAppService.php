<?php

namespace App\Services;

use App\Models\RentalOrder;

class WhatsAppService
{
    /**
     * Normalisasi nomor telepon Indonesia ke format internasional (62xxx) tanpa karakter non-digit.
     */
    public function formatPhoneNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Susun pesan WhatsApp berisi data diri penyewa dan rincian pesanan booking.
     */
    public function buildBookingMessage(RentalOrder $order): string
    {
        $order->loadMissing([
            'customerProfile',
            'rentals.items.product',
            'rentals.items.allocations.productUnit',
        ]);

        $profile = $order->customerProfile;
        $isB2B = $profile?->isB2B() ?? false;

        $customerName = $profile->full_name ?? $order->walkin_customer_name ?? '-';
        $customerPhone = $profile->phone_whatsapp ?? $order->walkin_customer_phone ?? '-';
        $customerNik = $profile->nik ?? '-';
        $customerIg = $profile->instagram_handle ?? $order->walkin_instagram ?? '-';
        $customerAddress = $profile->address ?? '-';

        $lines = [
            '*KONFIRMASI BOOKING SEWA — REVPICTURES*',
            'Halo Admin REVPICTURES, saya baru saja melakukan booking dengan rincian berikut:',
            '',
            '*KODE BOOKING:* '.$order->order_code,
            '*Channel:* '.strtoupper((string) ($order->channel ?? 'online')),
            '',
            '*DATA DIRI PENYEWA*',
            '• Nama: '.$customerName,
            '• No. WhatsApp: '.$customerPhone,
            '• NIK KTP: '.$customerNik,
            '• Instagram: '.$customerIg,
            '• Alamat: '.$customerAddress,
        ];

        if ($isB2B && $profile) {
            $lines[] = '• Tipe Penyewa: '.($profile->customer_type === 'production_house' ? 'Production House (B2B)' : 'Corporate / Agensi (B2B)');
            $lines[] = '• Instansi/PH: '.($profile->company_name ?? '-');
            $lines[] = '• Jabatan PIC: '.($profile->pic_position ?? '-');
            $lines[] = '• No. PO: '.($profile->corporate_po_number ?? '-');
        }

        $lines[] = '';
        $lines[] = '*RINCIAN PESANAN & JADWAL*';

        foreach ($order->rentals as $idx => $rental) {
            $startText = $rental->start_at ? $rental->start_at->format('d M Y, H:i').' WIB' : '-';
            $dueText = $rental->due_at ? $rental->due_at->format('d M Y, H:i').' WIB' : '-';

            $lines[] = sprintf('Sub-Rental #%d (%s)', $idx + 1, $rental->sub_booking_code);
            $lines[] = '• Ambil: '.$startText;
            $lines[] = '• Kembali: '.$dueText;

            foreach ($rental->items as $item) {
                $productName = $item->product->name ?? 'Peralatan Sewa';
                $unitCodes = $item->allocations
                    ->map(fn ($alloc) => $alloc->productUnit?->unit_code)
                    ->filter()
                    ->implode(', ');

                $itemLine = sprintf(
                    '  - %s (%dx) — Rp %s',
                    $productName,
                    (int) $item->quantity,
                    number_format((float) $item->line_total, 0, ',', '.')
                );

                if ($unitCodes !== '') {
                    $itemLine .= " [Unit: {$unitCodes}]";
                }

                $lines[] = $itemLine;
            }
        }

        $totalAmount = (float) $order->total_amount;
        $dpRequired = (float) ($order->dp_amount_required > 0 ? $order->dp_amount_required : round($totalAmount * 0.6));
        $dpPaid = (float) $order->dp_paid_amount;
        $balanceDue = (float) $order->balance_due;

        $lines[] = '';
        $lines[] = '*RINGKASAN BIAYA*';
        $lines[] = '• Total Sewa: Rp '.number_format($totalAmount, 0, ',', '.');
        $lines[] = '• Wajib DP (60%): Rp '.number_format($dpRequired, 0, ',', '.');
        $lines[] = '• Sudah Dibayar: Rp '.number_format($dpPaid, 0, ',', '.');
        $lines[] = '• Sisa Pelunasan: Rp '.number_format($balanceDue, 0, ',', '.');

        if (! empty($order->notes)) {
            $lines[] = '• Catatan: '.$order->notes;
        }

        $lines[] = '';
        $lines[] = 'Mohon konfirmasinya ya Admin. Terima kasih!';

        return implode("\n", $lines);
    }

    /**
     * Buat URL API WhatsApp (https://api.whatsapp.com/send) dengan pesan booking terisi otomatis.
     */
    public function getBookingWhatsAppUrl(RentalOrder $order, ?string $targetPhone = null): string
    {
        $storeNumber = $this->formatPhoneNumber($targetPhone ?? config('services.whatsapp.store_number', '6281374740686'));
        $apiUrl = rtrim((string) config('services.whatsapp.api_url', 'https://api.whatsapp.com/send'), '/');
        $message = $this->buildBookingMessage($order);

        return $apiUrl.'?'.http_build_query([
            'phone' => $storeNumber,
            'text' => $message,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Buat URL API WhatsApp untuk Admin menghubungi nomor WhatsApp pelanggan.
     */
    public function getCustomerContactWhatsAppUrl(RentalOrder $order): ?string
    {
        $order->loadMissing('customerProfile');
        $rawPhone = $order->customerProfile->phone_whatsapp ?? $order->walkin_customer_phone;
        $formattedPhone = $this->formatPhoneNumber($rawPhone);

        if ($formattedPhone === '') {
            return null;
        }

        $customerName = $order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'Pelanggan';
        $apiUrl = rtrim((string) config('services.whatsapp.api_url', 'https://api.whatsapp.com/send'), '/');

        $message = "Halo {$customerName}, kami dari Admin REVPICTURES ingin mengonfirmasi pesanan booking *{$order->order_code}*.";

        return $apiUrl.'?'.http_build_query([
            'phone' => $formattedPhone,
            'text' => $message,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
