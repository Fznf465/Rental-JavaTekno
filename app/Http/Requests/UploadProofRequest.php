<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tahap pertama di sisi HTTP. PaymentService memeriksa ulang (defense in depth).
 */
class UploadProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Kepemilikan pemesanan diperiksa di controller (kode booking + nomor WA / sesi checkout).
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'proof.required' => 'Pilih gambar bukti pembayaran terlebih dahulu.',
            'proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof.mimes' => 'Format bukti harus JPG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ];
    }
}
