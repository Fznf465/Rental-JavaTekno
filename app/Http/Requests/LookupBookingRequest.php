<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->booking_code)) {
            $this->merge(['booking_code' => strtoupper(trim($this->booking_code))]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'booking_code' => ['required', 'string', 'max:30'],
            'whatsapp' => ['required', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'booking_code.required' => 'Kode booking wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ];
    }
}
