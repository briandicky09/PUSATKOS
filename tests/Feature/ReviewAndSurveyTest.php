<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Kos;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReviewAndSurveyTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $customer;
    protected User $otherCustomer;
    protected Kos $kos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Review Test',
            'email' => 'owner_rev_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Reviewer',
            'email' => 'cust_rev_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Customer Stranger',
            'email' => 'stranger_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->kos = Kos::create([
            'owner_id' => $this->owner->id,
            'title' => 'Kos Review Test',
            'slug' => 'kos-rev-' . uniqid(),
            'description' => 'Test review and survey',
            'type' => 'Putra',
            'price' => 1000000,
            'city' => 'Semarang',
            'address' => 'Jl. Pengujian No. 3',
            'status' => 'active',
        ]);
    }

    public function test_customer_without_paid_booking_cannot_review(): void
    {
        $unpaidBooking = Booking::create([
            'booking_code' => 'BKG-UNP-' . uniqid(),
            'customer_id' => $this->otherCustomer->id,
            'kos_id' => $this->kos->id,
            'tenant_name' => 'Customer Stranger',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'stranger@example.com',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addMonth(),
            'duration_months' => 1,
            'kos_price' => 1000000,
            'subtotal' => 1000000,
            'admin_fee' => 25000,
            'total_amount' => 1025000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->otherCustomer)->post(route('member.review.store', $unpaidBooking->id), [
            'rating' => 5,
            'comment' => 'Kos sangat bagus tapi saya belum pernah bayar',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('reviews', [
            'user_id' => $this->otherCustomer->id,
            'kos_id' => $this->kos->id,
        ]);
    }

    public function test_customer_with_paid_booking_can_submit_verified_review(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BKG-VER-' . uniqid(),
            'customer_id' => $this->customer->id,
            'kos_id' => $this->kos->id,
            'tenant_name' => 'Customer Reviewer',
            'tenant_phone' => '081234567890',
            'tenant_email' => 'cust_rev@example.com',
            'start_date' => Carbon::now()->subMonths(2),
            'end_date' => Carbon::now()->subMonth(),
            'duration_months' => 1,
            'kos_price' => 1000000,
            'subtotal' => 1000000,
            'admin_fee' => 25000,
            'total_amount' => 1025000,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->customer)->post(route('member.review.store', $booking->id), [
            'rating' => 5,
            'comment' => 'Kamar bersih, ibu kos sangat ramah dan dekat kampus!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->customer->id,
            'kos_id' => $this->kos->id,
            'booking_id' => $booking->id,
            'rating' => 5,
        ]);

        $this->assertEquals(5.0, $this->kos->fresh()->rating);
        $this->assertEquals(1, $this->kos->fresh()->review_count);
    }

    public function test_customer_can_request_survey_schedule(): void
    {
        $surveyDate = Carbon::tomorrow()->format('Y-m-d');
        $response = $this->actingAs($this->customer)->post(route('member.survey.store', $this->kos->slug), [
            'survey_date' => $surveyDate,
            'survey_time' => '14:00',
            'survey_type' => 'offline',
            'notes' => 'Mau lihat kamar mandi dalamnya',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('surveys', [
            'customer_id' => $this->customer->id,
            'kos_id' => $this->kos->id,
            'survey_type' => 'offline',
            'status' => 'pending',
        ]);
    }

    public function test_chat_messaging_between_customer_and_owner(): void
    {
        // 1. Customer memulai chat ke kos milik owner
        $responseStart = $this->actingAs($this->customer)->get(route('member.chat.start', $this->kos->slug));
        $responseStart->assertRedirect();

        $conversation = Conversation::where('kos_id', $this->kos->id)
            ->where('customer_id', $this->customer->id)
            ->first();
        $this->assertNotNull($conversation);

        // 2. Customer mengirim pesan ke dalam percakapan
        $responseSend = $this->actingAs($this->customer)->post(route('member.chat.send', $conversation->id), [
            'message' => 'Halo pak apakah ada kamar kosong untuk bulan depan?',
        ]);

        $responseSend->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $this->customer->id,
            'message' => 'Halo pak apakah ada kamar kosong untuk bulan depan?',
        ]);

        // 3. Owner polling pesan baru
        $pollResponse = $this->actingAs($this->owner)->get(route('owner.chat.poll', $conversation->id));
        $pollResponse->assertStatus(200);
        $pollResponse->assertJsonStructure(['messages']);
    }
}
