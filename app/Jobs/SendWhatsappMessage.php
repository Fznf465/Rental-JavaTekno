<?php

namespace App\Jobs;

use App\Exceptions\WhatsappException;
use App\Models\WhatsappLog;
use App\Services\Whatsapp\GatewayManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Mengirim satu pesan di log. Aman diulang: pesan yang sudah terkirim tidak dikirim lagi. */
class SendWhatsappMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $logId) {}

    /** @return array<int, int> detik antar percobaan */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(GatewayManager $gateways): void
    {
        $log = WhatsappLog::find($this->logId);

        if (! $log || $log->status === 'sent') {
            return;
        }

        try {
            $response = $gateways->driver()->send($log->phone, $log->message);
        } catch (WhatsappException $e) {
            $log->update(['response' => mb_substr($e->getMessage(), 0, 500)]);

            throw $e; // antrean akan mencoba lagi
        }

        $log->update(['status' => 'sent', 'response' => $response, 'sent_at' => now()]);
    }

    /** Dipanggil setelah semua percobaan habis. */
    public function failed(Throwable $e): void
    {
        WhatsappLog::whereKey($this->logId)
            ->where('status', '!=', 'sent')
            ->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
