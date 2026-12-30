<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use App\Support\Phone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form sewa mobil. Ketersediaan tanggal diputuskan BookingService di dalam transaksi.
 */
class StoreCarBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->nik)) {
            $this->merge(['nik' => preg_replace('/\D/', '', $this->nik)]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'passenger_count' => ['required', 'integer', 'min:1', function (string $attribute, mixed $value, Closure $fail) {
                $capacity = Vehicle::whereKey($this->input('vehicle_id'))->value('capacity');

                if ($capacity !== null && (int) $value > (int) $capacity) {
                    $fail("Jumlah penumpang melebihi kapasitas mobil ({$capacity} orang).");
                }
            }],
            'name' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'digits:16'],
            'whatsapp' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (! preg_match('/^62\d{9,13}$/', Phone::normalize((string) $value))) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['required', 'string', 'max:200'],
            'destination' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'pickup_time.date_format' => 'Format jam harus JJ:MM, contoh 08:30.',
            'passenger_count.required' => 'Jumlah penumpang wajib diisi.',
            'name.required' => 'Nama wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'pickup_location.required' => 'Lokasi penjemputan wajib diisi.',
            'destination.required' => 'Tujuan wajib diisi.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['whatsapp' => 'nomor WhatsApp', 'pickup_location' => 'lokasi penjemputan'];
    }
}
