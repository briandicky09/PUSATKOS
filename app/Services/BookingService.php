<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Kos;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Durasi kedaluwarsa pembayaran setelah disetujui (dalam jam).
     */
    public const PAYMENT_EXPIRY_HOURS = 24;

    /**
     * Buat booking baru dengan validasi ketersediaan kamar dan pencegahan double booking.
     */
    public function createBooking(array $data, Kos $kos, int $customerId): Booking
    {
        return DB::transaction(function () use ($data, $kos, $customerId) {
            $startDate = Carbon::parse($data['start_date']);
            $durationMonths = (int) $data['duration_months'];
            $endDate = $startDate->copy()->addMonths($durationMonths);

            $roomId = !empty($data['room_id']) ? (int) $data['room_id'] : null;
            $room = null;

            if ($roomId) {
                // Lock room record for concurrency protection
                $room = Room::where('id', $roomId)
                    ->where('kos_id', $kos->id)
                    ->lockForUpdate()
                    ->first();

                if (!$room) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Kamar yang dipilih tidak ditemukan pada properti ini.',
                    ]);
                }

                // Cek status kamar saat ini
                if ($room->status !== 'available') {
                    throw ValidationException::withMessages([
                        'room_id' => "Kamar {$room->room_number} saat ini sedang {$room->status_label} dan tidak dapat dipesan.",
                    ]);
                }

                // Cek bentrok periode booking aktif pada kamar yang sama
                $hasOverlap = Booking::where('room_id', $room->id)
                    ->whereIn('status', ['pending', 'confirmed', 'active'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate])
                            ->orWhere(function ($q) use ($startDate, $endDate) {
                                $q->where('start_date', '<=', $startDate)
                                    ->where('end_date', '>=', $endDate);
                            });
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($hasOverlap) {
                    throw ValidationException::withMessages([
                        'room_id' => "Kamar {$room->room_number} telah dipesan oleh pengguna lain pada periode tersebut.",
                    ]);
                }

                $kosPrice = $room->effective_price;
            } else {
                $kosPrice = (float) $kos->price;
            }

            $subtotal = $kosPrice * $durationMonths;
            $adminFee = Booking::DEFAULT_ADMIN_FEE;
            $totalAmount = $subtotal + $adminFee;

            $booking = Booking::create([
                'customer_id' => $customerId,
                'kos_id' => $kos->id,
                'room_id' => $room?->id,
                'booking_code' => Booking::generateBookingCode(),
                'tenant_name' => $data['tenant_name'],
                'tenant_phone' => $data['tenant_phone'],
                'tenant_email' => $data['tenant_email'],
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'duration_months' => $durationMonths,
                'kos_price' => $kosPrice,
                'subtotal' => $subtotal,
                'admin_fee' => $adminFee,
                'total_amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
                'expires_at' => null, // diaktifkan saat disetujui owner
            ]);

            // Jika kamar dipilih, kunci sementara status kamar menjadi booked
            if ($room) {
                $room->update(['status' => 'booked']);
            }

            // Terbitkan invoice otomatis
            Invoice::createFromBooking($booking);

            return $booking;
        });
    }

    /**
     * Owner menyetujui booking.
     */
    public function approveBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            // Lock booking for update
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (!$booking->canBeApproved()) {
                throw new \DomainException('Booking ini tidak dapat disetujui karena statusnya ' . $booking->status_label);
            }

            $expiresAt = now()->addHours(self::PAYMENT_EXPIRY_HOURS);

            $booking->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            // Pastikan invoice jatuh tempo disesuaikan dengan batas pembayaran
            if ($booking->invoice) {
                $booking->invoice->update([
                    'due_date' => $expiresAt->toDateString(),
                ]);
            }

            // Pastikan kamar berstatus booked
            if ($booking->room) {
                $booking->room->update(['status' => 'booked']);
            }

            return $booking;
        });
    }

    /**
     * Owner menolak booking.
     */
    public function rejectBooking(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (!$booking->canBeRejected()) {
                throw new \DomainException('Booking ini tidak dapat ditolak karena statusnya ' . $booking->status_label);
            }

            $booking->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            if ($booking->invoice && $booking->invoice->status === 'unpaid') {
                $booking->invoice->update(['status' => 'cancelled']);
            }

            // Lepaskan kamar kembali ke available jika tidak ada booking lain
            if ($booking->room) {
                $hasOtherActiveBooking = Booking::where('room_id', $booking->room_id)
                    ->where('id', '!=', $booking->id)
                    ->whereIn('status', ['confirmed', 'active'])
                    ->exists();

                if (!$hasOtherActiveBooking) {
                    $booking->room->update(['status' => 'available']);
                }
            }

            return $booking;
        });
    }

    /**
     * Verifikasi pembayaran sah dan aktifkan sewa kamar.
     */
    public function processPaymentSuccess(Invoice $invoice, string $paymentMethod, ?string $channel = null, ?string $trxId = null, ?string $proof = null): Payment
    {
        return DB::transaction(function () use ($invoice, $paymentMethod, $channel, $trxId, $proof) {
            $invoice = Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                // Idempotensi: jika sudah lunas, jangan proses ulang
                return $invoice->payments()->where('status', 'success')->firstOrFail();
            }

            // Normalisasi payment method agar sesuai enum DB
            $normalizedMethod = match(strtolower($paymentMethod)) {
                'e_wallet', 'gopay', 'shopeepay', 'dana', 'ovo', 'qris' => 'e_wallet',
                'virtual_account', 'va', 'echannel' => 'virtual_account',
                default => 'transfer_bank',
            };

            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'payment_code' => 'PAY-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'payment_method' => $normalizedMethod,
                'payment_channel' => $channel,
                'transaction_id' => $trxId,
                'amount' => $invoice->total_amount,
                'payment_proof' => $proof,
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
            }

            return $payment;
        });
    }

    /**
     * Batalkan booking yang kadaluarsa batas pembayarannya.
     */
    public function expireBooking(Booking $booking): bool
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (!in_array($booking->status, ['pending', 'confirmed'])) {
                return false;
            }

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'rejection_reason' => 'Batas waktu pembayaran telah kedaluwarsa.',
            ]);

            if ($booking->invoice && $booking->invoice->status === 'unpaid') {
                $booking->invoice->update(['status' => 'expired']);
            }

            if ($booking->room) {
                $hasOtherActive = Booking::where('room_id', $booking->room_id)
                    ->where('id', '!=', $booking->id)
                    ->whereIn('status', ['confirmed', 'active'])
                    ->exists();

                if (!$hasOtherActive) {
                    $booking->room->update(['status' => 'available']);
                }
            }

            return true;
        });
    }

    /**
     * Batalkan booking secara manual oleh user atau owner.
     */
    public function cancelBooking(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (!in_array($booking->status, ['pending', 'confirmed'])) {
                throw new \DomainException('Booking aktif atau yang sudah selesai tidak dapat dibatalkan.');
            }

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'rejection_reason' => $reason,
            ]);

            if ($booking->invoice && $booking->invoice->status === 'unpaid') {
                $booking->invoice->update(['status' => 'cancelled']);
            }

            if ($booking->room) {
                $hasOtherActiveBooking = Booking::where('room_id', $booking->room_id)
                    ->where('id', '!=', $booking->id)
                    ->whereIn('status', ['confirmed', 'active'])
                    ->exists();

                if (!$hasOtherActiveBooking) {
                    $booking->room->update(['status' => 'available']);
                }
            }

            return $booking;
        });
    }
}
