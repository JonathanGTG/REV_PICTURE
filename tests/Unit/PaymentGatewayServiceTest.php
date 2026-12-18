<?php

namespace Tests\Unit;

use App\Models\RentalOrder;
use App\Services\PaymentGatewayService;
use Tests\TestCase;

class PaymentGatewayServiceTest extends TestCase
{
    public function test_supports_qris_virtual_accounts_ewallets_and_manual_bank_transfers(): void
    {
        $service = new PaymentGatewayService;
        $channels = $service->getSupportedChannels();

        $this->assertArrayHasKey('qris', $channels);
        $this->assertArrayHasKey('va_bca', $channels);
        $this->assertArrayHasKey('va_mandiri', $channels);
        $this->assertArrayHasKey('va_bni', $channels);
        $this->assertArrayHasKey('va_bri', $channels);
        $this->assertArrayHasKey('ewallet_gopay', $channels);
        $this->assertArrayHasKey('ewallet_ovo', $channels);
        $this->assertArrayHasKey('ewallet_dana', $channels);
        $this->assertArrayHasKey('ewallet_shopeepay', $channels);
        $this->assertArrayHasKey('transfer_bca', $channels);
        $this->assertArrayHasKey('transfer_mandiri', $channels);
        $this->assertArrayHasKey('transfer_bni', $channels);
        $this->assertArrayHasKey('transfer_bri', $channels);

        // Pastikan seluruh db_method sesuai constraint CHECK payments.method
        $allowedDbMethods = ['cash', 'transfer', 'qris', 'payment_gateway'];
        foreach ($channels as $ch) {
            $this->assertContains($ch['db_method'], $allowedDbMethods);
        }
    }

    public function test_generates_deterministic_virtual_account_and_valid_qris_payload(): void
    {
        $service = new PaymentGatewayService;
        $order = new RentalOrder([
            'order_code' => 'RP-20261218-PAY',
        ]);
        $order->id = 42;

        $bcaVa = $service->generateVirtualAccountNumber('va_bca', $order);
        $mandiriVa = $service->generateVirtualAccountNumber('va_mandiri', $order);
        $qrisPayload = $service->generateQrisPayload($order, 300000);

        $this->assertSame('807770000000042', $bcaVa);
        $this->assertSame('886080000000042', $mandiriVa);

        // Validasi format dasar EMVCo QRIS + tag nominal 54 + CRC 6304XXXX
        $this->assertStringStartsWith('000201010212', $qrisPayload);
        $this->assertStringContainsString('ID.CO.QRIS.WWW', $qrisPayload);
        $this->assertStringContainsString('5406300000', $qrisPayload);
        $this->assertMatchesRegularExpression('/6304[0-9A-F]{4}$/', $qrisPayload);
    }

    public function test_verifies_midtrans_webhook_signature(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TESTKEY']);
        $service = new PaymentGatewayService;

        $orderId = 'RP-20261218-PAY-DP-1';
        $statusCode = '200';
        $grossAmount = '300000.00';
        $validSig = hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-TESTKEY');

        $this->assertTrue($service->verifyMidtransSignature($orderId, $statusCode, $grossAmount, $validSig));
        $this->assertFalse($service->verifyMidtransSignature($orderId, $statusCode, $grossAmount, 'invalid-signature'));
    }
}
