<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Support\SqlLike;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KosController extends Controller
{
    /**
     * Halaman daftar kos publik.
     * Hanya menampilkan kos yang berstatus active dan tidak di-soft-delete.
     */
    public function index(Request $request): View
    {
        $query = Kos::query()->with(['photos', 'facilities'])->where('status', 'active');

        if ($request->filled('keyword') || $request->filled('nama-kos')) {
            $keyword = trim((string) ($request->input('keyword') ?: $request->input('nama-kos')));
            $query->where(function ($q) use ($keyword) {
                SqlLike::whereContains($q, 'title', $keyword);
                SqlLike::orWhereContains($q, 'city', $keyword);
                SqlLike::orWhereContains($q, 'address', $keyword);
                SqlLike::orWhereContains($q, 'description', $keyword);
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('city') || $request->filled('kota')) {
            $city = trim((string) ($request->input('city') ?: $request->input('kota')));
            SqlLike::whereContains($query, 'city', $city);
        }

        if ($request->filled('max_price') && is_numeric($request->input('max_price'))) {
            $maxPrice = (float) $request->input('max_price');
            if ($maxPrice > 0) {
                $query->where('price', '<=', $maxPrice);
            }
        }

        $listKos = $query->latest()->get();

        return view('kos.index', compact('listKos'));
    }

    /**
     * Halaman detail kos publik berdasarkan slug.
     * Mengembalikan 404 jika slug tidak ditemukan, status inactive, atau soft-deleted.
     */
    public function show(string $slug): View
    {
        $kos = Kos::with(['owner', 'facilities', 'photos', 'reviews.user'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        // Properti kos serupa (aktif, tidak soft-deleted, dan exclude kos saat ini)
        $similarKos = Kos::where('status', 'active')
            ->where('id', '!=', $kos->id)
            ->latest()
            ->take(3)
            ->get();

        return view('kos.show', compact('kos', 'similarKos'));
    }
}
