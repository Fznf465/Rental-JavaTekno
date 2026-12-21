<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStatusLog extends Model
{
    // Tabel hanya punya created_at (log tidak pernah diubah).
    const UPDATED_AT = null;

    protected $fillable = [
        'booking_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => BookingStatus::class,
            'to_status' => BookingStatus::class,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
