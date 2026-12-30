<?php

namespace App\Exceptions;

use DomainException;

/** Kesalahan aturan tata letak kursi. Pesannya aman ditampilkan ke admin. */
class SeatLayoutException extends DomainException
{
    public static function notBus(): self
    {
        return new self('Tata letak kursi hanya untuk bus.');
    }

    public static function invalidSize(int $maxRows, int $maxCols): self
    {
        return new self("Jumlah baris 1-{$maxRows} dan jumlah kolom 1-{$maxCols}.");
    }

    public static function inUse(): self
    {
        return new self('Kursi bus ini sudah pernah dipesan, sehingga tata letaknya tidak dapat diubah. Buat bus baru bila perlu.');
    }
}
