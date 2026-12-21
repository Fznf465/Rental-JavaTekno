<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code', 'customer_id', 'service_type', 'vehicle_id', 'schedule_id',
        'start_date', 'end_date', 'pickup_time', 'pickup_location', 'destination',
        'passenger_count', 'notes', 'total_price', 'status', 'expires_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'status' => BookingStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'expires_at' => 'datetime',
            'total_price' => 'integer',
        ];
    }

    /** Booking yang masih menahan kursi / kendaraan. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', BookingStatus::activeValues());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function seats(): BelongsToMany
    {
        return $this->belongsToMany(Seat::class, 'booking_seats')->withPivot('schedule_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(BookingStatusLog::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappLog::class);
    }
}
