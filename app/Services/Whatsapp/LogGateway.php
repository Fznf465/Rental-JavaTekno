<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Log;

/** Pengirim palsu untuk pengembangan: hanya mencatat pesan, tidak mengirim apa pun. */
class LogGateway implements WhatsappGateway
{
    public function send(string $phone, string $message): string
    {
        Log::info('[WhatsApp simulasi] ke '.$phone, ['message' => $message]);

        return 'Simulasi: pesan dicatat, tidak dikirim.';
    }
}
