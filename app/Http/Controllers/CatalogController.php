<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Models\Vehicle;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

class CatalogController extends Controller
{
    public function index(string $type, CatalogService $catalog): View
    {
        $serviceType = $type === 'bus' ? ServiceType::Bus : ServiceType::Car;

        return view('catalog.index', [
            'type' => $serviceType,
            'vehicles' => $catalog->vehicles($serviceType),
        ]);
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
}
