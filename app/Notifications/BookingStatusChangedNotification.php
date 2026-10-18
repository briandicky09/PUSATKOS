<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking, public string $action)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statusText = match ($this->action) {
            'approved' => 'telah disetujui oleh pemilik. Silakan selesaikan pembayaran.',
            'rejected' => 'ditolak oleh pemilik. Alasan: ' . ($this->booking->rejection_reason ?? '-'),
            'paid' => 'telah lunas dan kamar Anda siap ditempati!',
            'cancelled' => 'telah dibatalkan.',
            default => 'mengalami perubahan status: ' . $this->booking->status_label,
        };

        $icon = match ($this->action) {
            'approved' => 'fa-check-circle text-success',
            'rejected' => 'fa-times-circle text-danger',
            'paid' => 'fa-money-bill-wave text-success',
            default => 'fa-info-circle text-info',
        };

        return [
            'title' => 'Pembaruan Status Booking',
            'message' => "Booking #{$this->booking->booking_code} {$statusText}",
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'kos_id' => $this->booking->kos_id,
            'action' => $this->action,
            'icon' => $icon,
        ];
    }
}
