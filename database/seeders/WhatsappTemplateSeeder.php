<?php

namespace Database\Seeders;

use App\Models\WhatsappTemplate;
use Illuminate\Database\Seeder;

class WhatsappTemplateSeeder extends Seeder
{
    public function run(): void
    {
        // Variabel: {kode} {nama} {total} {jadwal} {kursi} {link_cek}
        $templates = [
            'booking_created' => "Halo {nama}, pemesanan Anda berhasil dibuat.\nKode booking: {kode}\nTotal: {total}\nSilakan lakukan pembayaran dan unggah bukti di {link_cek}.",
            'payment_waiting' => "Halo {nama}, bukti pembayaran untuk {kode} sudah kami terima dan sedang diverifikasi.",
            'payment_verified' => "Halo {nama}, pembayaran {kode} sebesar {total} telah diverifikasi.",
            'booking_confirmed' => "Halo {nama}, pemesanan {kode} dikonfirmasi.\nJadwal: {jadwal}\nKursi: {kursi}\nTiket: {link_cek}",
            'booking_rejected' => "Halo {nama}, mohon maaf pemesanan {kode} tidak dapat kami proses. Silakan hubungi admin untuk informasi lebih lanjut.",
            'booking_expired' => "Halo {nama}, pemesanan {kode} dibatalkan karena melewati batas waktu pembayaran.",
        ];

        foreach ($templates as $key => $message) {
            WhatsappTemplate::firstOrCreate(['key' => $key], ['message' => $message]);
        }
    }
}
