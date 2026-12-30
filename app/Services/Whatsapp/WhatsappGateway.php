<?php

namespace App\Services\Whatsapp;

use App\Exceptions\WhatsappException;

/** Kontrak pengirim WhatsApp. Layanan pengirim bisa diganti tanpa mengubah kode lain. */
interface WhatsappGateway
{
    /**
     * @param  string  $phone  format 62xxxxxxxxxx
     * @return string ringkasan respons untuk dicatat di log
     *
     * @throws WhatsappException
     */
    public function send(string $phone, string $message): string;
}
