<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique(); // RENT-YYYYMMDD-XXXX
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 10); // car | bus
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained()->restrictOnDelete(); // hanya bus
            $table->date('start_date');
            $table->date('end_date');
            $table->time('pickup_time')->nullable();
            $table->string('pickup_location');
            $table->string('destination');
            $table->unsignedSmallInteger('passenger_count')->default(1);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total_price');
            $table->string('status', 20)->default('pending');
            $table->dateTime('expires_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['vehicle_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
