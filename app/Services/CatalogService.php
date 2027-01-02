<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Schedule;
use App\Models\TravelRoute;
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

    /**
     * Cari jadwal bus berdasarkan rute dan/atau tanggal (alur: rute, tanggal, jadwal, kursi).
     * Hanya bus aktif, rute aktif, jadwal terbuka yang belum berangkat.
     *
     * @return Collection<int, Schedule>
     */
    public function searchSchedules(?int $routeId, ?string $date, int $limit = 30): Collection
    {
        $query = Schedule::query()
            ->with(['route', 'vehicle'])
            ->whereHas('vehicle', fn ($q) => $q->active()->ofType(ServiceType::Bus))
            ->whereHas('route', fn ($q) => $q->where('is_active', true));

        $this->upcomingOpen($query);

        if ($routeId !== null) {
            $query->where('route_id', $routeId);
        }

        if ($date !== null) {
            $query->whereDate('departure_date', $date);
        }

        return $query
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->limit($limit * 2)
            ->get()
            ->filter(fn (Schedule $s) => $this->departure($s)->isFuture())
            ->take($limit)
            ->values()
            ->each(fn (Schedule $s) => $s->setAttribute('seats_left', $this->availability->availableSeatCount($s)));
    }

    /**
     * Rute aktif yang punya jadwal bus terbuka (isi pilihan "Rute" di form pencarian).
     *
     * @return Collection<int, TravelRoute>
     */
    public function busRoutes(): Collection
    {
        $routeIds = Schedule::query()
            ->whereHas('vehicle', fn ($q) => $q->active()->ofType(ServiceType::Bus))
            ->where('status', 'open')
            ->whereDate('departure_date', '>=', today())
            ->select('route_id');

        return TravelRoute::query()
            ->where('is_active', true)
            ->whereIn('id', $routeIds)
            ->orderBy('origin')
            ->orderBy('destination')
            ->get();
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
