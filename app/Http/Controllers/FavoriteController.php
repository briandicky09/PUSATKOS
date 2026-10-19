<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Kos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * Tampilkan halaman daftar kos favorit milik pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Eager loading relasi kos, kamar, fasilitas, dan ulasan untuk mencegah N+1 query
        $favoriteKos = $user->favoriteKos()
            ->with(['facilities', 'rooms', 'reviews'])
            ->where('kos.status', 'active')
            ->latest('favorites.created_at')
            ->paginate(12);

        return view('member.favorit.index', [
            'favoriteKos' => $favoriteKos,
            'totalFavorites' => $user->favorites()->count(),
        ]);
    }

    /**
     * Tambah atau hapus kos dari favorit (Toggle).
     */
    public function toggle(Request $request, Kos $kos): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($kos->status !== 'active') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kos tidak ditemukan atau sedang tidak aktif.',
                ], 404);
            }

            return redirect()->back()->with('error', 'Kos tidak ditemukan atau sedang tidak aktif.');
        }

        $existing = Favorite::where('user_id', $user->id)
            ->where('kos_id', $kos->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $isFavorited = false;
            $message = 'Kos berhasil dihapus dari daftar favorit Anda.';
        } else {
            Favorite::create([
                'user_id' => $user->id,
                'kos_id' => $kos->id,
            ]);
            $isFavorited = true;
            $message = 'Kos berhasil ditambahkan ke daftar favorit Anda!';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_favorited' => $isFavorited,
                'message' => $message,
                'total_favorites' => $user->favorites()->count(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Hapus kos dari daftar favorit pengguna.
     */
    public function destroy(Request $request, Kos $kos): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        Favorite::where('user_id', $user->id)
            ->where('kos_id', $kos->id)
            ->delete();

        $message = 'Kos berhasil dihapus dari daftar favorit Anda.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_favorited' => false,
                'message' => $message,
                'total_favorites' => $user->favorites()->count(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
