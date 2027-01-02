<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kos_search_escapes_sql_like_wildcards_and_ignores_non_numeric_max_price(): void
    {
        $owner = User::create([
            'name' => 'Owner Like Test',
            'email' => 'owner_like_'.uniqid().'@example.com',
            'phone' => '081299990002',
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $specialTitle = 'PusatKos Promo 50%_Asli';
        $normalTitle = 'PusatKos Melati Reguler';

        Kos::create([
            'owner_id' => $owner->id,
            'title' => $specialTitle,
            'slug' => 'pusatkos-promo-'.uniqid(),
            'type' => 'Campur',
            'price' => 950000,
            'address' => 'Jl. Promo No. 1',
            'city' => 'Surabaya',
            'description' => 'Diskon khusus awal tahun',
            'rooms' => 4,
            'status' => 'active',
        ]);

        Kos::create([
            'owner_id' => $owner->id,
            'title' => $normalTitle,
            'slug' => 'pusatkos-melati-'.uniqid(),
            'type' => 'Putri',
            'price' => 850000,
            'address' => 'Jl. Melati No. 2',
            'city' => 'Malang',
            'description' => 'Kos nyaman dekat kampus',
            'rooms' => 6,
            'status' => 'active',
        ]);

        $this->get('/kos?keyword='.urlencode('50%_'))
            ->assertOk()
            ->assertSee($specialTitle)
            ->assertDontSee($normalTitle);

        $this->get('/kos?keyword='.urlencode('%%%%'))
            ->assertOk()
            ->assertDontSee($specialTitle)
            ->assertDontSee($normalTitle);

        // Non-numeric max_price must not cast to 0.0 and hide all active listings
        $this->get('/kos?max_price=abc')
            ->assertOk()
            ->assertSee($specialTitle)
            ->assertSee($normalTitle);
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        $lastResponse = null;
        for ($i = 0; $i < 16; $i++) {
            $lastResponse = $this->post('/login', [
                'email' => 'nonexistent@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $lastResponse->assertStatus(429);
    }

    public function test_forgot_password_endpoint_is_rate_limited(): void
    {
        $lastResponse = null;
        for ($i = 0; $i < 7; $i++) {
            $lastResponse = $this->post('/lupa-password', [
                'email' => 'nobody@example.com',
            ]);
        }

        $lastResponse->assertStatus(429);
    }
}
