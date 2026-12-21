<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel `routes`. Dinamai TravelRoute agar tidak bentrok dengan facade Route milik Laravel.
 */
class TravelRoute extends Model
{
    protected $table = 'routes';

    protected $fillable = ['origin', 'destination', 'distance_km', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'route_id');
    }
}
