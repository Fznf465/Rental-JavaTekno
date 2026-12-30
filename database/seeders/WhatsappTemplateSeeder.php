<?php

namespace Database\Seeders;

use App\Models\WhatsappTemplate;
use App\Services\Whatsapp\MessageTemplates;
use Illuminate\Database\Seeder;

class WhatsappTemplateSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate: template yang sudah diedit admin tidak ditimpa; template baru ditambahkan.
        foreach (MessageTemplates::DEFAULTS as $key => $message) {
            WhatsappTemplate::firstOrCreate(['key' => $key], ['message' => $message]);
        }
    }
}
