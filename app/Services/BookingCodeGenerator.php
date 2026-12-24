<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonInterface;
use RuntimeException;

class BookingCodeGenerator
{
    // Tanpa huruf/angka yang mirip (0/O, 1/I) agar mudah dibaca dan dibacakan.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Format: RENT-YYYYMMDD-XXXX */
    public function generate(?CarbonInterface $date = null): string
    {
        $date ??= now();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'RENT-'.$date->format('Ymd').'-'.$this->randomSuffix(4);

            if (! Booking::where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode booking yang unik.');
    }

    private function randomSuffix(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $suffix = '';

        for ($i = 0; $i < $length; $i++) {
            $suffix .= self::ALPHABET[random_int(0, $max)];
        }

        return $suffix;
    }
}
