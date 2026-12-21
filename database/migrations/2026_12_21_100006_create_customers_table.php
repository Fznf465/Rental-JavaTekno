<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('nik_encrypted');   // KTP terenkripsi (cast 'encrypted' di model)
            $table->char('nik_hash', 64);    // HMAC-SHA256 untuk pencarian/unik tanpa membuka KTP
            $table->string('whatsapp', 20);
            $table->string('email')->nullable();
            $table->timestamps();

            $table->unique(['whatsapp', 'nik_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
