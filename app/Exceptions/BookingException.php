<?php

namespace App\Exceptions;

use App\Enums\BookingStatus;
use DomainException;

/**
 * Kesalahan aturan bisnis pemesanan. Pesannya aman ditampilkan ke customer.
 */
class BookingException extends DomainException
{
    public static function seatUnavailable(): self
    {
        return new self('Kursi yang dipilih sudah dipesan atau tidak tersedia. Silakan pilih kursi lain.');
    }

    public static function invalidSeats(): self
    {
        return new self('Kursi yang dipilih tidak valid untuk jadwal ini.');
    }

    public static function scheduleClosed(): self
    {
        return new self('Jadwal ini sudah ditutup atau sudah berangkat.');
    }

    public static function vehicleUnavailable(): self
    {
        return new self('Kendaraan tidak tersedia pada tanggal yang dipilih.');
    }

    public static function invalidDates(): self
    {
        return new self('Tanggal tidak valid. Tanggal selesai tidak boleh sebelum tanggal mulai, dan tidak boleh di masa lalu.');
    }

    public static function invalidTransition(BookingStatus $from, BookingStatus $to): self
    {
        return new self("Status pemesanan tidak dapat diubah dari {$from->label()} ke {$to->label()}.");
    }

    public static function paymentNotVerified(): self
    {
        return new self('Pemesanan hanya dapat dikonfirmasi setelah pembayaran diverifikasi lunas.');
    }
}
