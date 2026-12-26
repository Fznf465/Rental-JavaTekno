<?php

namespace App\Support;

/**
 * Customer tidak punya akun. "Hak akses" ke sebuah pemesanan disimpan di sesi browser:
 * diberikan setelah membuat pemesanan, atau setelah lolos Cek Booking (kode + nomor WA).
 */
class BookingAccess
{
    private const KEY = 'booking_access';

    public static function grant(string $bookingCode): void
    {
        $codes = session(self::KEY, []);
        $codes[$bookingCode] = true;

        session([self::KEY => $codes]);
    }

    public static function has(string $bookingCode): bool
    {
        return isset(session(self::KEY, [])[$bookingCode]);
    }
}
