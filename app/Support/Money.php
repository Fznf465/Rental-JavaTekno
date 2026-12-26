<?php

namespace App\Support;

class Money
{
    /** 350000 -> "Rp 350.000" */
    public static function rupiah(?int $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }
}
