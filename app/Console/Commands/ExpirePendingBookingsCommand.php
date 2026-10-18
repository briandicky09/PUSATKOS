<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingBookingsCommand extends Command
{
    protected $signature = 'pusatkos:expire-bookings';
    protected $description = 'Batalkan booking yang melewati batas pembayaran dan bebaskan kamar';

    public function handle(BookingService $bookingService): int
    {
        $expiredBookings = Booking::whereIn('status', ['pending', 'confirmed'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredBookings as $booking) {
            if ($bookingService->expireBooking($booking)) {
                $count++;
            }
        }

        $this->info("Berhasil memproses {$count} booking kedaluwarsa.");

        return self::SUCCESS;
    }
}
