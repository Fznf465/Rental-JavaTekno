<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->date('departure_date');
            $table->time('departure_time');
            $table->unsignedBigInteger('price_per_seat'); // tarif per kursi (Rupiah)
            $table->string('status', 10)->default('open'); // open | closed | departed
            $table->timestamps();

            $table->unique(['vehicle_id', 'departure_date', 'departure_time']);
            $table->index(['route_id', 'departure_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
