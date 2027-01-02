<?php

namespace App\Http\Controllers\Api;

use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\CatalogService;
use App\Support\ApiPresenter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Data baca-saja untuk aplikasi mobile: katalog, jadwal, peta kursi. Logika memakai Service yang sama dengan web. */
class CatalogApiController extends Controller
{
    public function paymentInfo(): JsonResponse
    {
        return response()->json(['data' => ApiPresenter::paymentInfo()]);
    }

    public function vehicles(Request $request, CatalogService $catalog): JsonResponse
    {
        $data = $request->validate(['type' => ['required', 'in:bus,car']]);

        $vehicles = $catalog->vehicles($data['type'] === 'bus' ? ServiceType::Bus : ServiceType::Car);

        return response()->json(['data' => $vehicles->map(fn (Vehicle $v) => ApiPresenter::vehicle($v))->values()]);
    }

    public function vehicle(Vehicle $vehicle, CatalogService $catalog): JsonResponse
    {
        abort_unless($vehicle->is_active, 404);

        $vehicle->load('category');
        $payload = ApiPresenter::vehicle($vehicle);

        // Bus: sertakan jadwal terdekat beserta sisa kursi.
        $payload['schedules'] = $vehicle->type === ServiceType::Bus
            ? $catalog->upcomingSchedules($vehicle)->map(fn (Schedule $s) => ApiPresenter::schedule($s))->values()
            : [];

        return response()->json(['data' => $payload]);
    }

    /** Mobil: rentang tanggal yang sudah terisi, agar aplikasi bisa memberi tahu customer. */
    public function bookedDates(Vehicle $vehicle): JsonResponse
    {
        abort_unless($vehicle->is_active && $vehicle->type === ServiceType::Car, 404);

        $ranges = Booking::active()
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get(['start_date', 'end_date'])
            ->map(fn (Booking $b) => [
                'start_date' => $b->start_date->toDateString(),
                'end_date' => $b->end_date->toDateString(),
            ]);

        return response()->json(['data' => $ranges->values()]);
    }

    /** Rute bus yang punya jadwal terbuka (isi pilihan rute). */
    public function routes(CatalogService $catalog): JsonResponse
    {
        $routes = $catalog->busRoutes()->map(fn ($r) => [
            'id' => $r->id, 'origin' => $r->origin, 'destination' => $r->destination,
        ]);

        return response()->json(['data' => $routes->values()]);
    }

    /** Cari jadwal bus: ?route_id=&date=YYYY-MM-DD (keduanya opsional). */
    public function schedules(Request $request, CatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'route_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $schedules = $catalog->searchSchedules($data['route_id'] ?? null, $data['date'] ?? null);

        return response()->json(['data' => $schedules->map(fn (Schedule $s) => ApiPresenter::schedule($s))->values()]);
    }

    /** Peta kursi satu jadwal: status tiap kursi "available" atau "taken". */
    public function seats(Schedule $schedule, AvailabilityService $availability): JsonResponse
    {
        $schedule->load(['route', 'vehicle']);

        $departure = Carbon::parse($schedule->departure_date->toDateString().' '.$schedule->departure_time);

        abort_unless($schedule->status === 'open' && $schedule->vehicle->is_active && $departure->isFuture(), 404);

        $seats = $availability->seatMap($schedule)->values();
        $schedule->setAttribute('seats_left', $seats->where('status', 'available')->count());

        return response()->json(['data' => [
            'schedule' => ApiPresenter::schedule($schedule),
            'max_seats' => \App\Http\Requests\StoreBusBookingRequest::MAX_SEATS,
            'rows' => $seats->max('row'),
            'cols' => $seats->max('col'),
            'seats' => $seats,
        ]]);
    }
}
