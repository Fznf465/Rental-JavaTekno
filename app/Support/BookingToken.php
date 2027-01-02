<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Hak akses ke satu pemesanan untuk aplikasi mobile (padanan BookingAccess yang memakai sesi browser).
 *
 * Token = {kode booking + masa berlaku} yang dienkripsi dengan APP_KEY (Crypt). Isinya tidak bisa dibaca
 * atau dipalsukan tanpa APP_KEY, dan hanya berlaku untuk SATU kode booking. Tanpa paket tambahan.
 * Diberikan setelah membuat pemesanan atau lolos Cek Booking (kode + nomor WhatsApp).
 */
class BookingToken
{
    public const VALID_DAYS = 14;

    public static function issue(string $bookingCode): string
    {
        return Crypt::encryptString(json_encode([
            'c' => $bookingCode,
            'e' => now()->addDays(self::VALID_DAYS)->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
    }

    public static function valid(?string $token, string $bookingCode): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return false;
        }

        return is_array($payload)
            && ($payload['c'] ?? null) === $bookingCode
            && is_int($payload['e'] ?? null)
            && $payload['e'] > now()->getTimestamp();
    }
}
