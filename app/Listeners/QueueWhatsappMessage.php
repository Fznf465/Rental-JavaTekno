<?php

namespace App\Listeners;

use App\Events\BookingNotificationRequested;
use App\Models\Booking;
use App\Services\Whatsapp\WhatsappNotifier;
use Throwable;

class QueueWhatsappMessage
{
    public function __construct(private readonly WhatsappNotifier $notifier) {}

    public function handle(BookingNotificationRequested $event): void
    {
        try {
            $booking = Booking::find($event->bookingId);

            if ($booking) {
                $this->notifier->queue($booking, $event->key);
            }
        } catch (Throwable $e) {
            // Notifikasi tidak boleh menggagalkan pemesanan atau pembayaran: catat, lalu lanjut.
            report($e);
        }
    }
}
