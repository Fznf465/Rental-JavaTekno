<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('vehicle_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('type', 10); // car | bus
            $table->string('plate_number', 20)->nullable()->unique();
            $table->unsignedSmallInteger('capacity');
            $table->json('facilities')->nullable();
            $table->unsignedBigInteger('price_per_day')->nullable(); // dipakai untuk mobil (Rupiah)
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
