<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Exceptions\SeatLayoutException;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/**
 * Membuat (atau membuat ulang) kursi bus dari jumlah baris dan kolom.
 * Nomor kursi berurutan per baris: baris 1 = 1..kolom, baris 2 = kolom+1.., dst.
 */
class SeatLayoutService
{
    public const MAX_ROWS = 15;

    public const MAX_COLS = 6;

    /**
     * @return int jumlah kursi yang dibuat
     *
     * @throws SeatLayoutException
     */
    public function generate(Vehicle $vehicle, int $rows, int $cols): int
    {
        if ($vehicle->type !== ServiceType::Bus) {
            throw SeatLayoutException::notBus();
        }

        if ($rows < 1 || $rows > self::MAX_ROWS || $cols < 1 || $cols > self::MAX_COLS) {
            throw SeatLayoutException::invalidSize(self::MAX_ROWS, self::MAX_COLS);
        }

        return DB::transaction(function () use ($vehicle, $rows, $cols) {
            $existing = Seat::where('vehicle_id', $vehicle->id)->pluck('id');

            // Kursi yang pernah dipesan tidak boleh dihapus: riwayat pemesanan merujuk kursi itu.
            if ($existing->isNotEmpty() && BookingSeat::whereIn('seat_id', $existing)->exists()) {
                throw SeatLayoutException::inUse();
            }

            Seat::where('vehicle_id', $vehicle->id)->delete();

            $now = now();
            $number = 1;
            $records = [];

            for ($row = 1; $row <= $rows; $row++) {
                for ($col = 1; $col <= $cols; $col++) {
                    $records[] = [
                        'vehicle_id' => $vehicle->id,
                        'seat_number' => (string) $number++,
                        'row_no' => $row,
                        'col_no' => $col,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            Seat::insert($records);
            $vehicle->update(['capacity' => count($records)]);

            return count($records);
        });
    }
}
