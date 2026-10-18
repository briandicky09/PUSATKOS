<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superadmin;
    protected User $owner;
    protected User $customer;
    protected Kos $kos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'email_verified_at' => now(),
        ]);

        $this->owner = User::create([
            'name' => 'Owner Admin Test',
            'email' => 'owner_adm_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Admin Test',
            'email' => 'cust_adm_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->kos = Kos::create([
            'owner_id' => $this->owner->id,
            'title' => 'Kos Moderasi Test',
            'slug' => 'kos-mod-' . uniqid(),
            'description' => 'Kos untuk pengujian moderasi admin',
            'type' => 'Campur',
            'price' => 1100000,
            'city' => 'Yogyakarta',
            'address' => 'Jl. Kaliurang KM 5',
            'status' => 'inactive',
            'verification_status' => 'pending',
        ]);
    }

    public function test_customer_and_owner_cannot_access_superadmin(): void
    {
        $response1 = $this->actingAs($this->customer)->get(route('admin.dashboard'));
        $response1->assertForbidden();

        $response2 = $this->actingAs($this->owner)->get(route('admin.dashboard'));
        $response2->assertForbidden();
    }

    public function test_superadmin_can_access_dashboard_and_moderasi(): void
    {
        $response1 = $this->actingAs($this->superadmin)->get(route('admin.dashboard'));
        $response1->assertStatus(200);

        $response2 = $this->actingAs($this->superadmin)->get(route('admin.moderasi'));
        $response2->assertStatus(200);
        $response2->assertSee('Moderasi Listing Kos');
    }

    public function test_superadmin_can_approve_kos_listing(): void
    {
        $response = $this->actingAs($this->superadmin)->post(route('admin.kos.verify', $this->kos->id));
        $response->assertRedirect();

        $fresh = $this->kos->fresh();
        $this->assertEquals('verified', $fresh->verification_status);
        $this->assertEquals('active', $fresh->status);
        $this->assertNotNull($fresh->verified_at);
    }

    public function test_superadmin_can_reject_kos_listing_with_reason(): void
    {
        $response = $this->actingAs($this->superadmin)->post(route('admin.kos.reject', $this->kos->id), [
            'rejection_note' => 'Foto kos tidak jelas dan dokumen kepemilikan tidak valid.',
        ]);
        $response->assertRedirect();

        $fresh = $this->kos->fresh();
        $this->assertEquals('rejected', $fresh->verification_status);
        $this->assertEquals('inactive', $fresh->status);
        $this->assertEquals('Foto kos tidak jelas dan dokumen kepemilikan tidak valid.', $fresh->rejection_note);
    }
}
