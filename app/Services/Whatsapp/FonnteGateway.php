<?php

namespace App\Services\Whatsapp;

use App\Exceptions\WhatsappException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Pengirim sungguhan lewat Fonnte. Belum diuji dengan akun nyata: cocokkan dengan dokumentasi Fonnte sebelum dipakai. */
class FonnteGateway implements WhatsappGateway
{
    public function send(string $phone, string $message): string
    {
        $token = (string) config('whatsapp.fonnte.token');

        if ($token === '') {
            throw new WhatsappException('FONNTE_TOKEN belum diisi di .env.');
        }

        try {
            $response = Http::withHeaders(['Authorization' => $token])
                ->asForm()
                ->timeout(15)
                ->post((string) config('whatsapp.fonnte.url'), [
                    'target' => $phone,
                    'message' => $message,
                ]);
        } catch (ConnectionException $e) {
            throw new WhatsappException('Tidak dapat terhubung ke layanan WhatsApp.', 0, $e);
        }

        if (! $response->successful() || $response->json('status') !== true) {
            $reason = (string) ($response->json('reason') ?? 'HTTP '.$response->status());

            throw new WhatsappException('Ditolak layanan WhatsApp: '.mb_substr($reason, 0, 200));
        }

        return 'Terkirim lewat Fonnte.';
    }
}
