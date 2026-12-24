<?php

namespace App\Exceptions;

use App\Enums\PaymentStatus;
use DomainException;

/**
 * Kesalahan aturan bisnis pembayaran. Pesannya aman ditampilkan ke customer dan admin.
 */
class PaymentException extends DomainException
{
    public static function invalidFile(): self
    {
        return new self('Bukti pembayaran harus berupa gambar JPG, PNG, atau WEBP.');
    }

    public static function fileTooLarge(): self
    {
        return new self('Ukuran bukti pembayaran maksimal 2 MB.');
    }

    public static function bookingNotPayable(): self
    {
        return new self('Pemesanan ini sudah tidak aktif, sehingga pembayarannya tidak dapat diproses.');
    }

    public static function proofNotAllowed(PaymentStatus $status): self
    {
        return new self(match ($status) {
            PaymentStatus::WaitingVerification => 'Bukti pembayaran sudah dikirim dan sedang diverifikasi.',
            PaymentStatus::Paid => 'Pembayaran sudah lunas.',
            default => 'Bukti pembayaran tidak dapat dikirim untuk pemesanan ini.',
        });
    }

    public static function paymentWindowClosed(): self
    {
        return new self('Batas waktu pembayaran sudah lewat.');
    }

    public static function notWaitingVerification(): self
    {
        return new self('Pembayaran ini tidak sedang menunggu verifikasi.');
    }

    public static function proofMissing(): self
    {
        return new self('Bukti pembayaran belum diunggah atau filenya tidak ditemukan.');
    }

    public static function rejectReasonRequired(): self
    {
        return new self('Alasan penolakan wajib diisi.');
    }
}
