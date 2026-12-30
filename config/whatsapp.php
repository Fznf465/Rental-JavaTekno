<?php

/*
 * Pengiriman WhatsApp.
 *   driver "log"    : tidak mengirim ke mana pun; pesan hanya dicatat (aman untuk pengembangan dan demo)
 *   driver "fonnte" : kirim sungguhan lewat layanan Fonnte (butuh akun dan token)
 *
 * Token adalah rahasia: isi hanya di .env, jangan pernah di kode atau repository.
 */
return [
    'driver' => env('WHATSAPP_DRIVER', 'log'),

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
    ],
];
