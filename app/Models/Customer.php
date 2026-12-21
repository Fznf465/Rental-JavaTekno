<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'nik_encrypted', 'nik_hash', 'whatsapp', 'email'];

    // KTP disimpan terenkripsi (memakai APP_KEY). Jangan ganti APP_KEY setelah ada data.
    protected $hidden = ['nik_encrypted', 'nik_hash'];

    protected function casts(): array
    {
        return ['nik_encrypted' => 'encrypted'];
    }

    /** Hash tetap untuk pencarian & unique tanpa membuka KTP asli. */
    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    /** Tampilan KTP dimasking, mis. 3201••••••••0042. */
    public function maskedNik(): string
    {
        $nik = (string) $this->nik_encrypted;

        if (strlen($nik) <= 8) {
            return str_repeat('•', strlen($nik));
        }

        return substr($nik, 0, 4).str_repeat('•', strlen($nik) - 8).substr($nik, -4);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
