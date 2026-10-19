<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Kos;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use DatabaseTransactions;

    protected User $customer1;
    protected User $customer2;
    protected User $owner;
    protected Kos $kos1;
    protected Kos $kos2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::firstOrCreate(
            ['email' => 'owner_fav_test@example.com'],
            [
                'name' => 'Owner Favorit Test',
                'phone' => '081299990101',
                'password' => Hash::make('password123'),
                'role' => 'owner',
                'email_verified_at' => now(),
            ]
        );

        $this->customer1 = User::firstOrCreate(
            ['email' => 'customer1_fav_test@example.com'],
            [
                'name' => 'Customer 1 Fav',
                'phone' => '081299990102',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        $this->customer2 = User::firstOrCreate(
            ['email' => 'customer2_fav_test@example.com'],
            [
                'name' => 'Customer 2 Fav',
                'phone' => '081299990103',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        $this->kos1 = Kos::firstOrCreate(
            ['slug' => 'kos-favorit-pertama-test'],
            [
                'owner_id' => $this->owner->id,
                'title' => 'Kos Favorit Pertama',
                'description' => 'Deskripsi kos favorit pertama untuk unit test.',
                'price' => 1250000,
                'type' => 'Putra',
                'city' => 'Yogyakarta',
                'address' => 'Jl. Kaliurang KM 5',
                'thumbnail' => 'assets/img/kos/1.png',
                'status' => 'active',
            ]
        );

        $this->kos2 = Kos::firstOrCreate(
            ['slug' => 'kos-favorit-kedua-test'],
            [
                'owner_id' => $this->owner->id,
                'title' => 'Kos Favorit Kedua',
                'description' => 'Deskripsi kos favorit kedua untuk unit test.',
                'price' => 1850000,
                'type' => 'Putri',
                'city' => 'Semarang',
                'address' => 'Jl. Tembalang Baru',
                'thumbnail' => 'assets/img/kos/2.png',
                'status' => 'active',
            ]
        );
    }

    /**
     * Skenario 1: Pengguna yang login dapat membuka halaman favorit.
     */
    public function test_authenticated_user_can_access_favorites_page(): void
    {
        $response = $this->actingAs($this->customer1)
            ->get(route('member.favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('Kos Favorit Saya');
    }

    /**
     * Skenario 2: Pengguna yang belum login tidak dapat mengakses halaman favorit.
     */
    public function test_guest_cannot_access_favorites_page_and_is_redirected_to_login(): void
    {
        $response = $this->get(route('member.favorites.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Skenario 3: Pengguna dapat menambahkan kos ke favorit via toggle JSON.
     */
    public function test_user_can_add_kos_to_favorites_via_toggle(): void
    {
        $response = $this->actingAs($this->customer1)
            ->postJson(route('member.favorites.toggle', $this->kos1->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_favorited' => true,
        ]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);
    }

    /**
     * Skenario 4: Pengguna dapat menghapus kos dari favorit via toggle dan delete.
     */
    public function test_user_can_remove_kos_from_favorites(): void
    {
        // Tambahkan dulu
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        // Toggle untuk menghapus
        $response = $this->actingAs($this->customer1)
            ->postJson(route('member.favorites.toggle', $this->kos1->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_favorited' => false,
        ]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        // Tambah lagi lalu uji via route destroy (DELETE)
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        $delResponse = $this->actingAs($this->customer1)
            ->delete(route('member.favorites.destroy', $this->kos1->id));

        $delResponse->assertRedirect();
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);
    }

    /**
     * Skenario 5: Kos yang sama tidak dapat disimpan berkali-kali oleh pengguna yang sama (unique constraint).
     */
    public function test_same_kos_cannot_be_favorited_multiple_times_by_same_user(): void
    {
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        $this->expectException(QueryException::class);

        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);
    }

    /**
     * Skenario 6: Dua pengguna dapat memiliki daftar favorit berbeda.
     */
    public function test_two_users_have_independent_favorites_lists(): void
    {
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        Favorite::create([
            'user_id' => $this->customer2->id,
            'kos_id' => $this->kos2->id,
        ]);

        // Customer 1 hanya melihat kos1
        $res1 = $this->actingAs($this->customer1)->get(route('member.favorites.index'));
        $res1->assertStatus(200);
        $res1->assertSee($this->kos1->title);
        $res1->assertDontSee($this->kos2->title);

        // Customer 2 hanya melihat kos2
        $res2 = $this->actingAs($this->customer2)->get(route('member.favorites.index'));
        $res2->assertStatus(200);
        $res2->assertSee($this->kos2->title);
        $res2->assertDontSee($this->kos1->title);
    }

    /**
     * Skenario 7: Pengguna tidak dapat mengakses atau menghapus favorit milik pengguna lain.
     */
    public function test_user_cannot_delete_or_tamper_another_users_favorite(): void
    {
        // Customer 2 memfavoritkan kos 1
        Favorite::create([
            'user_id' => $this->customer2->id,
            'kos_id' => $this->kos1->id,
        ]);

        // Customer 1 mencoba mengirim delete untuk kos 1
        $response = $this->actingAs($this->customer1)
            ->delete(route('member.favorites.destroy', $this->kos1->id));

        $response->assertRedirect();

        // Pastikan favorit milik customer 2 tetap ada dan tidak terhapus
        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->customer2->id,
            'kos_id' => $this->kos1->id,
        ]);
    }

    /**
     * Skenario 8: Status favorit tetap benar setelah data dibaca kembali dari database.
     */
    public function test_favorite_status_persists_and_reflects_in_eloquent_relations(): void
    {
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        $freshUser = $this->customer1->fresh();
        $this->assertTrue($freshUser->hasFavorited($this->kos1));
        $this->assertFalse($freshUser->hasFavorited($this->kos2));

        $freshKos = $this->kos1->fresh();
        $this->assertTrue($freshKos->favoritedBy->contains('id', $this->customer1->id));
    }

    /**
     * Skenario 9: Menu favorit mengarah ke route yang benar dan tampil di navbar.
     */
    public function test_navbar_contains_favorites_link_for_customer(): void
    {
        $response = $this->actingAs($this->customer1)->get(route('member.home'));

        $response->assertStatus(200);
        $response->assertSee(route('member.favorites.index'));
        $response->assertSee('Favorit');

        // Pastikan route member.favorites.index terdaftar dan mengarah ke URL yang benar
        $this->assertEquals(url('/member/favorit'), route('member.favorites.index'));
    }

    /**
     * Skenario 10: Halaman favorit menampilkan empty state ketika belum ada data.
     */
    public function test_favorites_page_shows_empty_state_when_no_favorites(): void
    {
        // Pastikan belum ada favorit
        Favorite::where('user_id', $this->customer1->id)->delete();

        $response = $this->actingAs($this->customer1)->get(route('member.favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('Belum Ada Kos Favorit');
        $response->assertSee('Jelajahi Kos Sekarang');
        $response->assertSee(route('member.kos.index'));
    }

    /**
     * Skenario 11: Halaman favorit menampilkan informasi kos ketika sudah ada data.
     */
    public function test_favorites_page_shows_kos_cards_when_data_exists(): void
    {
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        $response = $this->actingAs($this->customer1)->get(route('member.favorites.index'));

        $response->assertStatus(200);
        $response->assertSee($this->kos1->title);
        $response->assertSee($this->kos1->city);
        $response->assertSee(number_format($this->kos1->price, 0, ',', '.'));
        $response->assertSee(route('member.kos.show', $this->kos1->slug));
        $response->assertDontSee('Belum Ada Kos Favorit');
    }

    /**
     * Skenario 12: Status favorit pada halaman detail kos konsisten dengan database.
     */
    public function test_kos_detail_page_renders_favorite_heart_icon_according_to_status(): void
    {
        // Kondisi 1: Belum favorit
        $responseBefore = $this->actingAs($this->customer1)
            ->get(route('member.kos.show', $this->kos1->slug));

        $responseBefore->assertStatus(200);
        $responseBefore->assertSee('far fa-heart');
        $responseBefore->assertSee('title="Tambah ke favorit"', false);

        // Kondisi 2: Sudah favorit
        Favorite::create([
            'user_id' => $this->customer1->id,
            'kos_id' => $this->kos1->id,
        ]);

        $responseAfter = $this->actingAs($this->customer1)
            ->get(route('member.kos.show', $this->kos1->slug));

        $responseAfter->assertStatus(200);
        $responseAfter->assertSee('fas fa-heart text-danger');
        $responseAfter->assertSee('title="Hapus dari favorit"', false);
    }
}
