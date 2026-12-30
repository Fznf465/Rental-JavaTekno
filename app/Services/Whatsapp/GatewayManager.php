<?php

namespace App\Services\Whatsapp;

use InvalidArgumentException;

/** Memilih pengirim sesuai WHATSAPP_DRIVER. */
class GatewayManager
{
    public function driver(): WhatsappGateway
    {
        $name = (string) config('whatsapp.driver', 'log');

        return match ($name) {
            'log' => new LogGateway,
            'fonnte' => new FonnteGateway,
            default => throw new InvalidArgumentException("WHATSAPP_DRIVER tidak dikenal: {$name}"),
        };
    }
}
