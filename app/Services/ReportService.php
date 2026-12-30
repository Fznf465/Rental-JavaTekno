<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Angka untuk dashboard dan laporan (hanya membaca).
 *
 * Definisi "pendapatan": total harga pemesanan yang SUDAH DIKONFIRMASI
 * (status confirmed, ongoing, atau completed), dihitung pada tanggal pemesanan dibuat.
 * Pemesanan menunggu, dibatalkan, atau ditolak tidak dihitung.
 */
class ReportService
{
    public const MAX_DAYS = 92;

    /** Status yang dihitung sebagai pendapatan. */
    public const REVENUE_STATUSES = [
        BookingStatus::Confirmed,
        BookingStatus::Ongoing,
        BookingStatus::Completed,
    ];

    /**
     * Rapikan rentang tanggal dari filter: bawaan awal bulan sampai hari ini,
     * tanggal terbalik ditukar, dan rentang dibatasi MAX_DAYS hari.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} awal hari dan akhir hari
     */
    public function range(?string $from, ?string $to): array
    {
        $start = $this->parse($from) ?? CarbonImmutable::now()->startOfMonth();
        $end = $this->parse($to) ?? CarbonImmutable::now();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $start = $start->startOfDay();
        $end = $end->endOfDay();

        if ($start->diffInDays($end) >= self::MAX_DAYS) {
            $start = $end->subDays(self::MAX_DAYS - 1)->startOfDay();
        }

        return [$start, $end];
    }

    /**
     * @return array{bookings:int, revenue:int, bus:int, car:int, cancelled:int, waiting_verification:int, active:int}
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $inRange = Booking::query()->whereBetween('created_at', [$from, $to]);

        $revenueQuery = (clone $inRange)->whereIn('status', $this->revenueValues());

        return [
            'bookings' => (clone $inRange)->count(),
            'revenue' => (int) $revenueQuery->sum('total_price'),
            'bus' => (clone $inRange)->where('service_type', ServiceType::Bus->value)->count(),
            'car' => (clone $inRange)->where('service_type', ServiceType::Car->value)->count(),
            'cancelled' => (clone $inRange)->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])->count(),
            // Dua angka berikut adalah kondisi saat ini, tidak terpengaruh rentang tanggal.
            'waiting_verification' => Payment::where('status', PaymentStatus::WaitingVerification->value)->count(),
            'active' => Booking::whereIn('status', BookingStatus::activeValues())->count(),
        ];
    }

    /**
     * Pendapatan per hari; hari tanpa pendapatan tetap muncul dengan nilai 0.
     *
     * @return array<string, int> tanggal (Y-m-d) => rupiah
     */
    public function revenueByDay(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = [];

        for ($day = $from->startOfDay(); $day->lte($to); $day = $day->addDay()) {
            $days[$day->toDateString()] = 0;
        }

        Booking::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', $this->revenueValues())
            ->get(['created_at', 'total_price'])
            ->each(function (Booking $booking) use (&$days) {
                $key = $booking->created_at->toDateString();

                if (array_key_exists($key, $days)) {
                    $days[$key] += $booking->total_price;
                }
            });

        return $days;
    }

    /** @return array<int, string> */
    public function revenueValues(): array
    {
        return array_map(fn (BookingStatus $s) => $s->value, self::REVENUE_STATUSES);
    }

    private function parse(?string $value): ?CarbonImmutable
    {
        if (blank($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
