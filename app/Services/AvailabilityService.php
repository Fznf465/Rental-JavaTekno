<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\Seat;
use Illuminate\Support\Collection;

/**
 * Pertanyaan "tersedia atau tidak" (hanya membaca). Keputusan final tetap
 * diambil BookingService di dalam transaksi, karena data bisa berubah
 * di antara tampilan seat map dan klik checkout.
 */
class AvailabilityService
{
    /**
     * Data seat map untuk satu jadwal.
     *
     * @return Collection<int, array{id:int, number:string, row:int, col:int, status:string}>
     */
    public function seatMap(Schedule $schedule): Collection
    {
        $taken = BookingSeat::where('schedule_id', $schedule->id)->pluck('seat_id')->flip();

        return Seat::where('vehicle_id', $schedule->vehicle_id)
            ->where('is_active', true)
            ->orderBy('row_no')
            ->orderBy('col_no')
            ->get()
            ->map(fn (Seat $seat) => [
                'id' => $seat->id,
                'number' => $seat->seat_number,
                'row' => $seat->row_no,
                'col' => $seat->col_no,
                'status' => $taken->has($seat->id) ? 'taken' : 'available',
            ]);
    }

    public function availableSeatCount(Schedule $schedule): int
    {
        return $this->seatMap($schedule)->where('status', 'available')->count();
    }

    /** Apakah ada booking aktif yang rentang tanggalnya beririsan? */
    public function carHasOverlap(int $vehicleId, string $startDate, string $endDate): bool
    {
        return Booking::active()
            ->where('vehicle_id', $vehicleId)
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->exists();
    }
}
