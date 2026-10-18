<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnsureMemberPrefixTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer;
    protected User $owner;
    protected Kos $kos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::firstOrCreate(
            ['email' => 'owner_prefix_test@example.com'],
            [
                'name' => 'Owner Prefix',
                'phone' => '081299990001',
                'password' => Hash::make('password123'),
                'role' => 'owner',
                'email_verified_at' => now(),
            ]
        );

        $this->customer = User::firstOrCreate(
            ['email' => 'member_prefix_test@example.com'],
            [
                'name' => 'Member Prefix',
                'phone' => '081299990002',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        $this->kos = Kos::firstOrCreate(
            ['slug' => 'kos-testing-prefix'],
            [
                'owner_id' => $this->owner->id,
                'title' => 'Kos Testing Prefix',
                'description' => 'Deskripsi kos untuk pengujian prefix member.',
                'price' => 1000000,
                'type' => 'Campur',
                'city' => 'Surabaya',
                'address' => 'Jl. Uji Prefix No. 123',
                'thumbnail' => 'assets/img/kos/1.png',
                'status' => 'active',
            ]
        );
    }

    /**
     * Test 1: Member mengakses '/' otomatis dialihkan ke '/member'.
     */
    public function test_member_mengakses_root_dialihkan_ke_member_prefix(): void
    {
        $response = $this->actingAs($this->customer)->get('/');
        $response->assertRedirect(url('/member'));
    }

    /**
     * Test 2: Member mengakses '/kos' dialihkan ke '/member/kos'.
     */
    public function test_member_mengakses_kos_index_dialihkan_ke_member_kos(): void
    {
        $response = $this->actingAs($this->customer)->get('/kos');
        $response->assertRedirect(url('/member/kos'));
    }

    /**
     * Test 3: Member mengakses '/kos?city=Surabaya' query string dipertahankan.
     */
    public function test_member_mengakses_kos_dengan_query_string_tetap_terbawa(): void
    {
        $response = $this->actingAs($this->customer)->get('/kos?city=Surabaya&type=Campur');
        $response->assertRedirect(url('/member/kos?city=Surabaya&type=Campur'));
    }

    /**
     * Test 4: Member mengakses '/kos/{slug}' dialihkan ke '/member/kos/{slug}'.
     */
    public function test_member_mengakses_detail_kos_dialihkan_ke_member_kos_slug(): void
    {
        $response = $this->actingAs($this->customer)->get('/kos/' . $this->kos->slug);
        $response->assertRedirect(url('/member/kos/' . $this->kos->slug));
    }

    /**
     * Test 5: Member mengakses '/promo' dialihkan ke '/member/promo'.
     */
    public function test_member_mengakses_promo_dialihkan_ke_member_promo(): void
    {
        $response = $this->actingAs($this->customer)->get('/promo');
        $response->assertRedirect(url('/member/promo'));
    }

    /**
     * Test 6: Member mengakses '/tentang' dialihkan ke '/member/tentang'.
     */
    public function test_member_mengakses_tentang_dialihkan_ke_member_tentang(): void
    {
        $response = $this->actingAs($this->customer)->get('/tentang');
        $response->assertRedirect(url('/member/tentang'));
    }

    /**
     * Test 7: Member mengakses '/kontak' dialihkan ke '/member/kontak'.
     */
    public function test_member_mengakses_kontak_dialihkan_ke_member_kontak(): void
    {
        $response = $this->actingAs($this->customer)->get('/kontak');
        $response->assertRedirect(url('/member/kontak'));
    }

    /**
     * Test 8: Member mengakses '/artikel' dialihkan ke '/member/artikel'.
     */
    public function test_member_mengakses_artikel_dialihkan_ke_member_artikel(): void
    {
        $response = $this->actingAs($this->customer)->get('/artikel');
        $response->assertRedirect(url('/member/artikel'));
    }

    /**
     * Test 9: Member mengakses '/search?keyword=melati' dialihkan ke '/member/kos?keyword=melati'.
     */
    public function test_member_mengakses_search_dialihkan_ke_member_kos(): void
    {
        $response = $this->actingAs($this->customer)->get('/search?keyword=melati');
        $response->assertRedirect(url('/member/kos?keyword=melati'));
    }

    /**
     * Test 10: Member mengakses halaman di bawah prefix '/member' mendapat response 200 OK tanpa redirect loop.
     */
    public function test_member_pada_area_member_mendapat_response_sukses(): void
    {
        $responseHome = $this->actingAs($this->customer)->get('/member');
        $responseHome->assertOk();

        $responseKos = $this->actingAs($this->customer)->get('/member/kos');
        $responseKos->assertOk();

        $responseDetail = $this->actingAs($this->customer)->get('/member/kos/' . $this->kos->slug);
        $responseDetail->assertOk();
    }

    /**
     * Test 11: Guest (belum login) mengakses publik tetap 200 OK dan tidak dipaksa ke /member.
     */
    public function test_guest_mengakses_halaman_publik_tetap_normal(): void
    {
        $responseRoot = $this->get('/');
        $responseRoot->assertOk();

        $responseKos = $this->get('/kos');
        $responseKos->assertOk();

        $responseDetail = $this->get('/kos/' . $this->kos->slug);
        $responseDetail->assertOk();
    }

    /**
     * Test 12: Guest mencoba akses '/member' diarahkan ke login.
     */
    public function test_guest_mencoba_akses_member_area_diarahkan_ke_login(): void
    {
        $response = $this->get('/member');
        $response->assertRedirect(route('login'));
    }
}
