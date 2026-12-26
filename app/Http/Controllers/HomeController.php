<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(CatalogService $catalog): View
    {
        return view('home', [
            'buses' => $catalog->vehicles(ServiceType::Bus, 3),
            'cars' => $catalog->vehicles(ServiceType::Car, 3),
        ]);
    }
}
