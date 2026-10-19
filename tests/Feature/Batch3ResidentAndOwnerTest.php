<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Kos;
use App\Models\LeaseExtension;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Survey;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch3ResidentAndOwnerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $otherOwner;
    protected User $customer;
    protected User $otherCustomer;
    protected Kos $kos;
    protected Room $room;
    protected Booking $activeBooking;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->owner = User::create([
            'name' => 'Pemilik Kos Asli',
            'email' => 'owner_b3_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->otherOwner = User::create([
            'name' => 'Pemilik Kos Lain',
            'email' => 'other_owner_' . uniqid() . '@example.com',
            'phone' => '0813' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->customer = User::create([
            'name' => 'Penghuni Tetap',
            'email' => 'tenant_' . uniqid() . '@example.com',
            'phone' => '0814' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Pengguna Lain',
            'email' => 'other_cust_' . uniqid() . '@example.com',
            'phone' => '0815' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->kos = Kos::create([
            'owner_id' => $this->owner->id,
            'title' => 'Kos Melati Bahagia',
            'slug' => 'kos-melati-' . uniqid(),
            'description' => 'Kos pengujian Batch 3',
            'type' => 'Putri',
            'price' => 1000000,
            'city' => 'Surabaya',
            'address' => 'Jl. Mawar Melati No. 10',
            'status' => 'active',
        ]);

        $this->room = Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => '101',
            'room_name' => 'Kamar 101',
            'floor' => 1,
            'type' => 'Putri',
            'price' => 1000000,
            'status' => 'occupied',
        ]);

        $this->activeBooking = Booking::create([
            'booking_code' => 'BKG-ACT-' . uniqid(),
            'customer_id' => $this->customer->id,
            'kos_id' => $this->kos->id,
            'room_id' => $this->room->id,
            'tenant_name' => 'Penghuni Tetap',
            'tenant_phone' => '081412345678',
            'tenant_email' => 'tenant@example.com',
            'start_date' => Carbon::now()->subDays(10)->toDateString(),
            'end_date' => Carbon::now()->addDays(20)->toDateString(),
            'duration_months' => 1,
            'kos_price' => 1000000,
            'subtotal' => 1000000,
            'admin_fee' => 25000,
            'total_amount' => 1025000,
            'status' => 'active',
        ]);
    }

    /**
     * TEST: Ulasan dan Rating ditampilkan dengan benar pada detail kos.
     */
    public function test_kos_show_page_displays_reviews_properly(): void
    {
        \App\Models\Review::create([
            'kos_id' => $this->kos->id,
            'user_id' => $this->customer->id,
            'booking_id' => $this->activeBooking->id,
            'rating' => 5,
            'comment' => 'Kos sangat tenang dan bersih sekali.',
        ]);

        $response = $this->get(route('kos.show', $this->kos->slug));
        $response->assertStatus(200);
        $response->assertSee('Kos sangat tenang dan bersih sekali.');
        $response->assertSee('Penghuni Tetap');
    }

    /**
     * TEST: Pengaduan (Complaint) - Hanya penyewa aktif yang bisa membuat pengaduan.
     */
    public function test_resident_with_active_booking_can_lodge_complaint(): void
    {
        $response = $this->actingAs($this->customer)->post(route('member.complaint.store', $this->kos->slug), [
            'booking_id' => $this->activeBooking->id,
            'room_id' => $this->room->id,
            'title' => 'Keran Air Kamar Mandi Bocor',
            'description' => 'Keran air di wastafel menetes terus sejak kemarin malam.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'kos_id' => $this->kos->id,
            'customer_id' => $this->customer->id,
            'title' => 'Keran Air Kamar Mandi Bocor',
            'status' => 'submitted',
        ]);
    }

    public function test_user_without_active_booking_cannot_lodge_complaint(): void
    {
        $response = $this->actingAs($this->otherCustomer)->post(route('member.complaint.store', $this->kos->slug), [
            'title' => 'Komplain Liar',
            'description' => 'Saya bukan penyewa tapi mau komplain.',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('complaints', [
            'customer_id' => $this->otherCustomer->id,
            'title' => 'Komplain Liar',
        ]);
    }

    public function test_owner_can_view_and_update_complaint_status(): void
    {
        $complaint = Complaint::create([
            'kos_id' => $this->kos->id,
            'customer_id' => $this->customer->id,
            'booking_id' => $this->activeBooking->id,
            'room_id' => $this->room->id,
            'title' => 'AC Kurang Dingin',
            'description' => 'Perlu dibersihkan dan tambah freon.',
            'status' => 'submitted',
        ]);

        // Owner melihat daftar komplain
        $responseList = $this->actingAs($this->owner)->get(route('owner.complaints.index'));
        $responseList->assertStatus(200);
        $responseList->assertSee('AC Kurang Dingin');

        // Owner memperbarui status komplain
        $responseUpdate = $this->actingAs($this->owner)->post(route('owner.complaints.updateStatus', $complaint->id), [
            'status' => 'in_progress',
            'owner_notes' => 'Teknisi AC dijadwalkan datang besok.',
        ]);

        $responseUpdate->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'in_progress',
            'owner_notes' => 'Teknisi AC dijadwalkan datang besok.',
        ]);

        // Owner lain tidak bisa mengubah status komplain ini
        $responseForbidden = $this->actingAs($this->otherOwner)->post(route('owner.complaints.updateStatus', $complaint->id), [
            'status' => 'resolved',
        ]);
        $responseForbidden->assertStatus(403);
    }

    /**
     * TEST: Perpanjangan Sewa (Lease Extension).
     */
    public function test_resident_can_request_lease_extension_and_duplicate_pending_is_prevented(): void
    {
        // 1. Pengajuan pertama sukses
        $response1 = $this->actingAs($this->customer)->post(route('member.extension.store', $this->activeBooking->id), [
            'duration_months' => 2,
        ]);

        $response1->assertRedirect();
        $this->assertDatabaseHas('lease_extensions', [
            'booking_id' => $this->activeBooking->id,
            'customer_id' => $this->customer->id,
            'duration_months' => 2,
            'status' => 'pending',
        ]);

        // 2. Pengajuan kedua saat status masih pending harus ditolak untuk mencegah spam/duplikat
        $response2 = $this->actingAs($this->customer)->post(route('member.extension.store', $this->activeBooking->id), [
            'duration_months' => 1,
        ]);

        $response2->assertSessionHas('error');
    }

    public function test_owner_can_approve_lease_extension(): void
    {
        $extension = LeaseExtension::create([
            'booking_id' => $this->activeBooking->id,
            'customer_id' => $this->customer->id,
            'duration_months' => 1,
            'start_date' => $this->activeBooking->end_date,
            'end_date' => Carbon::parse($this->activeBooking->end_date)->addMonth()->toDateString(),
            'total_amount' => 1000000,
            'status' => 'pending',
        ]);

        $initialEndDate = $this->activeBooking->end_date;
        $initialDuration = $this->activeBooking->duration_months;

        $response = $this->actingAs($this->owner)->post(route('owner.extensions.approve', $extension->id));
        $response->assertRedirect();

        $this->assertDatabaseHas('lease_extensions', [
            'id' => $extension->id,
            'status' => 'approved',
        ]);

        $freshBooking = $this->activeBooking->fresh();
        $this->assertEquals($initialDuration + 1, $freshBooking->duration_months);
        $this->assertTrue(Carbon::parse($freshBooking->end_date)->isAfter(Carbon::parse($initialEndDate)));
    }

    public function test_other_owner_cannot_approve_or_reject_lease_extension(): void
    {
        $extension = LeaseExtension::create([
            'booking_id' => $this->activeBooking->id,
            'customer_id' => $this->customer->id,
            'duration_months' => 1,
            'start_date' => $this->activeBooking->end_date,
            'end_date' => Carbon::parse($this->activeBooking->end_date)->addMonth()->toDateString(),
            'total_amount' => 1000000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->otherOwner)->post(route('owner.extensions.approve', $extension->id));
        $response->assertStatus(403);

        $responseReject = $this->actingAs($this->otherOwner)->post(route('owner.extensions.reject', $extension->id));
        $responseReject->assertStatus(403);
    }

    /**
     * TEST: Pembayaran Manual & Keamanan Bukti Transfer (Private Disk).
     */
    public function test_manual_payment_proof_upload_and_protected_file_streaming(): void
    {
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-' . uniqid(),
            'booking_id' => $this->activeBooking->id,
            'customer_id' => $this->customer->id,
            'kos_id' => $this->kos->id,
            'amount' => 1000000,
            'admin_fee' => 25000,
            'tax' => 0,
            'total_amount' => 1025000,
            'due_date' => Carbon::tomorrow()->toDateString(),
            'status' => 'unpaid',
        ]);

        $file = UploadedFile::fake()->create('bukti_transfer.jpg', 100, 'image/jpeg');

        // Upload bukti pembayaran via member.payment.confirm
        $response = $this->actingAs($this->customer)->post(route('member.payment.confirm'), [
            'invoice_id' => $invoice->id,
            'payment_method' => 'manual_transfer',
            'payment_channel' => 'BCA',
            'amount' => 1025000,
            'payment_proof' => $file,
        ]);

        $response->assertRedirect();

        $payment = Payment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->payment_proof);
        $this->assertEquals('pending', $payment->status);

        // Bukti transfer disimpan di disk privat local
        Storage::disk('local')->assertExists($payment->payment_proof);

        // 1. Customer yang bersangkutan DAPAT mengakses bukti transfer miliknya
        $responseStreamCust = $this->actingAs($this->customer)->get(route('member.payment.proof', $payment->id));
        $responseStreamCust->assertStatus(200);

        // 2. Customer LAIN TIDAK DAPAT mengakses bukti transfer (403 Forbidden)
        $responseStreamOtherCust = $this->actingAs($this->otherCustomer)->get(route('member.payment.proof', $payment->id));
        $responseStreamOtherCust->assertStatus(403);

        // 3. Owner kos DAPAT mengakses bukti transfer dari konsol owner
        $responseStreamOwner = $this->actingAs($this->owner)->get(route('owner.payments.proof', $payment->id));
        $responseStreamOwner->assertStatus(200);

        // 4. Owner LAIN TIDAK DAPAT mengakses bukti transfer kos ini (403 Forbidden)
        $responseStreamOtherOwner = $this->actingAs($this->otherOwner)->get(route('owner.payments.proof', $payment->id));
        $responseStreamOtherOwner->assertStatus(403);

        // 5. Owner konfirmasi pelunasan pembayaran manual
        $responseConfirm = $this->actingAs($this->owner)->post(route('owner.payments.confirm', $payment->id));
        $responseConfirm->assertRedirect();

        $this->assertEquals('success', $payment->fresh()->status);
        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('active', $this->activeBooking->fresh()->status);
    }

    /**
     * TEST: Pemilik Kos Mengonfirmasi & Menolak Survei.
     */
    public function test_owner_can_approve_and_reject_survey(): void
    {
        $survey1 = Survey::create([
            'kos_id' => $this->kos->id,
            'customer_id' => $this->customer->id,
            'survey_date' => Carbon::tomorrow()->toDateString(),
            'survey_time' => '10:00',
            'survey_type' => 'offline',
            'status' => 'pending',
        ]);

        $survey2 = Survey::create([
            'kos_id' => $this->kos->id,
            'customer_id' => $this->customer->id,
            'survey_date' => Carbon::tomorrow()->addDay()->toDateString(),
            'survey_time' => '14:00',
            'survey_type' => 'online',
            'status' => 'pending',
        ]);

        // Owner setujui survey 1
        $responseApprove = $this->actingAs($this->owner)->post(route('owner.surveys.approve', $survey1->id));
        $responseApprove->assertRedirect();
        $this->assertEquals('approved', $survey1->fresh()->status);

        // Owner tolak survey 2 dengan alasan
        $responseReject = $this->actingAs($this->owner)->post(route('owner.surveys.reject', $survey2->id), [
            'rejection_reason' => 'Pemilik sedang di luar kota pada jam tersebut.',
        ]);
        $responseReject->assertRedirect();
        $this->assertEquals('rejected', $survey2->fresh()->status);
        $this->assertEquals('Pemilik sedang di luar kota pada jam tersebut.', $survey2->fresh()->rejection_reason);

        // Owner lain tidak berhak
        $responseOtherOwner = $this->actingAs($this->otherOwner)->post(route('owner.surveys.approve', $survey1->id));
        $responseOtherOwner->assertStatus(403);
    }

    /**
     * TEST: Sistem Notifikasi Dinamis & Tandai Sudah Dibaca.
     */
    public function test_notification_counter_and_mark_as_read(): void
    {
        // Kirim notifikasi database ke customer
        $this->customer->notify(new \App\Notifications\BookingCreatedNotification($this->activeBooking));

        $this->assertEquals(1, $this->customer->unreadNotifications()->count());

        $notif = $this->customer->unreadNotifications()->first();
        $this->assertNotNull($notif);

        // 1. Tandai satu notifikasi sebagai telah dibaca
        $responseMarkSingle = $this->actingAs($this->customer)->post(route('member.notifikasi.markRead', $notif->id));
        $responseMarkSingle->assertRedirect();
        $this->assertEquals(0, $this->customer->fresh()->unreadNotifications()->count());

        // Buat 2 notifikasi lagi
        $this->customer->notify(new \App\Notifications\BookingCreatedNotification($this->activeBooking));
        $this->customer->notify(new \App\Notifications\BookingCreatedNotification($this->activeBooking));
        $this->assertEquals(2, $this->customer->fresh()->unreadNotifications()->count());

        // 2. Tandai semua notifikasi telah dibaca
        $responseMarkAll = $this->actingAs($this->customer)->post(route('member.notifikasi.markAllRead'));
        $responseMarkAll->assertRedirect();
        $this->assertEquals(0, $this->customer->fresh()->unreadNotifications()->count());

        // 3. Pengguna lain tidak bisa menandai notifikasi milik customer ini
        $newNotif = $this->customer->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\Notifications\TestNotification',
            'data' => ['title' => 'Test', 'message' => 'Test notification'],
        ]);

        $this->actingAs($this->otherCustomer)->post(route('member.notifikasi.markRead', $newNotif->id));
        // Notifikasi customer tetap unread karena bukan miliknya
        $this->assertNull($newNotif->fresh()->read_at);
    }
}
