<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form pemesanan bus. Aturan bisnis (kursi masih kosong, jadwal masih buka)
 * tetap diputuskan BookingService di dalam transaksi.
 */
class StoreBusBookingRequest extends FormRequest
{
    public const MAX_SEATS = 6;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Rapikan NIK: pengguna sering mengetik spasi atau titik.
        if (is_string($this->nik)) {
            $this->merge(['nik' => preg_replace('/\D/', '', $this->nik)]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'seats' => ['required', 'array', 'min:1', 'max:'.self::MAX_SEATS],
            'seats.*' => ['integer', 'distinct'],
            'name' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'digits:16'],
            'whatsapp' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (! preg_match('/^62\d{9,13}$/', Phone::normalize((string) $value))) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'seats.required' => 'Pilih minimal satu kursi.',
            'seats.min' => 'Pilih minimal satu kursi.',
            'seats.max' => 'Maksimal '.self::MAX_SEATS.' kursi per pemesanan.',
            'name.required' => 'Nama wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'pickup_location.required' => 'Titik jemput wajib diisi.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['whatsapp' => 'nomor WhatsApp', 'pickup_location' => 'titik jemput'];
    }
}
