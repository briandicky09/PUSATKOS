<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoomInventoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $otherOwner;
    protected Kos $kos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner Room Test',
            'email' => 'owner_room_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->otherOwner = User::create([
            'name' => 'Other Owner Room',
            'email' => 'other_owner_' . uniqid() . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $this->kos = Kos::create([
            'owner_id' => $this->owner->id,
            'title' => 'Kost Room Test',
            'slug' => 'kost-room-test-' . uniqid(),
            'description' => 'Test room inventory',
            'type' => 'Campur',
            'price' => 1200000,
            'city' => 'Jakarta',
            'address' => 'Jl. Pengujian No. 1',
            'status' => 'active',
        ]);
    }

    public function test_owner_can_view_rooms_page_for_their_kos(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.kos.rooms.index', $this->kos->slug));
        $response->assertStatus(200);
        $response->assertSee('Inventaris Kamar: Kost Room Test');
    }

    public function test_owner_cannot_manage_rooms_of_another_owner(): void
    {
        $response = $this->actingAs($this->otherOwner)->get(route('owner.kos.rooms.index', $this->kos->slug));
        $response->assertStatus(403);
    }

    public function test_owner_can_create_a_room(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.kos.rooms.store', $this->kos->slug), [
            'room_number' => 'A-101',
            'floor' => 1,
            'room_type' => 'Standar AC',
            'price_per_month' => 1300000,
            'status' => 'available',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rooms', [
            'kos_id' => $this->kos->id,
            'room_number' => 'A-101',
            'floor' => 1,
            'status' => 'available',
        ]);
    }

    public function test_duplicate_room_number_in_same_kos_is_prevented(): void
    {
        Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => 'B-201',
            'floor' => 2,
            'status' => 'available',
        ]);

        $response = $this->actingAs($this->owner)->post(route('owner.kos.rooms.store', $this->kos->slug), [
            'room_number' => 'B-201',
            'floor' => 2,
            'status' => 'available',
        ]);

        $response->assertSessionHasErrors(['room_number']);
    }

    public function test_owner_can_update_room_status(): void
    {
        $room = Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => 'C-301',
            'floor' => 3,
            'status' => 'available',
        ]);

        $response = $this->actingAs($this->owner)->put(route('owner.kos.rooms.update', $room->id), [
            'room_number' => 'C-301',
            'floor' => 3,
            'status' => 'maintenance',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'maintenance',
        ]);
    }

    public function test_owner_can_delete_unoccupied_room(): void
    {
        $room = Room::create([
            'kos_id' => $this->kos->id,
            'room_number' => 'D-401',
            'floor' => 4,
            'status' => 'available',
        ]);

        $response = $this->actingAs($this->owner)->delete(route('owner.kos.rooms.destroy', $room->id));
        $response->assertRedirect();
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_kos_available_rooms_dynamically_reflects_actual_rooms(): void
    {
        $this->assertEquals(1, $this->kos->available_rooms);

        // Once individual rooms exist, it counts rooms with status 'available'
        Room::create(['kos_id' => $this->kos->id, 'room_number' => '101', 'status' => 'available']);
        Room::create(['kos_id' => $this->kos->id, 'room_number' => '102', 'status' => 'occupied']);
        Room::create(['kos_id' => $this->kos->id, 'room_number' => '103', 'status' => 'maintenance']);

        $freshKos = $this->kos->fresh();
        $this->assertEquals(1, $freshKos->available_rooms);
    }
}
