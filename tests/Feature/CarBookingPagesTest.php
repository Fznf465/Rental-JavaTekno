<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarBookingPagesTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $car;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        $this->withoutVite();

        $category = VehicleCategory::firstOrCreate(['name' => 'Mobil MPV', 'service_type' => 'car']);
        $this->car = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Mobil Uji', 'type' => 'car',
            'plate_number' => 'M 1 UJI', 'capacity' => 5, 'price_per_day' => 450000, 'is_active' => true,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $this->car->id,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'pickup_time' => '08:30',
            'passenger_count' => 4,
            'name' => 'Budi Santoso',
            'nik' => '3201010101010001',
            'whatsapp' => '0812-3456-7890',
            'email' => null,
            'pickup_location' => 'Bandara Soekarno-Hatta',
            'destination' => 'Yogyakarta',
            'notes' => null,
        ], $overrides);
    }

    public function test_create_page_shows_car_form(): void
    {
        $this->get(route('booking.create', ['vehicle' => $this->car->id]))
            ->assertOk()
            ->assertSee('Mobil Uji')
            ->assertSee('Rp 450.000', false)
            ->assertSee('Tanggal mulai')
            ->assertSee('Buat pemesanan');
    }

    public function test_create_page_is_not_found_for_bus_inactive_or_unknown_vehicle(): void
    {
        $this->get(route('booking.create', ['vehicle' => 9999]))->assertNotFound();

        $this->car->update(['is_active' => false]);
        $this->get(route('booking.create', ['vehicle' => $this->car->id]))->assertNotFound();

        $busCategory = VehicleCategory::create(['name' => 'Bus', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $busCategory->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 30, 'is_active' => true,
        ]);
        $this->get(route('booking.create', ['vehicle' => $bus->id]))->assertNotFound();
    }

    public function test_store_creates_booking_with_total_for_all_days(): void
    {
        $response = $this->post(route('booking.store.car'), $this->payload());

        $booking = Booking::firstOrFail();

        $response->assertRedirect(route('booking.pay', $booking->booking_code))
            ->assertSessionHas('booking_access.'.$booking->booking_code);
        // 3 hari (tanggal mulai dan selesai ikut dihitung) x 450.000
        $this->assertSame(1350000, $booking->total_price);
        $this->assertNull($booking->schedule_id);
        $this->assertSame(4, $booking->passenger_count);
        $this->assertSame('Yogyakarta', $booking->destination);
        $this->assertSame(PaymentStatus::Unpaid, $booking->payment->status);
    }

    public function test_overlapping_dates_are_rejected(): void
    {
        $this->post(route('booking.store.car'), $this->payload())->assertRedirect();

        $this->post(route('booking.store.car'), $this->payload([
            'start_date' => now()->addDays(4)->toDateString(), // hari terakhir pesanan pertama
            'end_date' => now()->addDays(6)->toDateString(),
            'name' => 'Orang Lain', 'nik' => '3201010101010002',
        ]))->assertSessionHasErrors('start_date');

        $this->assertSame(1, Booking::count());
    }

    public function test_adjacent_dates_are_allowed(): void
    {
        $this->post(route('booking.store.car'), $this->payload())->assertRedirect();

        $this->post(route('booking.store.car'), $this->payload([
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'name' => 'Orang Lain', 'nik' => '3201010101010002',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }

    public function test_date_validation(): void
    {
        $this->post(route('booking.store.car'), $this->payload([
            'start_date' => now()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('start_date');

        $this->post(route('booking.store.car'), $this->payload([
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]))->assertSessionHasErrors('end_date');

        $this->assertSame(0, Booking::count());
    }

    public function test_passenger_count_cannot_exceed_capacity(): void
    {
        $this->post(route('booking.store.car'), $this->payload(['passenger_count' => 6]))
            ->assertSessionHasErrors('passenger_count');

        $this->assertSame(0, Booking::count());
    }

    public function test_required_fields_and_nik_are_validated(): void
    {
        $this->post(route('booking.store.car'), $this->payload([
            'nik' => '123', 'pickup_location' => '', 'destination' => '', 'whatsapp' => 'abc',
        ]))->assertSessionHasErrors(['nik', 'pickup_location', 'destination', 'whatsapp']);
    }

    public function test_bus_vehicle_cannot_be_booked_as_car(): void
    {
        $busCategory = VehicleCategory::create(['name' => 'Bus', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $busCategory->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 30, 'is_active' => true,
        ]);

        $this->post(route('booking.store.car'), $this->payload(['vehicle_id' => $bus->id]))
            ->assertSessionHasErrors('start_date');

        $this->assertSame(0, Booking::count());
    }

    public function test_cancelled_booking_frees_the_dates(): void
    {
        $this->post(route('booking.store.car'), $this->payload())->assertRedirect();
        $first = Booking::firstOrFail();

        app(BookingService::class)->transition($first, \App\Enums\BookingStatus::Cancelled, 'customer');

        $this->post(route('booking.store.car'), $this->payload(['name' => 'Orang Lain', 'nik' => '3201010101010002']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }
}
