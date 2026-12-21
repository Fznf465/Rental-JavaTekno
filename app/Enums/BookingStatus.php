<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Confirmed => 'Dikonfirmasi',
            self::Ongoing => 'Berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Rejected => 'Ditolak',
        };
    }

    /** Nama token warna di Design-System.md */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed, self::Completed => 'success',
            self::Ongoing => 'info',
            self::Cancelled, self::Rejected => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::Rejected],
            self::Confirmed => [self::Ongoing, self::Cancelled],
            self::Ongoing => [self::Completed],
            self::Completed, self::Cancelled, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Status yang masih menahan kursi / kendaraan. */
    public function holdsInventory(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::Ongoing], true);
    }

    /** @return array<int, string> */
    public static function activeValues(): array
    {
        $active = array_filter(self::cases(), fn (self $s) => $s->holdsInventory());

        return array_values(array_map(fn (self $s) => $s->value, $active));
    }
}
