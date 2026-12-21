<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum dibayar',
            self::WaitingVerification => 'Menunggu verifikasi',
            self::Paid => 'Lunas',
            self::Rejected => 'Bukti ditolak',
            self::Expired => 'Kedaluwarsa',
        };
    }

    /** Nama token warna di Design-System.md */
    public function color(): string
    {
        return match ($this) {
            self::Unpaid, self::WaitingVerification => 'warning',
            self::Paid => 'success',
            self::Rejected, self::Expired => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Unpaid => [self::WaitingVerification, self::Expired],
            self::WaitingVerification => [self::Paid, self::Rejected],
            self::Rejected => [self::WaitingVerification, self::Expired], // customer upload ulang
            self::Paid, self::Expired => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
