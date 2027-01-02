<?php

namespace App\Services\Whatsapp;

/**
 * Isi bawaan template. Dipakai seeder dan sebagai cadangan bila template belum ada di database.
 * Variabel: {kode} {nama} {total} {jadwal} {kursi} {link_cek} {alasan}
 * {alasan} = alasan tolak bukti, tolak pemesanan, atau pembatalan. Bila tidak dipakai di template penolakan/pembatalan,
 * baris "Alasan: ..." ditambahkan otomatis oleh WhatsappNotifier.
 */
class MessageTemplates
{
    public const DEFAULTS = [
        'booking_created' => "Halo {nama}, pemesanan Anda berhasil dibuat.\nKode booking: {kode}\nTotal: {total}\nSilakan lakukan pembayaran dan unggah bukti. Cek status di {link_cek}.",
        'payment_waiting' => 'Halo {nama}, bukti pembayaran untuk {kode} sudah kami terima dan sedang diverifikasi.',
        'payment_verified' => 'Halo {nama}, pembayaran {kode} sebesar {total} telah diverifikasi.',
        'payment_rejected' => 'Halo {nama}, bukti pembayaran {kode} belum dapat kami terima. Silakan unggah ulang bukti yang jelas lewat {link_cek}.',
        'booking_confirmed' => "Halo {nama}, pemesanan {kode} dikonfirmasi.\nJadwal: {jadwal}\nKursi: {kursi}\nTiket: {link_cek}",
        'booking_rejected' => 'Halo {nama}, mohon maaf pemesanan {kode} tidak dapat kami proses. Silakan hubungi admin untuk informasi lebih lanjut.',
        'booking_cancelled' => 'Halo {nama}, pemesanan {kode} telah dibatalkan.',
        'booking_expired' => 'Halo {nama}, pemesanan {kode} dibatalkan karena melewati batas waktu pembayaran.',
    ];

    /** Nama tampilan untuk admin. */
    public const LABELS = [
        'booking_created' => 'Pemesanan dibuat',
        'payment_waiting' => 'Bukti diterima',
        'payment_verified' => 'Pembayaran lunas',
        'payment_rejected' => 'Bukti ditolak',
        'booking_confirmed' => 'Pemesanan dikonfirmasi',
        'booking_rejected' => 'Pemesanan ditolak',
        'booking_cancelled' => 'Pemesanan dibatalkan',
        'booking_expired' => 'Pemesanan kedaluwarsa',
    ];
}
