<?php

namespace App\Services\Whatsapp;

use App\Jobs\SendWhatsappMessage;
use App\Models\Booking;
use App\Models\WhatsappLog;
use App\Models\WhatsappTemplate;
use App\Support\Money;

/** Menyusun pesan dari template, mencatatnya di log, lalu menyerahkan pengiriman ke antrean. */
class WhatsappNotifier
{
    public function queue(Booking $booking, string $key): ?WhatsappLog
    {
        $template = WhatsappTemplate::where('key', $key)->value('message')
            ?? MessageTemplates::DEFAULTS[$key]
            ?? null;

        if ($template === null) {
            return null;
        }

        $booking->loadMissing(['customer', 'schedule.route', 'seats']);

        $log = WhatsappLog::create([
            'booking_id' => $booking->id,
            'phone' => $booking->customer->whatsapp,
            'message' => strtr($template, $this->variables($booking)),
            'status' => 'queued',
        ]);

        SendWhatsappMessage::dispatch($log->id);

        return $log;
    }

    /** @return array<string, string> */
    public function variables(Booking $booking): array
    {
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
            // Tiket butuh kode + nomor WA, jadi tautannya ke halaman Cek Booking.
            '{link_cek}' => url('/cek-booking'),
        ];
    }
}
