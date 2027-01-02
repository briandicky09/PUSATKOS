<?php

namespace Tests\Unit;

use App\Services\BookingService;
use App\Services\PaymentGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentGatewayService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PaymentGatewayService(new BookingService());
    }

    public function test_is_configured_rejects_empty_and_placeholder_keys(): void
    {
        config(['payment.midtrans.server_key' => '']);
        $this->assertFalse($this->service->isConfigured());

        config(['payment.midtrans.server_key' => 'your-midtrans-server-key']);
        $this->assertFalse($this->service->isConfigured());

        config(['payment.midtrans.server_key' => 'SB-Mid-server-real-key']);
        $this->assertTrue($this->service->isConfigured());
    }

    public function test_verify_midtrans_signature_accepts_valid_sha512(): void
    {
        config(['payment.midtrans.server_key' => 'SB-Mid-server-test']);
        $expected = hash('sha512', 'INV-0012001500000.00SB-Mid-server-test');

        $this->assertTrue($this->service->verifyMidtransSignature([
            'order_id' => 'INV-001',
            'status_code' => '200',
            'gross_amount' => '1500000.00',
            'signature_key' => $expected,
        ]));
    }

    public function test_verify_midtrans_signature_rejects_invalid_and_non_string_inputs(): void
    {
        config(['payment.midtrans.server_key' => 'SB-Mid-server-test']);

        $this->assertFalse($this->service->verifyMidtransSignature([
            'order_id' => 'INV-001',
            'status_code' => '200',
            'gross_amount' => '1500000.00',
            'signature_key' => 'invalid-signature',
        ]));

        $this->assertFalse($this->service->verifyMidtransSignature([
            'order_id' => ['INV-001'],
            'signature_key' => ['bad'],
        ]));

        $this->assertFalse($this->service->verifyMidtransSignature([
            'order_id' => 'INV-001',
            'signature_key' => '',
        ]));

        config(['payment.midtrans.server_key' => '']);
        $this->assertFalse($this->service->verifyMidtransSignature([
            'order_id' => 'INV-001',
            'signature_key' => hash('sha512', 'INV-001'),
        ]));
    }

    public function test_handle_notification_rejects_missing_order_id(): void
    {
        $result = $this->service->handleNotification([]);

        $this->assertSame('error', $result['status']);
        $this->assertSame('Order ID tidak ditemukan.', $result['message']);
    }

    public function test_handle_notification_returns_error_for_unknown_invoice(): void
    {
        config(['payment.midtrans.server_key' => 'SB-Mid-server-test']);

        $result = $this->service->handleNotification([
            'order_id' => 'INV-DOES-NOT-EXIST',
        ]);

        $this->assertSame('error', $result['status']);
        $this->assertSame('Invoice tidak ditemukan.', $result['message']);
    }
}
