<?php

namespace Tests\Feature;

use App\Exceptions\SeatLayoutException;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Filament\Resources\VehicleCategories\Pages\CreateVehicleCategory;
use App\Filament\Resources\Vehicles\Pages\CreateVehicle;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\SeatLayoutService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private VehicleCategory $busCategory;

    private VehicleCategory $carCategory;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->admin = $this->makeUser('admin');
        $this->busCategory = VehicleCategory::create(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $this->carCategory = VehicleCategory::create(['name' => 'Mobil MPV', 'service_type' => 'car']);
    }

    private function makeUser(string $role): User
    {
        $user = new User;
        $user->forceFill([
            'name' => ucfirst($role), 'email' => $role.'@example.test',
            'password' => 'rahasia-123', 'role' => $role,
        ])->save();

        return $user;
    }

    private function makeBus(string $name = 'Bus Uji', string $plate = 'B 1 UJI'): Vehicle
    {
        return Vehicle::create([
            'category_id' => $this->busCategory->id, 'name' => $name, 'type' => 'bus',
            'plate_number' => $plate, 'capacity' => 0, 'is_active' => true,
        ]);
    }

    private function makeRoute(): TravelRoute
    {
        return TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);
    }

    private function makeSchedule(Vehicle $bus, TravelRoute $route): Schedule
    {
        return Schedule::create([
            'vehicle_id' => $bus->id, 'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '08:00:00',
            'price_per_seat' => 100000, 'status' => 'open',
        ]);
    }

    // ---- SeatLayoutService ----

    public function test_layout_creates_numbered_seats_and_sets_capacity(): void
    {
        $bus = $this->makeBus();

        $count = app(SeatLayoutService::class)->generate($bus, 3, 4);

        $this->assertSame(12, $count);
        $this->assertSame(12, $bus->fresh()->capacity);
        $this->assertSame(12, Seat::where('vehicle_id', $bus->id)->count());

        $seat5 = Seat::where('vehicle_id', $bus->id)->where('seat_number', '5')->first();
        $this->assertSame([2, 1], [$seat5->row_no, $seat5->col_no]); // kursi 5 = baris 2, kolom 1
    }

    public function test_layout_can_be_regenerated_while_unused(): void
    {
        $bus = $this->makeBus();
        $service = app(SeatLayoutService::class);

        $service->generate($bus, 3, 4);
        $service->generate($bus, 2, 2);

        $this->assertSame(4, Seat::where('vehicle_id', $bus->id)->count());
        $this->assertSame(4, $bus->fresh()->capacity);
    }

    public function test_layout_is_locked_once_a_seat_was_booked(): void
    {
        $bus = $this->makeBus();
        app(SeatLayoutService::class)->generate($bus, 2, 2);
        $schedule = $this->makeSchedule($bus, $this->makeRoute());

        app(BookingService::class)->createBusBooking(
            ['name' => 'Budi', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $schedule->id,
            [Seat::where('vehicle_id', $bus->id)->first()->id],
            ['pickup_location' => 'Terminal', 'destination' => 'Bandung'],
        );

        $this->expectException(SeatLayoutException::class);

        try {
            app(SeatLayoutService::class)->generate($bus, 3, 3);
        } finally {
            $this->assertSame(4, Seat::where('vehicle_id', $bus->id)->count());
            $this->assertSame(1, BookingSeat::count());
        }
    }

    public function test_layout_rejects_cars_and_invalid_sizes(): void
    {
        $car = Vehicle::create([
            'category_id' => $this->carCategory->id, 'name' => 'Mobil', 'type' => 'car',
            'capacity' => 5, 'price_per_day' => 400000, 'is_active' => true,
        ]);
        $service = app(SeatLayoutService::class);

        try {
            $service->generate($car, 2, 2);
            $this->fail('Mobil seharusnya ditolak.');
        } catch (SeatLayoutException) {
            $this->assertSame(0, Seat::where('vehicle_id', $car->id)->count());
        }

        $bus = $this->makeBus();
        foreach ([[0, 4], [4, 0], [SeatLayoutService::MAX_ROWS + 1, 4], [4, SeatLayoutService::MAX_COLS + 1]] as [$rows, $cols]) {
            try {
                $service->generate($bus, $rows, $cols);
                $this->fail("Ukuran {$rows}x{$cols} seharusnya ditolak.");
            } catch (SeatLayoutException) {
                $this->assertSame(0, Seat::where('vehicle_id', $bus->id)->count());
            }
        }
    }

    // ---- Halaman admin ----

    public function test_admin_can_open_all_master_data_lists(): void
    {
        foreach (['vehicle-categories', 'vehicles', 'travel-routes', 'schedules'] as $path) {
            $this->actingAs($this->admin)->get('/admin/'.$path)->assertOk();
        }
    }

    public function test_non_admin_cannot_open_master_data(): void
    {
        $staff = $this->makeUser('staff');

        foreach (['vehicle-categories', 'vehicles', 'travel-routes', 'schedules'] as $path) {
            $this->actingAs($staff)->get('/admin/'.$path)->assertForbidden();
        }
    }

    public function test_creating_a_bus_generates_its_seats(): void
    {
        Livewire::actingAs($this->admin)->test(CreateVehicle::class)
            ->fillForm([
                'type' => 'bus', 'category_id' => $this->busCategory->id, 'name' => 'Bus Baru',
                'plate_number' => 'B 9 BARU', 'seat_rows' => 8, 'seat_cols' => 4, 'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $bus = Vehicle::where('name', 'Bus Baru')->firstOrFail();
        $this->assertSame(32, $bus->capacity);
        $this->assertSame(32, Seat::where('vehicle_id', $bus->id)->count());
    }

    public function test_creating_a_car_requires_price_and_capacity(): void
    {
        Livewire::actingAs($this->admin)->test(CreateVehicle::class)
            ->fillForm(['type' => 'car', 'category_id' => $this->carCategory->id, 'name' => 'Mobil Baru'])
            ->call('create')
            ->assertHasFormErrors(['price_per_day' => 'required', 'capacity' => 'required']);

        $this->assertSame(0, Vehicle::where('name', 'Mobil Baru')->count());
    }

    public function test_duplicate_category_is_rejected(): void
    {
        Livewire::actingAs($this->admin)->test(CreateVehicleCategory::class)
            ->fillForm(['service_type' => 'bus', 'name' => 'Bus Antar Kota'])
            ->call('create')
            ->assertHasFormErrors(['name' => 'unique']);

        $this->assertSame(1, VehicleCategory::where('name', 'Bus Antar Kota')->count());
    }

    public function test_duplicate_schedule_is_rejected(): void
    {
        $bus = $this->makeBus();
        $route = $this->makeRoute();
        $existing = $this->makeSchedule($bus, $route);

        Livewire::actingAs($this->admin)->test(CreateSchedule::class)
            ->fillForm([
                'vehicle_id' => $bus->id, 'route_id' => $route->id,
                'departure_date' => $existing->departure_date->toDateString(),
                'departure_time' => '08:00:00', 'price_per_seat' => 120000, 'status' => 'open',
            ])
            ->call('create')
            ->assertHasFormErrors(['departure_time']);

        $this->assertSame(1, Schedule::count());
    }

    public function test_schedule_with_bookings_locks_its_core_fields(): void
    {
        $bus = $this->makeBus();
        app(SeatLayoutService::class)->generate($bus, 2, 2);
        $schedule = $this->makeSchedule($bus, $this->makeRoute());

        app(BookingService::class)->createBusBooking(
            ['name' => 'Budi', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $schedule->id,
            [Seat::where('vehicle_id', $bus->id)->first()->id],
            ['pickup_location' => 'Terminal', 'destination' => 'Bandung'],
        );

        Livewire::actingAs($this->admin)->test(EditSchedule::class, ['record' => $schedule->getRouteKey()])
            ->assertFormFieldIsDisabled('vehicle_id')
            ->assertFormFieldIsDisabled('route_id')
            ->assertFormFieldIsDisabled('departure_date')
            ->assertFormFieldIsDisabled('departure_time')
            ->assertFormFieldIsEnabled('price_per_seat');
    }
}
