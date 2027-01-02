<?php

namespace App\Services\Whatsapp;

use App\Jobs\SendWhatsappMessage;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\WhatsappLog;
use App\Models\WhatsappTemplate;
use App\Support\Money;

/** Menyusun pesan dari template, mencatatnya di log, lalu menyerahkan pengiriman ke antrean. */
class WhatsappNotifier
{
    /**
     * Pesan yang menyampaikan penolakan atau pembatalan. Bila alasan ada dan template tidak
     * memakai {alasan}, baris "Alasan: ..." ditambahkan otomatis, sehingga template lama
     * di database tidak perlu diubah satu per satu.
     */
    private const REASON_KEYS = ['payment_rejected', 'booking_rejected', 'booking_cancelled'];

    public function queue(Booking $booking, string $key): ?WhatsappLog
    {
        $template = WhatsappTemplate::where('key', $key)->value('message')
            ?? MessageTemplates::DEFAULTS[$key]
            ?? null;

        if ($template === null) {
            return null;
        }

        $booking->loadMissing(['customer', 'schedule.route', 'seats']);

        $message = strtr($template, $this->variables($booking, $key));
        $reason = $this->reason($booking, $key);

        if ($reason !== '' && in_array($key, self::REASON_KEYS, true) && ! str_contains($template, '{alasan}')) {
            $message .= "\nAlasan: ".$reason;
        }

        $log = WhatsappLog::create([
            'booking_id' => $booking->id,
            'phone' => $booking->customer->whatsapp,
            'message' => $message,
            'status' => 'queued',
        ]);

        SendWhatsappMessage::dispatch($log->id);

        return $log;
    }

    /**
     * Alasan penolakan atau pembatalan. Dibaca langsung dari database (bukan dari objek yang
     * dibawa event) agar selalu nilai terbaru yang sudah tersimpan.
     */
    private function reason(Booking $booking, ?string $key): string
    {
        $reason = $key === 'payment_rejected'
            ? Payment::where('booking_id', $booking->id)->value('reject_reason')
            : Booking::whereKey($booking->id)->value('cancel_reason');

        return trim((string) $reason);
    }

    /** @return array<string, string> */
    public function variables(Booking $booking, ?string $key = null): array
    {
        $reason = $this->reason($booking, $key);

        $seats = $booking->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->implode(', ');

        if ($booking->schedule) {
            $jadwal = $booking->schedule->route->origin.' → '.$booking->schedule->route->destination.', '
                .$booking->start_date->translatedFormat('d M Y').' '.substr((string) $booking->pickup_time, 0, 5);
        } else {
            $jadwal = $booking->start_date->translatedFormat('d M Y').' – '.$booking->end_date->translatedFormat('d M Y');
        }

        return [
            '{kode}' => $booking->booking_code,
            '{nama}' => $booking->customer->name,
            '{total}' => Money::rupiah($booking->total_price),
            '{jadwal}' => $jadwal,
            '{kursi}' => $seats !== '' ? $seats : '-',
            '{alasan}' => $reason !== '' ? $reason : '-',
            // Tiket butuh kode + nomor WA, jadi tautannya ke halaman Cek Booking.
            '{link_cek}' => url('/cek-booking'),
        ];
    }
}
