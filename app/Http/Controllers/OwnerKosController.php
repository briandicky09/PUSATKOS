<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKosRequest;
use App\Http\Requests\UpdateKosRequest;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\Kos;
use App\Models\LeaseExtension;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\Survey;
use App\Notifications\BookingStatusChangedNotification;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OwnerKosController extends Controller
{
    use AuthorizesRequests;

    /**
     * Dashboard owner.
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $listKos = $user->kos()->latest()->get();
        $totalKos = $listKos->count();
        $kosAktif = $listKos->where('status', 'active')->count();
        $kosNonaktif = $listKos->where('status', 'inactive')->count();
        $rataHarga = (int) round($listKos->avg('price') ?? 0);
        $recentKos = $listKos->take(3);

        return view('owner.dashboard', compact('totalKos', 'kosAktif', 'kosNonaktif', 'rataHarga', 'recentKos'));
    }

    /**
     * Halaman daftar kos milik owner.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Kos::class);
        $listKos = $request->user()->kos()->latest()->get();

        return view('owner.kos.index', compact('listKos'));
    }

    /**
     * Form tambah kos baru.
     */
    public function create(): View
    {
        $this->authorize('create', Kos::class);
        $facilities = Facility::orderBy('name')->get();

        return view('owner.kos.create', compact('facilities'));
    }

    /**
     * Simpan kos baru milik owner yang sedang login.
     * owner_id otomatis di-inject dari authenticated user (server-side).
     */
    public function store(StoreKosRequest $request): RedirectResponse
    {
        // Otorisasi dicek di StoreKosRequest & KosPolicy::create
        $validated = $request->validated();

        // Mencegah manipulasi owner_id dari frontend
        unset($validated['owner_id']);

        // Pisahkan facilities dan photos dari data tabel kos
        $facilityIds = $validated['facilities'] ?? [];
        unset($validated['facilities']);
        unset($validated['photos']);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        // Pastikan slug unik (termasuk cek soft-deleted records)
        $originalSlug = $validated['slug'];
        $counter = 1;
        while (Kos::withTrashed()->where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $counter;
            $counter++;
        }

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('kos', 'public');
            $validated['thumbnail'] = 'storage/' . $path;
        } else {
            $validated['thumbnail'] = 'assets/img/kos/1.png';
        }

        $validated['status'] = 'active';

        $newUploadedFiles = [];
        DB::beginTransaction();
        try {
            // Simpan kos dengan owner_id mutlak dari user yang sedang login
            $kos = $request->user()->kos()->create($validated);

            // Sinkronisasi relasi fasilitas
            $kos->facilities()->sync($facilityIds);

            // Simpan banyak foto galeri jika ada
            if ($request->hasFile('photos')) {
                $sortOrder = 1;
                foreach ($request->file('photos') as $file) {
                    $photoPath = $file->store('kos/photos', 'public');
                    $newUploadedFiles[] = $photoPath;

                    $kos->photos()->create([
                        'photo_path' => $photoPath,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            // Bersihkan file yang baru diupload jika transaksi database gagal
            foreach ($newUploadedFiles as $filePath) {
                Storage::disk('public')->delete($filePath);
            }
            throw $e;
        }

        return redirect()->route('owner.kos.my')->with('success', 'Kos berhasil ditambahkan.');
    }

    /**
     * Halaman Kos Saya untuk owner.
     */
    public function myKos(Request $request): View
    {
        $this->authorize('viewAny', Kos::class);
        $listKos = $request->user()->kos()->latest()->get();

        return view('owner.kos.my', compact('listKos'));
    }

    /**
     * Halaman manajemen kos untuk owner.
     */
    public function manage(Request $request): View
    {
        $this->authorize('viewAny', Kos::class);
        $listKos = $request->user()->kos()->latest()->get();

        return view('owner.kos.manage', compact('listKos'));
    }

    /**
     * Halaman detail kos milik owner.
     */
    public function show(Kos $kos): View
    {
        $this->authorize('view', $kos);
        $kos->load(['facilities', 'photos']);

        return view('owner.kos.detail', compact('kos'));
    }

    /**
     * Form edit kos milik owner.
     */
    public function edit(Kos $kos): View
    {
        $this->authorize('update', $kos);
        $kos->load(['facilities', 'photos']);
        $facilities = Facility::orderBy('name')->get();

        return view('owner.kos.edit', compact('kos', 'facilities'));
    }

    /**
     * Update data kos milik owner.
     */
    public function update(UpdateKosRequest $request, Kos $kos): RedirectResponse
    {
        $this->authorize('update', $kos);

        $validated = $request->validated();

        // Mencegah perubahan owner_id melalui request payload
        unset($validated['owner_id']);

        // Pisahkan facilities, photos, dan delete_photos dari atribut tabel kos
        $facilityIds = $validated['facilities'] ?? [];
        $deletePhotoIds = $validated['delete_photos'] ?? [];
        unset($validated['facilities'], $validated['photos'], $validated['delete_photos']);

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('kos', 'public');
            $validated['thumbnail'] = 'storage/' . $path;
        }

        $newUploadedFiles = [];
        $filesToDelete = [];

        DB::beginTransaction();
        try {
            $kos->update($validated);

            // Sinkronisasi relasi fasilitas
            $kos->facilities()->sync($facilityIds);

            // 1. Hapus foto yang dipilih (hanya foto milik kos ini - anti IDOR)
            if (!empty($deletePhotoIds)) {
                $photosToDelete = $kos->photos()->whereIn('id', $deletePhotoIds)->get();
                foreach ($photosToDelete as $photo) {
                    $filesToDelete[] = $photo->photo_path;
                    $photo->delete();
                }
            }

            // 2. Tambah foto baru jika ada
            if ($request->hasFile('photos')) {
                $currentMaxSort = (int) $kos->photos()->max('sort_order');
                $sortOrder = $currentMaxSort + 1;

                foreach ($request->file('photos') as $file) {
                    $photoPath = $file->store('kos/photos', 'public');
                    $newUploadedFiles[] = $photoPath;

                    $kos->photos()->create([
                        'photo_path' => $photoPath,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            DB::commit();

            // Hapus file fisik dari storage setelah DB commit berhasil
            foreach ($filesToDelete as $filePath) {
                Storage::disk('public')->delete($filePath);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            // Bersihkan file baru jika DB gagal commit
            foreach ($newUploadedFiles as $filePath) {
                Storage::disk('public')->delete($filePath);
            }
            throw $e;
        }

        $kos->refresh();

        return redirect()->route('owner.kos.show', $kos->slug)->with('success', 'Data kos berhasil diperbarui.');
    }

    /**
     * Hapus kos milik owner menggunakan Soft Delete.
     */
    public function destroy(Kos $kos): RedirectResponse
    {
        $this->authorize('delete', $kos);

        $kos->delete();

        return redirect()->route('owner.kos.my')->with('success', 'Kos berhasil dihapus.');
    }

    /**
     * Halaman penilaian kos untuk owner (dihitung dari database ulasan nyata).
     */
    public function penilaian(Request $request): View
    {
        $user = $request->user();
        $kosList = $user->kos()->with(['reviews.user'])->get();

        $ratings = [];
        foreach ($kosList as $kos) {
            if ($kos->reviews->isNotEmpty()) {
                $latestReview = $kos->reviews->first();
                $ratings[] = [
                    'kos' => $kos->title,
                    'slug' => $kos->slug,
                    'rating' => (float) round($kos->reviews->avg('rating'), 1),
                    'total' => $kos->reviews->count(),
                    'latest' => $latestReview->comment,
                    'reviewer' => $latestReview->user->name ?? 'Penyewa',
                    'date' => $latestReview->created_at->format('d M Y'),
                ];
            }
        }

        $totalUlasan = collect($ratings)->sum('total');
        $rataRating = count($ratings) > 0 ? round(collect($ratings)->avg('rating'), 1) : 0.0;

        return view('owner.kos.penilaian', compact('ratings', 'totalUlasan', 'rataRating'));
    }

    /**
     * Halaman laporan statistik owner (dihitung dari database transaksi nyata).
     */
    public function statistik(Request $request): View
    {
        $user = $request->user();
        $kosIds = $user->kos()->pluck('id');
        $kosList = $user->kos()->with(['rooms', 'bookings'])->get();

        $totalPendapatan = (float) Invoice::whereIn('kos_id', $kosIds)->where('status', 'paid')->sum('total_amount');
        $totalBooking = Booking::whereIn('kos_id', $kosIds)->count();

        $totalRooms = Room::whereIn('kos_id', $kosIds)->count();
        $occupiedRooms = Room::whereIn('kos_id', $kosIds)->where('status', 'occupied')->count();
        $tingkatHunian = $totalRooms > 0 ? (int) round(($occupiedRooms / $totalRooms) * 100) : 0;

        // Pertumbuhan bulan ini dibanding bulan lalu
        $startThisMonth = now()->startOfMonth();
        $endThisMonth = now()->endOfMonth();
        $startLastMonth = now()->subMonth()->startOfMonth();
        $endLastMonth = now()->subMonth()->endOfMonth();

        $revThisMonth = (float) Invoice::whereIn('kos_id', $kosIds)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startThisMonth, $endThisMonth])
            ->sum('total_amount');

        $revLastMonth = (float) Invoice::whereIn('kos_id', $kosIds)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startLastMonth, $endLastMonth])
            ->sum('total_amount');

        $growth = $revLastMonth > 0
            ? round((($revThisMonth - $revLastMonth) / $revLastMonth) * 100, 1)
            : ($revThisMonth > 0 ? 100.0 : 0.0);

        $summary = [
            'pendapatan' => $totalPendapatan,
            'booking' => $totalBooking,
            'tingkat_hunian' => $tingkatHunian,
            'pertumbuhan' => $growth,
        ];

        // 6 Bulan terakhir
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $val = (float) Invoice::whereIn('kos_id', $kosIds)
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total_amount');

            $monthlyRevenue[] = [
                'month' => $month->format('M'),
                'value' => (int) $val,
            ];
        }

        // Performa tiap properti kos
        $kosPerformance = [];
        foreach ($kosList as $kos) {
            $rCount = $kos->rooms->count();
            $occCount = $kos->rooms->where('status', 'occupied')->count();
            $occ = $rCount > 0 ? (int) round(($occCount / $rCount) * 100) : 0;
            $bCount = $kos->bookings->count();
            $rev = (float) Invoice::where('kos_id', $kos->id)->where('status', 'paid')->sum('total_amount');

            $kosPerformance[] = [
                'title' => $kos->title,
                'occupancy' => $occ,
                'booking' => $bCount,
                'revenue' => (int) $rev,
            ];
        }

        return view('owner.laporan.statistik', compact('summary', 'monthlyRevenue', 'kosPerformance'));
    }

    /**
     * Halaman notifikasi owner dari database nyata.
     */
    public function notifikasi(Request $request): View
    {
        $dbNotifications = $request->user()->notifications()->latest()->take(25)->get();

        $notifications = [];
        foreach ($dbNotifications as $n) {
            $data = $n->data;
            $notifications[] = [
                'id' => (string) $n->id,
                'title' => $data['title'] ?? 'Notifikasi',
                'message' => $data['message'] ?? '',
                'time' => $n->created_at->diffForHumans(),
                'is_read' => $n->read_at !== null,
                'icon' => $data['icon'] ?? 'fa-bell text-primary',
            ];
        }

        return view('owner.notifikasi.index', compact('notifications'));
    }

    /**
     * Daftar pesanan booking masuk untuk kos milik owner.
     */
    public function bookings(Request $request): View
    {
        $kosIds = $request->user()->kos()->pluck('id');
        $bookings = Booking::with(['kos', 'room', 'customer', 'invoice'])
            ->whereIn('kos_id', $kosIds)
            ->latest('id')
            ->paginate(15);

        return view('owner.booking.index', compact('bookings'));
    }

    /**
     * Detail pesanan booking masuk.
     */
    public function bookingShow(Request $request, Booking $booking): View
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($booking->kos_id)) {
            abort(403, 'Akses ditolak. Booking ini bukan untuk properti milik Anda.');
        }

        $booking->load(['kos', 'room', 'customer', 'invoice.payments']);

        return view('owner.booking.show', compact('booking'));
    }

    /**
     * Owner menyetujui pesanan booking.
     */
    public function approveBooking(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($booking->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        try {
            $bookingService->approveBooking($booking);

            // Notifikasi ke customer
            $booking->customer->notify(new BookingStatusChangedNotification($booking, 'approved'));

            return redirect()->back()->with('success', 'Booking berhasil disetujui. Batas waktu pembayaran telah dikirim ke penyewa.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Owner menolak pesanan booking.
     */
    public function rejectBooking(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($booking->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $bookingService->rejectBooking($booking, $validated['rejection_reason']);

            // Notifikasi ke customer
            $booking->customer->notify(new BookingStatusChangedNotification($booking, 'rejected'));

            return redirect()->back()->with('success', 'Booking telah ditolak.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Manajemen inventaris kamar kos milik owner.
     */
    public function rooms(Request $request, Kos $kos): View
    {
        $this->authorize('view', $kos);
        $rooms = $kos->rooms()->with(['bookings' => fn($q) => $q->whereIn('status', ['confirmed', 'active'])->latest()])->get();

        return view('owner.kos.rooms', compact('kos', 'rooms'));
    }

    /**
     * Tambah kamar baru pada kos.
     */
    public function storeRoom(Request $request, Kos $kos): RedirectResponse
    {
        $this->authorize('update', $kos);

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50'],
            'room_name' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'max:20'],
            'type' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,occupied,booked,maintenance'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        // Cek keunikan room_number dalam kos ini
        $exists = $kos->rooms()->where('room_number', $validated['room_number'])->exists();
        if ($exists) {
            return redirect()->back()->withErrors(['room_number' => 'Nomor kamar sudah terdaftar pada kos ini.'])->withInput();
        }

        $kos->rooms()->create($validated);

        return redirect()->back()->with('success', 'Kamar berhasil ditambahkan.');
    }

    /**
     * Update data kamar.
     */
    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $kos = $room->kos;
        $this->authorize('update', $kos);

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50'],
            'room_name' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'max:20'],
            'type' => ['nullable', 'string', 'max:50'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,occupied,booked,maintenance'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $exists = $kos->rooms()
            ->where('room_number', $validated['room_number'])
            ->where('id', '!=', $room->id)
            ->exists();

        if ($exists) {
            return redirect()->back()->withErrors(['room_number' => 'Nomor kamar sudah digunakan kamar lain.'])->withInput();
        }

        $room->update($validated);

        return redirect()->back()->with('success', 'Data kamar berhasil diperbarui.');
    }

    /**
     * Hapus kamar dari kos.
     */
    public function destroyRoom(Room $room): RedirectResponse
    {
        $kos = $room->kos;
        $this->authorize('update', $kos);

        if ($room->bookings()->whereIn('status', ['confirmed', 'active'])->exists()) {
            return redirect()->back()->with('error', 'Kamar tidak dapat dihapus karena masih memiliki sewa aktif.');
        }

        $room->delete();

        return redirect()->back()->with('success', 'Kamar berhasil dihapus.');
    }

    /**
     * Tampilkan berkas bukti transfer privat untuk owner pemilik properti.
     */
    public function paymentProof(Request $request, Payment $payment)
    {
        $invoice = $payment->invoice;
        $kos = $invoice?->kos;
        if (!$kos || (int) $kos->owner_id !== (int) $request->user()->id) {
            abort(403, 'Akses ditolak. Bukti pembayaran ini bukan untuk properti milik Anda.');
        }

        return $this->servePrivatePaymentProof($payment->payment_proof);
    }

    /**
     * Owner mengonfirmasi pelunasan transfer manual.
     */
    public function confirmManualPayment(Request $request, Payment $payment): RedirectResponse
    {
        $invoice = $payment->invoice;
        $kos = $invoice?->kos;
        if (!$kos || (int) $kos->owner_id !== (int) $request->user()->id) {
            abort(403, 'Akses ditolak.');
        }

        if ($payment->status !== 'pending') {
            return redirect()->back()->with('error', 'Pembayaran ini sudah pernah diproses sebelumnya.');
        }

        DB::beginTransaction();
        try {
            $payment->update([
                'status' => 'success',
                'paid_at' => now(),
            ]);

            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $booking = $invoice->booking;
            if ($booking) {
                $booking->update([
                    'status' => 'active',
                ]);

                if ($booking->room) {
                    $booking->room->update(['status' => 'occupied']);
                }

                $booking->customer->notify(new BookingStatusChangedNotification($booking, 'paid'));
            }

            DB::commit();

            return redirect()->back()->with('success', 'Pembayaran berhasil dikonfirmasi lunas. Booking penyewa kini berstatus aktif.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses konfirmasi pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Owner menolak bukti transfer manual.
     */
    public function rejectManualPayment(Request $request, Payment $payment): RedirectResponse
    {
        $invoice = $payment->invoice;
        $kos = $invoice?->kos;
        if (!$kos || (int) $kos->owner_id !== (int) $request->user()->id) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'failed',
        ]);

        return redirect()->back()->with('success', 'Bukti transfer berhasil ditolak.');
    }

    /**
     * Daftar permohonan survei untuk kos milik owner.
     */
    public function surveys(Request $request): View
    {
        $kosIds = $request->user()->kos()->pluck('id');
        $surveys = Survey::with(['kos', 'customer'])
            ->whereIn('kos_id', $kosIds)
            ->latest('id')
            ->paginate(15);

        return view('owner.survei.index', compact('surveys'));
    }

    /**
     * Owner menyetujui jadwal survei.
     */
    public function approveSurvey(Request $request, Survey $survey): RedirectResponse
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($survey->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        $survey->update(['status' => 'approved']);

        return redirect()->back()->with('success', 'Jadwal survei berhasil disetujui.');
    }

    /**
     * Owner menolak jadwal survei.
     */
    public function rejectSurvey(Request $request, Survey $survey): RedirectResponse
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($survey->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $survey->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Jadwal survei telah ditolak.');
    }

    /**
     * Daftar komplain atau laporan kerusakan fasilitas untuk kos milik owner.
     */
    public function complaints(Request $request): View
    {
        $kosIds = $request->user()->kos()->pluck('id');
        $complaints = Complaint::with(['kos', 'customer', 'booking', 'room'])
            ->whereIn('kos_id', $kosIds)
            ->latest('id')
            ->paginate(15);

        return view('owner.komplain.index', compact('complaints'));
    }

    /**
     * Update status komplain oleh owner.
     */
    public function updateComplaintStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$kosIds->contains($complaint->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:submitted,in_progress,resolved,closed'],
            'owner_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $complaint->update($validated);

        return redirect()->back()->with('success', 'Status laporan komplain berhasil diperbarui.');
    }

    /**
     * Daftar pengajuan perpanjangan sewa untuk kos milik owner.
     */
    public function extensions(Request $request): View
    {
        $kosIds = $request->user()->kos()->pluck('id');
        $extensions = LeaseExtension::with(['booking.kos', 'customer'])
            ->whereHas('booking', fn($q) => $q->whereIn('kos_id', $kosIds))
            ->latest('id')
            ->paginate(15);

        return view('owner.perpanjangan.index', compact('extensions'));
    }

    /**
     * Owner menyetujui pengajuan perpanjangan sewa.
     */
    public function approveExtension(Request $request, LeaseExtension $extension): RedirectResponse
    {
        $booking = $extension->booking;
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$booking || !$kosIds->contains($booking->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        if ($extension->status !== 'pending') {
            return redirect()->back()->with('error', 'Pengajuan ini sudah pernah diproses.');
        }

        DB::beginTransaction();
        try {
            $extension->update(['status' => 'approved']);

            // Perpanjang tanggal sewa pada booking
            $newEndDate = Carbon::parse($booking->end_date)->addMonths($extension->duration_months);
            $booking->end_date = $newEndDate;
            $booking->duration_months += $extension->duration_months;
            $booking->total_amount += $extension->total_amount;
            $booking->subtotal += $extension->total_amount;
            $booking->save();

            DB::commit();

            return redirect()->back()->with('success', 'Pengajuan perpanjangan sewa disetujui. Masa sewa booking telah diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses persetujuan: ' . $e->getMessage());
        }
    }

    /**
     * Owner menolak pengajuan perpanjangan sewa.
     */
    public function rejectExtension(Request $request, LeaseExtension $extension): RedirectResponse
    {
        $booking = $extension->booking;
        $kosIds = $request->user()->kos()->pluck('id');
        if (!$booking || !$kosIds->contains($booking->kos_id)) {
            abort(403, 'Akses ditolak.');
        }

        if ($extension->status !== 'pending') {
            return redirect()->back()->with('error', 'Pengajuan ini sudah pernah diproses.');
        }

        $extension->update(['status' => 'rejected']);

        return redirect()->back()->with('success', 'Pengajuan perpanjangan sewa telah ditolak.');
    }

    /**
     * Tandai satu notifikasi owner sebagai telah dibaca.
     */
    public function markNotificationAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
        }

        return redirect()->back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai seluruh notifikasi owner sebagai telah dibaca.
     */
    public function markAllNotificationsAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');
    }

    /**
     * Helper privat untuk melayani berkas bukti transfer.
     */
    protected function servePrivatePaymentProof(?string $path)
    {
        if (empty($path)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        $stripped = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;
        if (Storage::disk('local')->exists($stripped)) {
            return Storage::disk('local')->response($stripped);
        }

        if (Storage::disk('public')->exists($stripped)) {
            return Storage::disk('public')->response($stripped);
        }

        if (file_exists(public_path($path))) {
            return response()->file(public_path($path));
        }

        abort(404, 'File bukti pembayaran tidak ditemukan di penyimpanan server.');
    }
}
