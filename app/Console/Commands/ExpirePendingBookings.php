<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Batalkan pemesanan pending yang melewati batas waktu pembayaran';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expirePending();

        $this->info("{$count} pemesanan dibatalkan.");

        return self::SUCCESS;
    }
}
