<?php

namespace Tests\Feature;

use App\Filament\Resources\Vehicles\Pages\ListVehicles;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminVehicleTabsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vehicle $bus;

    private Vehicle $car;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->admin = new User;
        $this->admin->forceFill([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin',
        ])->save();

        $busCategory = VehicleCategory::create(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $carCategory = VehicleCategory::create(['name' => 'Mobil MPV', 'service_type' => 'car']);

        $this->bus = Vehicle::create([
            'category_id' => $busCategory->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 32, 'is_active' => true,
        ]);
        $this->car = Vehicle::create([
            'category_id' => $carCategory->id, 'name' => 'Mobil Uji', 'type' => 'car',
            'plate_number' => 'M 1 UJI', 'capacity' => 7, 'price_per_day' => 450000, 'is_active' => true,
        ]);
    }

    public function test_bus_tab_is_default_and_lists_only_buses(): void
    {
        Livewire::actingAs($this->admin)->test(ListVehicles::class)
            ->assertCanSeeTableRecords([$this->bus])
            ->assertCanNotSeeTableRecords([$this->car]);
    }

    public function test_car_tab_lists_only_cars(): void
    {
        Livewire::actingAs($this->admin)->test(ListVehicles::class)
            ->set('activeTab', 'mobil')
            ->assertCanSeeTableRecords([$this->car])
            ->assertCanNotSeeTableRecords([$this->bus]);
    }
}
