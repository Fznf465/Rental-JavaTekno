<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Models\Vehicle;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request, string $type, CatalogService $catalog): View
    {
        $serviceType = $type === 'bus' ? ServiceType::Bus : ServiceType::Car;

        $data = [
            'type' => $serviceType,
            'vehicles' => $catalog->vehicles($serviceType),
        ];

        if ($serviceType === ServiceType::Bus) {
            // Alur bus: pilih rute, tanggal, lalu jadwal. Masukan yang tidak valid diabaikan (bukan error).
            $routeId = filter_var($request->query('rute'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $routeId = $routeId === false ? null : $routeId;
            $date = $this->validDate($request->query('tanggal'));
            $searched = $routeId !== null || $date !== null;

            $data += [
                'routes' => $catalog->busRoutes(),
                'routeId' => $routeId,
                'date' => $date,
                'searched' => $searched,
                'schedules' => $searched ? $catalog->searchSchedules($routeId, $date) : collect(),
            ];
        }

        return view('catalog.index', $data);
    }

    public function show(Vehicle $vehicle, CatalogService $catalog): View
    {
        abort_unless($vehicle->is_active, 404);

        $vehicle->load('category');

        return view('catalog.show', [
            'vehicle' => $vehicle,
            'schedules' => $vehicle->type === ServiceType::Bus
                ? $catalog->upcomingSchedules($vehicle)
                : collect(),
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $parsed = \DateTime::createFromFormat('Y-m-d', $value);

        return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : null;
    }
}
