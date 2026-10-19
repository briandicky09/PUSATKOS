<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Dashboard superadmin.
     */
    public function dashboard(): View
    {
        $totalKos = Kos::count();
        $pendingKos = Kos::where('verification_status', 'pending')->count();
        $verifiedKos = Kos::where('verification_status', 'verified')->count();
        $totalUsers = User::count();
        $recentKos = Kos::with('owner')->latest()->take(5)->get();

        return view('admin.dashboard', compact('totalKos', 'pendingKos', 'verifiedKos', 'totalUsers', 'recentKos'));
    }

    /**
     * Daftar kos yang menunggu moderasi verifikasi.
     */
    public function moderasi(): View
    {
        $listKos = Kos::with('owner')->latest()->paginate(15);

        return view('admin.moderasi', compact('listKos'));
    }

    /**
     * Pratinjau detail kos untuk keperluan moderasi admin.
     * Dapat melihat kos dengan status pending/inactive tanpa mempublikasikannya ke umum.
     */
    public function previewKos(Kos $kos): View
    {
        $kos->load(['owner', 'facilities', 'photos', 'rooms', 'reviews.user']);

        $similarKos = Kos::where('status', 'active')
            ->where('id', '!=', $kos->id)
            ->latest()
            ->take(3)
            ->get();

        return view('kos.show', [
            'kos' => $kos,
            'similarKos' => $similarKos,
            'isAdminPreview' => true,
        ]);
    }

    /**
     * Setujui listing kos (verifikasi lolos).
     */
    public function verifyKos(Kos $kos): RedirectResponse
    {
        $kos->update([
            'verification_status' => 'verified',
            'status' => 'active',
            'verified_at' => now(),
            'rejection_note' => null,
        ]);

        return redirect()->back()->with('success', "Kos {$kos->title} berhasil diverifikasi.");
    }

    /**
     * Tolak listing kos dengan alasan.
     */
    public function rejectKos(Request $request, Kos $kos): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'max:500'],
        ]);

        $kos->update([
            'verification_status' => 'rejected',
            'status' => 'inactive',
            'rejection_note' => $validated['rejection_note'],
        ]);

        return redirect()->back()->with('success', "Kos {$kos->title} ditolak.");
    }
}
