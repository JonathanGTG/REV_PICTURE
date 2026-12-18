<?php

namespace App\Services;

use App\Models\RentalOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    /**
     * Daftar seluruh channel pembayaran yang didukung beserta mapping ke kolom `payments.method`.
     *
     * @return array<string, array{
     *     code: string,
     *     label: string,
     *     subtitle: string,
     *     category: string,
     *     db_method: string,
     *     requires_proof: bool,
     *     midtrans_payment: string,
     *     bank_key?: string,
     *     va_prefix?: string
     * }>
     */
    public function getSupportedChannels(): array
    {
        return [
            'qris' => [
                'code' => 'qris',
                'label' => 'QRIS Instan',
                'subtitle' => 'Scan QR dari GoPay, OVO, DANA, ShopeePay, BCA/Mandiri/BRI/BNI Mobile',
                'category' => 'qris',
                'db_method' => 'qris',
                'requires_proof' => false,
                'midtrans_payment' => 'qris',
            ],
            'va_bca' => [
                'code' => 'va_bca',
                'label' => 'BCA Virtual Account',
                'subtitle' => 'Bayar via m-BCA, KlikBCA, atau ATM BCA (Otomatis)',
                'category' => 'va',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'bca_va',
                'va_prefix' => '80777',
            ],
            'va_mandiri' => [
                'code' => 'va_mandiri',
                'label' => 'Mandiri Virtual Account',
                'subtitle' => 'Bayar via Livin\' by Mandiri atau ATM Mandiri (Otomatis)',
                'category' => 'va',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'echannel',
                'va_prefix' => '88608',
            ],
            'va_bni' => [
                'code' => 'va_bni',
                'label' => 'BNI Virtual Account',
                'subtitle' => 'Bayar via BNI Mobile Banking atau ATM BNI (Otomatis)',
                'category' => 'va',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'bni_va',
                'va_prefix' => '82410',
            ],
            'va_bri' => [
                'code' => 'va_bri',
                'label' => 'BRI Virtual Account (BRIVA)',
                'subtitle' => 'Bayar via BRImo atau ATM BRI (Otomatis)',
                'category' => 'va',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'bri_va',
                'va_prefix' => '26215',
            ],
            'ewallet_gopay' => [
                'code' => 'ewallet_gopay',
                'label' => 'GoPay',
                'subtitle' => 'Pembayaran instan melalui aplikasi Gojek / GoPay',
                'category' => 'ewallet',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'gopay',
            ],
            'ewallet_ovo' => [
                'code' => 'ewallet_ovo',
                'label' => 'OVO',
                'subtitle' => 'Pembayaran instan melalui aplikasi OVO',
                'category' => 'ewallet',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'qris',
            ],
            'ewallet_dana' => [
                'code' => 'ewallet_dana',
                'label' => 'DANA',
                'subtitle' => 'Pembayaran instan melalui aplikasi DANA',
                'category' => 'ewallet',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'qris',
            ],
            'ewallet_shopeepay' => [
                'code' => 'ewallet_shopeepay',
                'label' => 'ShopeePay',
                'subtitle' => 'Pembayaran instan melalui aplikasi Shopee / ShopeePay',
                'category' => 'ewallet',
                'db_method' => 'payment_gateway',
                'requires_proof' => false,
                'midtrans_payment' => 'shopeepay',
            ],
            'transfer_bca' => [
                'code' => 'transfer_bca',
                'label' => 'Transfer Bank BCA (Manual)',
                'subtitle' => 'Transfer ke rekening BCA REVPICTURES & unggah bukti transfer',
                'category' => 'bank_transfer',
                'db_method' => 'transfer',
                'requires_proof' => true,
                'midtrans_payment' => 'bank_transfer',
                'bank_key' => 'bca',
            ],
            'transfer_mandiri' => [
                'code' => 'transfer_mandiri',
                'label' => 'Transfer Bank Mandiri (Manual)',
                'subtitle' => 'Transfer ke rekening Mandiri REVPICTURES & unggah bukti transfer',
                'category' => 'bank_transfer',
                'db_method' => 'transfer',
                'requires_proof' => true,
                'midtrans_payment' => 'bank_transfer',
                'bank_key' => 'mandiri',
            ],
            'transfer_bni' => [
                'code' => 'transfer_bni',
                'label' => 'Transfer Bank BNI (Manual)',
                'subtitle' => 'Transfer ke rekening BNI REVPICTURES & unggah bukti transfer',
                'category' => 'bank_transfer',
                'db_method' => 'transfer',
                'requires_proof' => true,
                'midtrans_payment' => 'bank_transfer',
                'bank_key' => 'bni',
            ],
            'transfer_bri' => [
                'code' => 'transfer_bri',
                'label' => 'Transfer Bank BRI (Manual)',
                'subtitle' => 'Transfer ke rekening BRI REVPICTURES & unggah bukti transfer',
                'category' => 'bank_transfer',
                'db_method' => 'transfer',
                'requires_proof' => true,
                'midtrans_payment' => 'bank_transfer',
                'bank_key' => 'bri',
            ],
        ];
    }

    /**
     * Cek apakah kredensial Midtrans Snap aktif di environment.
     */
    public function isMidtransConfigured(): bool
    {
        return ! empty(config('services.midtrans.server_key'))
            && ! empty(config('services.midtrans.client_key'));
    }

    /**
     * Buat nomor Virtual Account unik dan deterministik per order & bank.
     */
    public function generateVirtualAccountNumber(string $channel, RentalOrder $order): string
    {
        $channels = $this->getSupportedChannels();
        $prefix = $channels[$channel]['va_prefix'] ?? '80777';
        $numericSuffix = str_pad((string) ($order->id ?: abs(crc32($order->order_code))), 10, '0', STR_PAD_LEFT);

        return $prefix.substr($numericSuffix, -10);
    }

    /**
     * Buat payload EMVCo QRIS dinamis beserta nominal tagihan dan CRC16-CCITT.
     */
    public function generateQrisPayload(RentalOrder $order, float $amount): string
    {
        $merchantName = strtoupper((string) config('services.payment_accounts.qris_merchant', 'REVPICTURES MEDAN'));
        $nmid = (string) config('services.payment_accounts.qris_nmid', 'ID1020260918442');
        $amountStr = number_format($amount, 0, '.', '');

        $tlv = static function (string $id, string $value): string {
            return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
        };

        $merchantAccount = $tlv('00', 'ID.CO.QRIS.WWW')
            .$tlv('01', $nmid)
            .$tlv('02', 'UMI');

        $additionalData = $tlv('01', substr($order->order_code, 0, 25));

        $payloadWithoutCrc = $tlv('00', '01')
            .$tlv('01', '12')
            .$tlv('26', $merchantAccount)
            .$tlv('52', '7394')
            .$tlv('53', '360')
            .$tlv('54', $amountStr)
            .$tlv('58', 'ID')
            .$tlv('59', substr($merchantName, 0, 25))
            .$tlv('60', 'MEDAN')
            .$tlv('62', $additionalData)
            .'6304';

        return $payloadWithoutCrc.$this->calculateCrc16($payloadWithoutCrc);
    }

    /**
     * Hitung detail instruksi lengkap untuk setiap channel pembayaran pada tampilan detail order.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildChannelInstructions(RentalOrder $order, float $amount): array
    {
        $channels = $this->getSupportedChannels();
        $bankAccounts = config('services.payment_accounts', []);
        $qrisPayload = $this->generateQrisPayload($order, $amount);
        $instructions = [];

        foreach ($channels as $code => $meta) {
            $entry = $meta;
            $entry['amount'] = $amount;

            if ($meta['category'] === 'qris') {
                $entry['qris_payload'] = $qrisPayload;
                $entry['qris_merchant'] = $bankAccounts['qris_merchant'] ?? 'REVPICTURES MEDAN';
                $entry['qris_nmid'] = $bankAccounts['qris_nmid'] ?? 'ID1020260918442';
            } elseif ($meta['category'] === 'va') {
                $entry['va_number'] = $this->generateVirtualAccountNumber($code, $order);
            } elseif ($meta['category'] === 'bank_transfer') {
                $bankKey = $meta['bank_key'] ?? 'bca';
                $bankInfo = $bankAccounts[$bankKey] ?? ['bank' => strtoupper($bankKey), 'account_number' => '-', 'account_name' => 'REVPICTURES MEDAN'];
                $entry['bank_name'] = $bankInfo['bank'];
                $entry['account_number'] = $bankInfo['account_number'];
                $entry['account_name'] = $bankInfo['account_name'];
            } elseif ($meta['category'] === 'ewallet') {
                $entry['qris_payload'] = $qrisPayload;
            }

            $instructions[$code] = $entry;
        }

        return $instructions;
    }

    /**
     * Buat transaksi Midtrans Snap jika kredensial Midtrans dikonfigurasi.
     *
     * @return array{token: string, redirect_url: string, midtrans_order_id: string}|null
     */
    public function createMidtransSnapTransaction(RentalOrder $order, float $amount, string $channel): ?array
    {
        if (! $this->isMidtransConfigured()) {
            return null;
        }

        $channels = $this->getSupportedChannels();
        $channelMeta = $channels[$channel] ?? null;
        if (! $channelMeta) {
            return null;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        $isProduction = (bool) config('services.midtrans.is_production', false);
        $baseUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $midtransOrderId = $order->order_code.'-DP-'.time();
        $customerName = $order->customerProfile->full_name ?? $order->walkin_customer_name ?? 'Pelanggan REVPICTURES';
        $customerPhone = $order->customerProfile->phone_whatsapp ?? $order->walkin_customer_phone ?? '081374740686';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($baseUrl, [
                    'transaction_details' => [
                        'order_id' => $midtransOrderId,
                        'gross_amount' => (int) round($amount),
                    ],
                    'enabled_payments' => [$channelMeta['midtrans_payment']],
                    'customer_details' => [
                        'first_name' => $customerName,
                        'phone' => $customerPhone,
                    ],
                    'callbacks' => [
                        'finish' => route('orders.show', $order->order_code),
                    ],
                ]);

            if ($response->successful() && $response->json('token')) {
                return [
                    'token' => (string) $response->json('token'),
                    'redirect_url' => (string) $response->json('redirect_url'),
                    'midtrans_order_id' => $midtransOrderId,
                ];
            }

            Log::warning('Midtrans Snap API error', [
                'order_code' => $order->order_code,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap exception', [
                'order_code' => $order->order_code,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Verifikasi signature webhook Midtrans: SHA512(order_id + status_code + gross_amount + ServerKey).
     */
    public function verifyMidtransSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Hitung checksum CRC16-CCITT (False) untuk standar EMVCo QRIS.
     */
    protected function calculateCrc16(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
