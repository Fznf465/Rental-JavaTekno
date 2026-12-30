<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/** "Pelanggan perlu diberi tahu soal pemesanan ini" ($key = kunci template). */
class BookingNotificationRequested
{
    public function __construct(public readonly int $bookingId, public readonly string $key) {}

    /**
     * Dikirim setelah transaksi database commit, supaya pesan tidak pernah terkirim
     * untuk perubahan yang akhirnya dibatalkan (rollback).
     */
    public static function afterCommit(Booking $booking, string $key): void
    {
        $id = $booking->id;

        DB::afterCommit(fn () => event(new self($id, $key)));
    }
}
