<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'bus_antar_kota' => ['Bus Antar Kota', 'bus'],
            'bus_pariwisata' => ['Bus Pariwisata', 'bus'],
            'mobil_mpv' => ['Mobil MPV', 'car'],
            'mobil_suv' => ['Mobil SUV', 'car'],
        ];

        $cat = [];
        foreach ($categories as $key => [$name, $type]) {
            $cat[$key] = VehicleCategory::firstOrCreate(
                ['name' => $name, 'service_type' => $type]
            );
        }

        // Bus: 8 baris x 4 kolom = 32 kursi (susunan 2-2), nomor 1..32.
        $buses = [
            ['Bus Executive Java 01', 'bus_antar_kota', 'AB 1001 JT', ['AC', 'Reclining Seat', 'Charger']],
            ['Bus Pariwisata Java 02', 'bus_pariwisata', 'AB 1002 JT', ['AC', 'Karaoke', 'Bagasi Luas']],
        ];

        $busModels = [];
        foreach ($buses as [$name, $catKey, $plate, $facilities]) {
            $bus = Vehicle::firstOrCreate(
                ['plate_number' => $plate],
                [
                    'category_id' => $cat[$catKey]->id,
                    'name' => $name,
                    'type' => 'bus',
                    'capacity' => 32,
                    'facilities' => $facilities,
                    'is_active' => true,
                ]
            );
            $this->makeSeats($bus, rows: 8, cols: 4);
            $busModels[] = $bus;
        }

        $cars = [
            ['Toyota Avanza', 'mobil_mpv', 'AB 2001 JT', 7, 450000, ['AC', 'Audio', 'Bagasi']],
            ['Toyota Innova Reborn', 'mobil_mpv', 'AB 2002 JT', 7, 650000, ['AC', 'Captain Seat', 'USB Charger']],
            ['Toyota Fortuner', 'mobil_suv', 'AB 2003 JT', 7, 1100000, ['AC', 'Leather Seat', 'Sunroof']],
        ];

        foreach ($cars as [$name, $catKey, $plate, $capacity, $price, $facilities]) {
            Vehicle::firstOrCreate(
                ['plate_number' => $plate],
                [
                    'category_id' => $cat[$catKey]->id,
                    'name' => $name,
                    'type' => 'car',
                    'capacity' => $capacity,
                    'price_per_day' => $price,
                    'facilities' => $facilities,
                    'is_active' => true,
                ]
            );
        }

        $routes = [
            ['Yogyakarta', 'Jakarta', 520],
            ['Yogyakarta', 'Surabaya', 330],
            ['Ponorogo', 'Yogyakarta', 240],
        ];

        $routeModels = [];
        foreach ($routes as [$origin, $destination, $km]) {
            $routeModels[] = TravelRoute::firstOrCreate(
                ['origin' => $origin, 'destination' => $destination],
                ['distance_km' => $km, 'is_active' => true]
            );
        }

        // Jadwal demo untuk 14 hari ke depan, relatif terhadap hari ini.
        $fares = [350000, 220000, 180000];
        $times = ['08:00:00', '19:00:00', '13:00:00']; // beda jam agar bus yang sama tidak bentrok
        foreach ($routeModels as $i => $route) {
            $bus = $busModels[$i % count($busModels)];
            for ($d = 1; $d <= 14; $d += 2) {
                Schedule::firstOrCreate(
                    [
                        'vehicle_id' => $bus->id,
                        'departure_date' => now()->addDays($d)->toDateString(),
                        'departure_time' => $times[$i],
                    ],
                    [
                        'route_id' => $route->id,
                        'price_per_seat' => $fares[$i],
                        'status' => 'open',
                    ]
                );
            }
        }
    }

    private function makeSeats(Vehicle $vehicle, int $rows, int $cols): void
    {
        $number = 1;
        for ($row = 1; $row <= $rows; $row++) {
            for ($col = 1; $col <= $cols; $col++) {
                Seat::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'seat_number' => (string) $number],
                    ['row_no' => $row, 'col_no' => $col, 'is_active' => true]
                );
                $number++;
            }
        }
    }
}
