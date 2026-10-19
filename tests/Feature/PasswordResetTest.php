<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Pengguna Reset Test',
            'email' => 'reset_test_'.uniqid().'@example.com',
            'phone' => '0812'.rand(10000000, 99999999),
            'password' => Hash::make('passwordLama123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_can_access_forgot_password_page(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertStatus(200);
        $response->assertSee('Lupa Kata Sandi');
        $response->assertSee(route('password.email'));
    }

    public function test_authenticated_user_cannot_access_forgot_password_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('password.request'));

        $response->assertRedirect(route('member.home'));
    }

    public function test_invalid_email_format_is_rejected(): void
    {
        $response = $this->post(route('password.email'), [
            'email' => 'bukan-sebuah-email',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_empty_email_is_rejected(): void
    {
        $response = $this->post(route('password.email'), [
            'email' => '',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_forgot_password_response_is_generic_and_does_not_leak_user_existence(): void
    {
        $expectedMessage = 'Jika alamat email Anda terdaftar di sistem kami, kami telah mengirimkan tautan untuk mengatur ulang kata sandi Anda. Silakan periksa kotak masuk atau folder spam Anda.';

        // 1. Uji email yang terdaftar
        $responseRegistered = $this->post(route('password.email'), [
            'email' => $this->user->email,
        ]);

        $responseRegistered->assertRedirect();
        $responseRegistered->assertSessionHas('success', $expectedMessage);
        $responseRegistered->assertSessionHasNoErrors();

        // 2. Uji email yang TIDAK terdaftar
        $responseUnregistered = $this->post(route('password.email'), [
            'email' => 'email_tidak_pernah_ada_'.uniqid().'@example.com',
        ]);

        $responseUnregistered->assertRedirect();
        // Respons identik dan tidak membocorkan ketiadaan akun
        $responseUnregistered->assertSessionHas('success', $expectedMessage);
        $responseUnregistered->assertSessionHasNoErrors();
    }

    public function test_password_reset_link_sends_notification_for_existing_user(): void
    {
        Notification::fake();

        $response = $this->post(route('password.email'), [
            'email' => $this->user->email,
        ]);

        $response->assertRedirect();
        Notification::assertSentTo($this->user, ResetPassword::class);
    }

    public function test_guest_can_access_reset_password_page_with_token(): void
    {
        $response = $this->get(route('password.reset', [
            'token' => 'sample-test-token-123',
            'email' => $this->user->email,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Atur Ulang Kata Sandi');
        $response->assertSee($this->user->email);
        $response->assertSee('sample-test-token-123');
        $response->assertSee(route('password.update'));
    }

    public function test_password_reset_flow_successfully_updates_password(): void
    {
        $token = Password::broker()->createToken($this->user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'passwordBaruRahasia123',
            'password_confirmation' => 'passwordBaruRahasia123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        // Verifikasi password baru ter-hash di database
        $freshUser = $this->user->fresh();
        $this->assertTrue(Hash::check('passwordBaruRahasia123', $freshUser->password));
        $this->assertFalse(Hash::check('passwordLama123', $freshUser->password));

        // Verifikasi pengguna dapat login dengan password baru
        $loginResponse = $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'passwordBaruRahasia123',
        ]);
        $loginResponse->assertRedirect();
        $this->assertAuthenticatedAs($freshUser);
    }

    public function test_password_reset_validates_password_confirmation(): void
    {
        $token = Password::broker()->createToken($this->user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'passwordBaru123',
            'password_confirmation' => 'passwordBeda456',
        ]);

        $response->assertSessionHasErrors('password');

        // Password tidak berubah
        $this->assertTrue(Hash::check('passwordLama123', $this->user->fresh()->password));
    }

    public function test_password_reset_validates_minimum_password_length(): void
    {
        $token = Password::broker()->createToken($this->user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertSessionHasErrors('password');

        // Password tidak berubah
        $this->assertTrue(Hash::check('passwordLama123', $this->user->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $response = $this->post(route('password.update'), [
            'token' => 'token-palsu-atau-salah',
            'email' => $this->user->email,
            'password' => 'passwordBaru123',
            'password_confirmation' => 'passwordBaru123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('passwordLama123', $this->user->fresh()->password));
    }

    public function test_already_used_token_cannot_be_reused(): void
    {
        $token = Password::broker()->createToken($this->user);

        // Penggunaan pertama berhasil
        $firstResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'passwordBaruPertama123',
            'password_confirmation' => 'passwordBaruPertama123',
        ]);
        $firstResponse->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('passwordBaruPertama123', $this->user->fresh()->password));

        // Penggunaan kedua dengan token yang sama harus ditolak
        $secondResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'passwordBaruKedua456',
            'password_confirmation' => 'passwordBaruKedua456',
        ]);

        $secondResponse->assertSessionHasErrors('email');
        // Password tetap bernilai dari penggunaan pertama, tidak berganti ke kedua
        $this->assertTrue(Hash::check('passwordBaruPertama123', $this->user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = Password::broker()->createToken($this->user);

        // Majukan waktu 65 menit (konfigurasi expire default Laravel = 60 menit)
        Carbon::setTestNow(Carbon::now()->addMinutes(65));

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'passwordKadaluarsa123',
            'password_confirmation' => 'passwordKadaluarsa123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('passwordLama123', $this->user->fresh()->password));

        Carbon::setTestNow(); // Reset time mock
    }
}
