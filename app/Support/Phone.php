<?php

namespace App\Support;

class Phone
{
    /**
     * Samakan format nomor WhatsApp ke 62xxxxxxxxxx (tanpa +, spasi, atau strip).
     * 0812-3456-7890 / +62 812 3456 7890 / 812... semuanya menjadi 62812...
     */
    public static function normalize(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}
