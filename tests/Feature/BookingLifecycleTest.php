<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Kos;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;

    protected User $customer1;

    protected User $customer2;

    protected Kos $kos;

    protected Room $room1;

    protected Room $room2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Lifecycle',
            'email' => 'owner_lc_'.uniqid().'@example.com',
            'phone' => '0812'.rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->customer1 = User::create([
            'name' => 'Customer Satu',
            'email' => 'cust1_'.uniqid().'@example.com',
            'phone' => '0812'.rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->customer2 = User::create([
            'name' => 'Customer Dua',
            'email' => 'cust2_'.uniqid().'@example.com',
            'phone' => '0812'.rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->kos = Kos::create([
            'owner_id' => $this->owner->id,
            'title' => 'Kos Lifecycle Test',
            'slug' => 'kos-lc-'.uniqid(),
            'description' => 'Kos untuk testing lifecycle',
            'type' => 'Campur',
            'price' => 1500000,
            'city' => 'Bandung',
            'address' => 'Jl. Pengujian No. 2',
            'status' => 'active',
        ]);

        $this->room1 = Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => '101',
            'floor' => 1,
            'status' => 'available',
        ]);

        $this->room2 = Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => '102',
            'floor' => 1,
            'status' => 'available',
        ]);
    }

    public function test_customer_can_book_with_room_id(): void
    {
        $startDate = Carbon::tomorrow()->format('Y-m-d');
        $response = $this->actingAs($this->customer1)->post('/member/booking/'.$this->kos->slug, [
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => $startDate,
            'duration_months' => 1,
            'notes' => 'Tolong dibersihkan sebelum check in',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'status' => 'pending',
        ]);
    }

    public function test_double_booking_same_room_on_overlapping_dates_is_rejected(): void
    {
        $startDate = Carbon::tomorrow()->format('Y-m-d');

        // Booking 1 oleh customer 1
        $this->actingAs($this->customer1)->post('/member/booking/'.$this->kos->slug, [
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => $startDate,
            'duration_months' => 3,
        ]);

        // Customer 2 mencoba memesan kamar yang sama pada periode tsb
        $response2 = $this->actingAs($this->customer2)->post('/member/booking/'.$this->kos->slug, [
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Dua',
            'tenant_phone' => '081298765432',
            'tenant_email' => 'cust2@example.com',
            'start_date' => Carbon::tomorrow()->addMonth()->format('Y-m-d'),
            'duration_months' => 1,
        ]);

        $response2->assertSessionHasErrors(['room_id']);
    }

    public function test_owner_can_view_and_approve_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BKG-APPR-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1500000,
            'subtotal' => 1500000,
            'admin_fee' => 25000,
            'total_amount' => 1525000,
            'status' => 'pending',
        ]);

        // Owner views bookings
        $response = $this->actingAs($this->owner)->get(route('owner.bookings.index'));
        $response->assertStatus(200);
        $response->assertSee($booking->booking_code);

        // Owner approves
        $approveResponse = $this->actingAs($this->owner)->post(route('owner.bookings.approve', $booking->id));
        $approveResponse->assertRedirect();

        $freshBooking = $booking->fresh();
        $this->assertEquals('confirmed', $freshBooking->status);
        $this->assertNotNull($freshBooking->confirmed_at);
        $this->assertNotNull($freshBooking->expires_at);
    }

    public function test_owner_can_reject_booking_with_reason(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BKG-REJ-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1500000,
            'subtotal' => 1500000,
            'admin_fee' => 25000,
            'total_amount' => 1525000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->owner)->post(route('owner.bookings.reject', $booking->id), [
            'rejection_reason' => 'Kamar sedang direnovasi mendadak.',
        ]);

        $response->assertRedirect();
        $fresh = $booking->fresh();
        $this->assertEquals('rejected', $fresh->status);
        $this->assertEquals('Kamar sedang direnovasi mendadak.', $fresh->rejection_reason);
    }

    public function test_customer_can_pay_confirmed_booking(): void
    {
        $serverKey = 'test-midtrans-server-key-secret';
        config(['payment.midtrans.server_key' => $serverKey]);

        $booking = Booking::create([
            'booking_code' => 'BKG-PAY-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1500000,
            'subtotal' => 1500000,
            'admin_fee' => 25000,
            'total_amount' => 1525000,
            'status' => 'confirmed',
            'expires_at' => Carbon::now()->addHours(24),
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-'.uniqid(),
            'booking_id' => $booking->id,
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'amount' => 1500000,
            'admin_fee' => 25000,
            'tax' => 0,
            'total_amount' => 1525000,
            'due_date' => Carbon::tomorrow(),
            'status' => 'unpaid',
        ]);

        $statusCode = '200';
        $grossAmount = '1525000.00';
        $signatureKey = hash('sha512', $invoice->invoice_number.$statusCode.$grossAmount.$serverKey);

        $response = $this->postJson(route('payment.webhook'), [
            'order_id' => $invoice->invoice_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureKey,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'bank' => 'bca',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
        $this->assertEquals('active', $booking->fresh()->status);
        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('occupied', $this->room1->fresh()->status);
    }

    protected function createTestBookingAndInvoice(int $totalAmount = 1025000): array
    {
        $booking = Booking::create([
            'booking_code' => 'BKG-T-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => $totalAmount - 25000,
            'subtotal' => $totalAmount - 25000,
            'admin_fee' => 25000,
            'total_amount' => $totalAmount,
            'status' => 'confirmed',
            'expires_at' => Carbon::now()->addHours(24),
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-T-'.uniqid(),
            'booking_id' => $booking->id,
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'amount' => $totalAmount - 25000,
            'admin_fee' => 25000,
            'tax' => 0,
            'total_amount' => $totalAmount,
            'due_date' => Carbon::tomorrow(),
            'status' => 'unpaid',
        ]);

        return [$booking, $invoice];
    }

    public function test_webhook_rejects_when_gateway_not_configured(): void
    {
        config(['payment.midtrans.server_key' => '']);

        [, $invoice] = $this->createTestBookingAndInvoice(1025000);

        $response = $this->postJson(route('payment.webhook'), [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => '1025000.00',
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'message' => 'Payment gateway belum dikonfigurasi.']);
        $this->assertEquals('unpaid', $invoice->fresh()->status);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config(['payment.midtrans.server_key' => 'secret-key-xyz']);

        [, $invoice] = $this->createTestBookingAndInvoice(1025000);

        $response = $this->postJson(route('payment.webhook'), [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => '1025000.00',
            'signature_key' => 'forged_or_invalid_signature_hash',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'message' => 'Invalid signature key.']);
        $this->assertEquals('unpaid', $invoice->fresh()->status);
    }

    public function test_webhook_rejects_gross_amount_mismatch(): void
    {
        $serverKey = 'secret-key-xyz';
        config(['payment.midtrans.server_key' => $serverKey]);

        [, $invoice] = $this->createTestBookingAndInvoice(1025000);

        $underpaidAmount = '500000.00';
        $signatureKey = hash('sha512', $invoice->invoice_number.'200'.$underpaidAmount.$serverKey);

        $response = $this->postJson(route('payment.webhook'), [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => $underpaidAmount,
            'signature_key' => $signatureKey,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'message' => 'Nominal transaksi tidak sesuai dengan tagihan invoice.']);
        $this->assertEquals('unpaid', $invoice->fresh()->status);
    }

    public function test_webhook_duplicate_notification_is_idempotent(): void
    {
        $serverKey = 'secret-key-xyz';
        config(['payment.midtrans.server_key' => $serverKey]);

        $booking = Booking::create([
            'booking_code' => 'BKG-DUP-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room2->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1500000,
            'subtotal' => 1500000,
            'admin_fee' => 25000,
            'total_amount' => 1525000,
            'status' => 'confirmed',
            'expires_at' => Carbon::now()->addHours(24),
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-DUP-'.uniqid(),
            'booking_id' => $booking->id,
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'amount' => 1500000,
            'admin_fee' => 25000,
            'tax' => 0,
            'total_amount' => 1525000,
            'due_date' => Carbon::tomorrow(),
            'status' => 'unpaid',
        ]);

        $payload = [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => '1525000.00',
            'signature_key' => hash('sha512', $invoice->invoice_number.'200'.'1525000.00'.$serverKey),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'bank' => 'bca',
        ];

        // First notification
        $res1 = $this->postJson(route('payment.webhook'), $payload);
        $res1->assertStatus(200);
        $this->assertEquals('paid', $invoice->fresh()->status);
        $paymentCountBefore = $invoice->payments()->count();

        // Duplicate notification (webhook replay)
        $res2 = $this->postJson(route('payment.webhook'), $payload);
        $res2->assertStatus(200);
        $res2->assertJson(['status' => 'success']);
        // Ensure no duplicate payment rows created
        $this->assertEquals($paymentCountBefore, $invoice->payments()->count());
    }

    public function test_booking_auto_expires_when_deadline_passed(): void
    {
        $expiredBooking = Booking::create([
            'booking_code' => 'BKG-EXP-'.uniqid(),
            'customer_id' => $this->customer1->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room1->id,
            'tenant_name' => 'Customer Satu',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust1@example.com',
            'start_date' => Carbon::tomorrow(),
            'end_date' => Carbon::tomorrow()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1500000,
            'subtotal' => 1500000,
            'admin_fee' => 25000,
            'total_amount' => 1525000,
            'status' => 'confirmed',
            'expires_at' => Carbon::now()->subMinutes(10), // expired 10 minutes ago
        ]);

        $this->room1->update(['status' => 'booked']);

        Artisan::call('pusatkos:expire-bookings');

        $this->assertEquals('cancelled', $expiredBooking->fresh()->status);
        $this->assertEquals('available', $this->room1->fresh()->status);
    }
}
