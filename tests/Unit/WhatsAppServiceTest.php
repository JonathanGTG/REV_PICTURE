<?php

namespace Tests\Unit;

use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalOrder;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Tests\TestCase;

class WhatsAppServiceTest extends TestCase
{
    public function test_formats_indonesian_phone_numbers_to_international_format(): void
    {
        $service = new WhatsAppService;

        $this->assertSame('6281234567890', $service->formatPhoneNumber('0812-3456-7890'));
        $this->assertSame('6281374740686', $service->formatPhoneNumber('+62 813 7474 0686'));
        $this->assertSame('6285211223344', $service->formatPhoneNumber('85211223344'));
        $this->assertSame('', $service->formatPhoneNumber(''));
    }

    public function test_builds_booking_whatsapp_url_with_customer_data_and_order_details(): void
    {
        $service = new WhatsAppService;

        $profile = new CustomerProfile([
            'customer_type' => 'personal',
            'full_name' => 'Nabila Putri',
            'nik' => '1271012345678901',
            'phone_whatsapp' => '081234567890',
            'instagram_handle' => '@nabilaputri',
            'address' => 'Jl. Setia Budi No. 12, Medan',
        ]);

        $product = new Product([
            'name' => 'Sony A6400 + Kit 16-50mm',
        ]);

        $item = new RentalItem([
            'quantity' => 2,
            'line_total' => 500000,
        ]);
        $item->setRelation('product', $product);
        $item->setRelation('allocations', collect());

        $rental = new Rental([
            'sub_booking_code' => 'RP-20261218-TEST-A',
            'start_at' => Carbon::parse('2026-12-19 10:00:00', 'Asia/Jakarta'),
            'due_at' => Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'),
        ]);
        $rental->setRelation('items', collect([$item]));

        $order = new RentalOrder([
            'order_code' => 'RP-20261218-TEST',
            'channel' => 'online',
            'total_amount' => 500000,
            'dp_amount_required' => 300000,
            'dp_paid_amount' => 0,
            'balance_due' => 500000,
            'notes' => '[Pengambilan: Ambil di Tempat (Store)] Shoot wedding',
        ]);
        $order->setRelation('customerProfile', $profile);
        $order->setRelation('rentals', collect([$rental]));

        $message = $service->buildBookingMessage($order);
        $url = $service->getBookingWhatsAppUrl($order, '081374740686');

        $this->assertStringContainsString('RP-20261218-TEST', $message);
        $this->assertStringContainsString('Nabila Putri', $message);
        $this->assertStringContainsString('081234567890', $message);
        $this->assertStringContainsString('1271012345678901', $message);
        $this->assertStringContainsString('@nabilaputri', $message);
        $this->assertStringContainsString('Jl. Setia Budi No. 12, Medan', $message);
        $this->assertStringContainsString('Sony A6400 + Kit 16-50mm (2x)', $message);
        $this->assertStringContainsString('Rp 500.000', $message);

        $this->assertStringStartsWith('https://api.whatsapp.com/send?phone=6281374740686&text=', $url);
        $this->assertStringContainsString(rawurlencode('Nabila Putri'), $url);
        $this->assertStringContainsString(rawurlencode('RP-20261218-TEST'), $url);
    }
}
