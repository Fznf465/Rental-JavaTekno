<?php

namespace App\Enums;

enum ServiceType: string
{
    case Car = 'car';
    case Bus = 'bus';

    public function label(): string
    {
        return match ($this) {
            self::Car => 'Mobil',
            self::Bus => 'Bus',
        };
    }
}
