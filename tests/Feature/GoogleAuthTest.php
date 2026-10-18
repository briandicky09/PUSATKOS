<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Helper untuk membuat mock SocialiteUser.
     */
    protected function mockGoogleUser(
        string $id = 'google-uid-12345',
        ?string $email = 'google.user@example.com',
        string $name = 'Google User',
        ?string $avatar = 'https://lh3.googleusercontent.com/avatar.jpg',
        bool $emailVerified = true
    ): SocialiteUser {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getName')->andReturn($name);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getAvatar')->andReturn($avatar);
        $socialiteUser->user = [
            'email_verified' => $emailVerified,
        ];

        return $socialiteUser;
    }

    /**
     * Test 1: Tombol Google muncul di halaman login pencari dan register pencari, tapi tidak di pemilik kos.
     */
    public function test_01_google_buttons_exist_on_login_and_register_pages(): void
    {
        // Login pencari kos: ada Google
        $loginRes = $this->get(route('login', ['role' => 'pencari']));
        $loginRes->assertStatus(200);
        $loginRes->assertSee('Masuk dengan Google');
        $loginRes->assertSee(route('auth.google'));

        // Login pemilik kos: TIDAK ada Google
        $loginOwnerRes = $this->get(route('login', ['role' => 'pemilik']));
        $loginOwnerRes->assertStatus(200);
        $loginOwnerRes->assertDontSee('Masuk dengan Google');

        // Register pencari kos (default): ada Google
        $registerRes = $this->get(route('register', ['role' => 'member']));
        $registerRes->assertStatus(200);
        $registerRes->assertSee('Daftar dengan Google');
        $registerRes->assertSee('btn-google-register');

        // Register pemilik kos: TIDAK ada Google
        $registerOwnerRes = $this->get(route('register', ['role' => 'owner']));
        $registerOwnerRes->assertStatus(200);
        $registerOwnerRes->assertDontSee('Daftar dengan Google');

        // Modal pemilihan peran mengambang tersedia di halaman publik
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('modalLoginRole');
        $homeRes->assertSee('Pencari Kos');
        $homeRes->assertSee('Pemilik Kos');
    }

    /**
     * Test 2: Route /auth/google mengarahkan ke layanan Google OAuth.
     */
    public function test_02_redirect_to_google_works(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);

        $response = $this->get(route('auth.google'));
        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    /**
     * Test 3: Registrasi pengguna baru melalui Google OAuth berhasil dengan default role customer.
     */
    public function test_03_new_user_registration_via_google_defaults_to_customer(): void
    {
        $mockUser = $this->mockGoogleUser(
            id: 'google-new-1001',
            email: 'newuser@example.com',
            name: 'New Google User'
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('member.home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('google-new-1001', $user->google_id);
        $this->assertEquals('customer', $user->role);
        $this->assertNull($user->password);
        $this->assertNull($user->phone);
        $this->assertNotNull($user->email_verified_at);
    }

    /**
     * Test 4: Registrasi pemilik kos melalui Google OAuth ditolak.
     */
    public function test_04_new_user_registration_with_owner_role_is_rejected(): void
    {
        $mockUser = $this->mockGoogleUser(
            id: 'google-new-owner-1002',
            email: 'newowner@example.com',
            name: 'New Google Owner'
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->withSession(['oauth_registration_role' => 'owner'])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('register', ['role' => 'owner']));
        $response->assertSessionHas('error');
        $this->assertGuest();

        $this->assertNull(User::where('email', 'newowner@example.com')->first());
    }

    /**
     * Test 5: Pengguna lama dengan google_id langsung login tanpa mengubah data atau role.
     */
    public function test_05_existing_google_user_login(): void
    {
        $existing = User::create([
            'name' => 'Existing Google Owner',
            'email' => 'existingowner@example.com',
            'google_id' => 'google-existing-5555',
            'role' => 'owner',
            'phone' => '081299998888',
            'password' => Hash::make('password123'),
        ]);

        $mockUser = $this->mockGoogleUser(
            id: 'google-existing-5555',
            email: 'existingowner@example.com',
            name: 'Existing Google Owner'
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($existing);

        // Pastikan role dan password tidak berubah
        $fresh = $existing->fresh();
        $this->assertEquals('owner', $fresh->role);
        $this->assertTrue(Hash::check('password123', $fresh->password));
    }

    /**
     * Test 6: Account linking akun password lama yang sama emailnya tanpa mengubah password atau role.
     */
    public function test_06_account_linking_existing_password_user(): void
    {
        $existing = User::create([
            'name' => 'Existing Customer',
            'email' => 'existingcustomer@example.com',
            'google_id' => null,
            'role' => 'customer',
            'phone' => '081277776666',
            'password' => Hash::make('my-secret-password'),
        ]);

        $mockUser = $this->mockGoogleUser(
            id: 'google-link-8888',
            email: 'existingcustomer@example.com',
            name: 'Existing Customer'
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('member.home'));
        $this->assertAuthenticatedAs($existing);

        $fresh = $existing->fresh();
        $this->assertEquals('google-link-8888', $fresh->google_id);
        $this->assertEquals('customer', $fresh->role);
        $this->assertTrue(Hash::check('my-secret-password', $fresh->password));
    }

    /**
     * Test 7: Pembatalan otentikasi oleh user (parameter error).
     */
    public function test_07_oauth_cancelled_by_user_handled_gracefully(): void
    {
        $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Test 8: InvalidStateException dari Socialite ditangani dengan ramah.
     */
    public function test_08_invalid_state_handled_gracefully(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException());

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Sesi autentikasi telah kedaluwarsa. Silakan coba login kembali.');
        $this->assertGuest();
    }

    /**
     * Test 9: Email Google belum diverifikasi ditolak dengan aman.
     */
    public function test_09_unverified_google_email_rejected(): void
    {
        $mockUser = $this->mockGoogleUser(
            id: 'google-unverified-999',
            email: 'unverified@example.com',
            name: 'Unverified User',
            emailVerified: false
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Email Google Anda belum diverifikasi oleh Google.');
        $this->assertGuest();

        $this->assertNull(User::where('email', 'unverified@example.com')->first());
    }

    /**
     * Test 10: Akun Google tanpa email ditolak dengan aman.
     */
    public function test_10_missing_email_rejected(): void
    {
        $mockUser = $this->mockGoogleUser(
            id: 'google-noemail-000',
            email: null,
            name: 'No Email User'
        );

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($mockUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Akun Google Anda tidak menyediakan alamat email yang valid.');
        $this->assertGuest();
    }
}
