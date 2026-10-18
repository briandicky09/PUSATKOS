<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pesanan Baru Masuk',
            'message' => "Pesanan baru #{$this->booking->booking_code} untuk {$this->booking->kos->title} dari {$this->booking->tenant_name}.",
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'kos_id' => $this->booking->kos_id,
            'amount' => $this->booking->total_amount,
            'icon' => 'fa-bell text-primary',
        ];
    }
}
