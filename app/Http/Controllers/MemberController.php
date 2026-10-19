<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Invoice;
use App\Models\Kos;
use App\Models\LeaseExtension;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\Survey;
use App\Notifications\BookingCreatedNotification;
use App\Services\BookingService;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MemberController extends Controller
{
    protected BookingService $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    /**
     * Form booking kos.
     */
    public function booking(string $slug): View
    {
        $kos = $this->findKos($slug);
        $availableRooms = $kos->rooms()->where('status', 'available')->get();

        return view('member.booking.index', compact('kos', 'availableRooms'));
    }

    /**
     * Menyimpan data booking baru ke database dengan proteksi transaksi & double-booking.
     */
    public function store(StoreBookingRequest $request, string $slug): RedirectResponse
    {
        $kos = $this->findKos($slug);
        $validated = $request->validated();

        $booking = $this->bookingService->createBooking($validated, $kos, (int) $request->user()->id);

        // Notifikasi ke owner kos
        if ($kos->owner) {
            $kos->owner->notify(new BookingCreatedNotification($booking));
        }

        return redirect()
            ->route('member.booking.show', $booking->booking_code)
            ->with('success', 'Booking berhasil dibuat! Pesanan Anda saat ini berstatus pending.');
    }

    /**
     * Halaman detail booking untuk customer.
     */
    public function show(string $bookingCode): View
    {
        $booking = Booking::with(['kos.owner', 'room', 'customer', 'invoice.payments', 'review', 'complaints', 'leaseExtensions'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        // Otorisasi: Customer hanya berhak melihat booking miliknya sendiri
        if ((int) $booking->customer_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk melihat booking ini.');
        }

        return view('member.booking.show', compact('booking'));
    }

    /**
     * Ringkasan pembayaran setelah form booking diisi.
     */
    public function payment(Request $request, string $slug): View
    {
        $kos = $this->findKos($slug);
        $booking = $request->validate([
            'tenant_name' => ['required', 'string', 'max:100'],
            'tenant_email' => ['required', 'email', 'max:150'],
            'tenant_phone' => ['required', 'string', 'max:30'],
            'check_in' => ['required', 'date'],
            'duration' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:500'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $booking['duration_label'] = $booking['duration'] . ' Bulan';
        $price = $kos->price;
        if (!empty($booking['room_id'])) {
            $selectedRoom = Room::find($booking['room_id']);
            if ($selectedRoom) {
                $price = $selectedRoom->effective_price;
            }
        }

        $booking['subtotal'] = $price * $booking['duration'];
        $booking['admin_fee'] = 25000;
        $booking['total'] = $booking['subtotal'] + $booking['admin_fee'];

        return view('member.booking.payment', compact('kos', 'booking'));
    }

    /**
     * Konfirmasi pembayaran dan proses pelunasan / unggah bukti secara privat.
     */
    public function confirmPayment(Request $request, PaymentGatewayService $gatewayService)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:50'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'invoice_number' => ['nullable', 'string'],
            'payment_proof' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
        ]);

        $invoice = null;
        if (!empty($validated['invoice_id'])) {
            $invoice = Invoice::where('id', $validated['invoice_id'])->where('customer_id', Auth::id())->first();
        } elseif (!empty($validated['invoice_number'])) {
            $invoice = Invoice::where('invoice_number', $validated['invoice_number'])->where('customer_id', Auth::id())->first();
        }

        if (!$invoice) {
            return redirect()->route('member.invoice.index')->with('error', 'Invoice tidak ditemukan atau bukan milik Anda.');
        }

        // Simpan file bukti transfer ke storage privat (bukan public) demi kerahasiaan data finansial
        $path = $request->file('payment_proof')->store('payments', 'local');

        $method = in_array($validated['payment_method'], ['transfer_bank', 'e_wallet', 'virtual_account'])
            ? $validated['payment_method']
            : 'transfer_bank';

        Payment::create([
            'invoice_id' => $invoice->id,
            'payment_code' => 'PAY-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
            'payment_method' => $method,
            'amount' => $invoice->total_amount,
            'payment_proof' => $path,
            'status' => 'pending',
        ]);

        return redirect()->route('member.invoice.show', $invoice->invoice_number)
            ->with('success', 'Bukti transfer berhasil diunggah! Pembayaran Anda sedang diverifikasi oleh pemilik kos.');
    }

    /**
     * Tampilkan berkas bukti transfer privat untuk customer pemilik transaksi.
     */
    public function paymentProof(Payment $payment)
    {
        $invoice = $payment->invoice;
        if (!$invoice || (int) $invoice->customer_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak. Bukti pembayaran ini bukan milik Anda.');
        }

        return $this->servePrivatePaymentProof($payment->payment_proof);
    }

    /**
     * Helper untuk melayani berkas bukti pembayaran secara aman dan backward-compatible.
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

    private function findKos(string $slug): Kos
    {
        return Kos::with('owner')
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();
    }

    /**
     * Halaman profil member.
     */
    public function profile(): View
    {
        return view('member.profile.index', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Halaman daftar invoice member (berdasarkan customer yang sedang login).
     */
    public function invoice(): View
    {
        $invoices = Invoice::with(['booking', 'kos'])
            ->where('customer_id', Auth::id())
            ->latest('id')
            ->get();

        return view('member.invoice.index', compact('invoices'));
    }

    /**
     * Halaman detail invoice member (dengan proteksi otorisasi anti-IDOR).
     */
    public function invoiceDetail(string $nomor): View
    {
        $invoice = Invoice::with(['booking.kos', 'kos', 'customer', 'payments'])
            ->where(function ($query) use ($nomor) {
                $query->where('invoice_number', $nomor);
                if (is_numeric($nomor)) {
                    $query->orWhere('id', $nomor);
                }
            })
            ->firstOrFail();

        // Otorisasi: Customer hanya berhak melihat invoice miliknya sendiri
        if ((int) $invoice->customer_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk melihat invoice ini.');
        }

        return view('member.invoice.show', compact('invoice'));
    }

    /**
     * Halaman notifikasi member (berdasarkan data database nyata).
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
                'icon' => $data['icon'] ?? 'fa-info-circle text-primary',
            ];
        }

        return view('member.notifikasi.index', compact('notifications'));
    }

    /**
     * Kirim ulasan dan rating terverifikasi setelah sewa.
     */
    public function storeReview(Request $request, Booking $booking): RedirectResponse
    {
        if ((int) $booking->customer_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        // Syarat: booking harus sudah lunas/aktif atau selesai
        $isEligible = in_array($booking->status, ['active', 'completed']) || ($booking->invoice && $booking->invoice->status === 'paid');
        if (!$isEligible) {
            return redirect()->back()->with('error', 'Anda hanya dapat memberikan ulasan setelah pembayaran sewa terverifikasi.');
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return redirect()->back()->with('error', 'Anda sudah memberikan ulasan untuk sewa ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        Review::create([
            'user_id' => Auth::id(),
            'kos_id' => $booking->kos_id,
            'booking_id' => $booking->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
        ]);

        return redirect()->back()->with('success', 'Terima kasih! Ulasan Anda telah berhasil dikirim.');
    }

    /**
     * Ajukan jadwal survey kos.
     */
    public function storeSurvey(Request $request, Kos $kos): RedirectResponse
    {
        $validated = $request->validate([
            'survey_date' => ['required', 'date', 'after_or_equal:today'],
            'survey_time' => ['required', 'string', 'max:50'],
            'survey_type' => ['required', 'in:offline,online'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['kos_id'] = $kos->id;
        $validated['customer_id'] = Auth::id();
        $validated['status'] = 'pending';

        Survey::create($validated);

        return redirect()->back()->with('success', 'Jadwal survey berhasil diajukan. Pemilik kos akan segera mengonfirmasi jadwal Anda.');
    }

    /**
     * Ajukan tiket komplain / laporan kerusakan fasilitas.
     */
    public function storeComplaint(Request $request, Kos $kos): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        $activeBooking = Booking::where('customer_id', Auth::id())
            ->where('kos_id', $kos->id)
            ->whereIn('status', ['confirmed', 'active'])
            ->first();

        // Otorisasi server-side: hanya customer yang memiliki booking terkonfirmasi/aktif yang berhak komplain
        if (!$activeBooking) {
            return redirect()->back()->with('error', 'Akses ditolak. Anda hanya dapat mengajukan komplain untuk kos tempat Anda memiliki masa sewa aktif.');
        }

        // Validasi kamar harus milik kos yang bersangkutan
        if (!empty($validated['room_id'])) {
            $roomBelongsToKos = $kos->rooms()->where('id', $validated['room_id'])->exists();
            if (!$roomBelongsToKos) {
                return redirect()->back()->withErrors(['room_id' => 'Kamar yang dipilih tidak terdaftar pada kos ini.'])->withInput();
            }
        }

        Complaint::create([
            'kos_id' => $kos->id,
            'customer_id' => Auth::id(),
            'booking_id' => $activeBooking->id,
            'room_id' => $validated['room_id'] ?? $activeBooking->room_id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'status' => 'submitted',
        ]);

        return redirect()->back()->with('success', 'Laporan Anda telah dikirimkan ke pemilik kos.');
    }

    /**
     * Ajukan perpanjangan masa sewa.
     */
    public function storeExtension(Request $request, Booking $booking): RedirectResponse
    {
        if ((int) $booking->customer_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        if (!in_array($booking->status, ['active', 'confirmed'])) {
            return redirect()->back()->with('error', 'Hanya booking yang aktif yang dapat diperpanjang.');
        }

        // Anti-Spam: Cek apakah sudah ada pengajuan perpanjangan yang masih pending
        $hasPending = LeaseExtension::where('booking_id', $booking->id)
            ->where('status', 'pending')
            ->exists();
        if ($hasPending) {
            return redirect()->back()->with('error', 'Anda masih memiliki pengajuan perpanjangan sewa yang sedang diproses oleh pemilik kos.');
        }

        $validated = $request->validate([
            'duration_months' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $duration = (int) $validated['duration_months'];
        $startDate = Carbon::parse($booking->end_date);
        $endDate = $startDate->copy()->addMonths($duration);
        $totalAmount = (float) $booking->kos_price * $duration;

        LeaseExtension::create([
            'booking_id' => $booking->id,
            'customer_id' => Auth::id(),
            'duration_months' => $duration,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_amount' => $totalAmount,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Pengajuan perpanjangan sewa telah dikirim ke pemilik kos.');
    }

    /**
     * Tandai satu notifikasi sebagai telah dibaca.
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
     * Tandai seluruh notifikasi customer sebagai telah dibaca.
     */
    public function markAllNotificationsAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');
    }
}
