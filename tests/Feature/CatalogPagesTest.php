<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        // Halaman memakai @vite; di test tidak perlu hasil build npm.
        $this->withoutVite();
    }

    private function makeBus(array $overrides = []): Vehicle
    {
        $category = VehicleCategory::firstOrCreate(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);

        return Vehicle::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Bus Uji',
            'type' => 'bus',
            'plate_number' => 'B 1 UJI',
            'capacity' => 2,
            'facilities' => ['AC', 'Charger'],
            'is_active' => true,
        ], $overrides));
    }

    private function makeCar(array $overrides = []): Vehicle
    {
        $category = VehicleCategory::firstOrCreate(['name' => 'Mobil MPV', 'service_type' => 'car']);

        return Vehicle::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Mobil Uji',
            'type' => 'car',
            'plate_number' => 'M 1 UJI',
            'capacity' => 7,
            'price_per_day' => 450000,
            'is_active' => true,
        ], $overrides));
    }

    private function makeSchedule(Vehicle $bus, string $date, string $time = '08:00:00'): Schedule
    {
        $route = TravelRoute::firstOrCreate(
            ['origin' => 'Yogyakarta', 'destination' => 'Jakarta'],
            ['distance_km' => 520],
        );

        return Schedule::create([
            'vehicle_id' => $bus->id,
            'route_id' => $route->id,
            'departure_date' => $date,
            'departure_time' => $time,
            'price_per_seat' => 350000,
            'status' => 'open',
        ]);
    }

    public function test_home_shows_only_active_vehicles(): void
    {
        $this->makeBus(['name' => 'Bus Tampil']);
        $this->makeBus(['name' => 'Bus Tersembunyi', 'plate_number' => 'B 2 UJI', 'is_active' => false]);
        $this->makeCar(['name' => 'Mobil Tampil']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bus Tampil')
            ->assertSee('Mobil Tampil')
            ->assertDontSee('Bus Tersembunyi');
    }

    public function test_catalog_lists_only_the_requested_type(): void
    {
        $this->makeBus(['name' => 'Bus Uji Satu']);
        $this->makeCar(['name' => 'Mobil Uji Satu']);

        $this->get('/layanan/bus')->assertOk()->assertSee('Bus Uji Satu')->assertDontSee('Mobil Uji Satu');
        $this->get('/layanan/mobil')->assertOk()->assertSee('Mobil Uji Satu')->assertDontSee('Bus Uji Satu');
    }

    public function test_unknown_catalog_type_is_not_found(): void
    {
        $this->get('/layanan/kapal')->assertNotFound();
    }

    public function test_bus_detail_lists_upcoming_schedules_with_remaining_seats(): void
    {
        $bus = $this->makeBus();
        $seats = collect([1, 2])->map(fn (int $n) => Seat::create([
            'vehicle_id' => $bus->id, 'seat_number' => (string) $n, 'row_no' => 1, 'col_no' => $n,
        ]));
        $schedule = $this->makeSchedule($bus, now()->addDays(3)->toDateString());

        $this->bookings()->createBusBooking(
            ['name' => 'Budi', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $schedule->id,
            [$seats[0]->id],
            ['pickup_location' => 'Terminal A', 'destination' => 'Terminal B'],
        );

        $this->get('/kendaraan/'.$bus->id)
            ->assertOk()
            ->assertSee('Yogyakarta')
            ->assertSee('350.000')
            ->assertSee('1 kursi tersisa');
    }

    public function test_past_schedules_are_not_listed(): void
    {
        $bus = $this->makeBus();
        $this->makeSchedule($bus, now()->subDay()->toDateString());

        $this->get('/kendaraan/'.$bus->id)
            ->assertOk()
            ->assertSee('Belum ada jadwal')
            ->assertDontSee('Yogyakarta');
    }

    public function test_car_detail_shows_daily_price(): void
    {
        $car = $this->makeCar();

        $this->get('/kendaraan/'.$car->id)
            ->assertOk()
            ->assertSee('Mobil Uji')
            ->assertSee('450.000')
            ->assertSee('Sewa mobil ini');
    }

    public function test_inactive_vehicle_detail_is_not_found(): void
    {
        $car = $this->makeCar(['is_active' => false]);

        $this->get('/kendaraan/'.$car->id)->assertNotFound();
    }

    private function bookings(): BookingService
    {
        return app(BookingService::class);
    }
}
