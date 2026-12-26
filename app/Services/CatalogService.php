<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Schedule;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

/**
 * Pertanyaan baca-saja untuk halaman katalog customer.
 */
class CatalogService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * Kendaraan aktif per jenis layanan. Untuk bus, ikut dihitung tarif kursi termurah
     * dari jadwal yang masih terbuka (kolom `min_seat_price`).
     *
     * @return Collection<int, Vehicle>
     */
    public function vehicles(ServiceType $type, ?int $limit = null): Collection
    {
        $query = Vehicle::query()
            ->active()
            ->ofType($type)
            ->with('category')
            ->orderBy('name');

        if ($type === ServiceType::Bus) {
            $query->withMin(
                ['schedules as min_seat_price' => fn ($q) => $this->upcomingOpen($q)],
                'price_per_seat',
            );
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Jadwal bus yang masih bisa dipesan, lengkap dengan sisa kursi (atribut `seats_left`).
     *
     * @return Collection<int, Schedule>
     */
    public function upcomingSchedules(Vehicle $vehicle, int $limit = 10): Collection
    {
        $query = $vehicle->schedules()->with('route');
        $this->upcomingOpen($query);

        return $query
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->limit($limit * 2) // cadangan: jadwal hari ini yang jamnya sudah lewat disaring di bawah
            ->get()
            ->filter(fn (Schedule $s) => $this->departure($s)->isFuture())
            ->take($limit)
            ->values()
            ->each(fn (Schedule $s) => $s->setAttribute('seats_left', $this->availability->availableSeatCount($s)));
    }

    /** @param  Builder|Relation  $query */
    private function upcomingOpen($query)
    {
        return $query->where('status', 'open')->whereDate('departure_date', '>=', today());
    }

    private function departure(Schedule $schedule): Carbon
    {
        return Carbon::parse($schedule->departure_date->toDateString().' '.$schedule->departure_time);
    }
}
