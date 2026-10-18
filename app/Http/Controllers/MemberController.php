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
        $booking = Booking::with(['kos.owner', 'room', 'customer', 'invoice.payments'])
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
     * Konfirmasi pembayaran dan proses pelunasan / unggah bukti.
     */
    public function confirmPayment(Request $request, PaymentGatewayService $gatewayService)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:50'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'invoice_number' => ['nullable', 'string'],
            'payment_proof' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        $invoice = null;
        if (!empty($validated['invoice_id'])) {
            $invoice = Invoice::where('id', $validated['invoice_id'])->where('customer_id', Auth::id())->first();
        } elseif (!empty($validated['invoice_number'])) {
            $invoice = Invoice::where('invoice_number', $validated['invoice_number'])->where('customer_id', Auth::id())->first();
        }

        if ($invoice && $request->hasFile('payment_proof')) {
            $path = $request->file('payment_proof')->store('payments', 'public');
            Payment::create([
                'invoice_id' => $invoice->id,
                'payment_code' => 'PAY-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'payment_method' => $validated['payment_method'],
                'amount' => $invoice->total_amount,
                'payment_proof' => 'storage/' . $path,
                'status' => 'pending',
            ]);

            return redirect()->route('member.invoice.show', $invoice->invoice_number)
                ->with('success', 'Bukti transfer berhasil diunggah! Pembayaran Anda sedang diverifikasi oleh pemilik/admin.');
        }

        return redirect()->route('member.invoice.index')->with('success', 'Booking berhasil dibuat. Silakan ikuti instruksi pembayaran pada invoice Anda.');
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

        Complaint::create([
            'kos_id' => $kos->id,
            'customer_id' => Auth::id(),
            'booking_id' => $activeBooking?->id,
            'room_id' => $validated['room_id'] ?? $activeBooking?->room_id,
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
}
