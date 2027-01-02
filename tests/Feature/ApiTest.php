<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Support\BookingToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $bus;

    private Vehicle $car;

    private Seat $seat1;

    private Seat $seat2;

    private TravelRoute $route;

    private Schedule $schedule;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        config(['whatsapp.driver' => 'log', 'queue.default' => 'sync']);
        Storage::fake(PaymentService::DISK);

        $busCategory = VehicleCategory::create(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $carCategory = VehicleCategory::create(['name' => 'Mobil MPV', 'service_type' => 'car']);

        $this->bus = Vehicle::create([
            'category_id' => $busCategory->id, 'name' => 'Bus Uji', 'type' => 'bus', 'plate_number' => 'B 1 UJI',
            'capacity' => 2, 'facilities' => ['AC'], 'is_active' => true,
        ]);
        $this->seat1 = Seat::create(['vehicle_id' => $this->bus->id, 'seat_number' => '1', 'row_no' => 1, 'col_no' => 1, 'is_active' => true]);
        $this->seat2 = Seat::create(['vehicle_id' => $this->bus->id, 'seat_number' => '2', 'row_no' => 1, 'col_no' => 2, 'is_active' => true]);
        $this->route = TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);
        $this->schedule = Schedule::create([
            'vehicle_id' => $this->bus->id, 'route_id' => $this->route->id,
            'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '08:00:00',
            'price_per_seat' => 100000, 'status' => 'open',
        ]);

        $this->car = Vehicle::create([
            'category_id' => $carCategory->id, 'name' => 'Mobil Uji', 'type' => 'car', 'plate_number' => 'B 2 UJI',
            'capacity' => 5, 'price_per_day' => 500000, 'is_active' => true,
        ]);
    }

    /** @return array<string, mixed> */
    private function busPayload(array $overrides = []): array
    {
        return array_merge([
            'schedule_id' => $this->schedule->id,
            'seats' => [$this->seat1->id],
            'name' => 'Budi Santoso',
            'nik' => '3201 0101 0101 0001',
            'whatsapp' => '0812-3456-7890',
            'pickup_location' => 'Terminal Pulogebang',
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function carPayload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $this->car->id,
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'passenger_count' => 4,
            'name' => 'Sari Dewi',
            'nik' => '3201010101010002',
            'whatsapp' => '081298765432',
            'pickup_location' => 'Hotel Mawar',
            'destination' => 'Bandung',
        ], $overrides);
    }

    /** @return array{0: string, 1: string} [kode, token] */
    private function createBusBooking(): array
    {
        $res = $this->postJson('/api/v1/bookings/bus', $this->busPayload())->assertCreated();

        return [$res->json('data.code'), $res->json('access_token')];
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    // ---------------- Katalog ----------------

    public function test_vehicle_list_requires_a_valid_type_and_filters_by_it(): void
    {
        $this->getJson('/api/v1/vehicles')->assertStatus(422);
        $this->getJson('/api/v1/vehicles?type=pesawat')->assertStatus(422);

        $this->getJson('/api/v1/vehicles?type=bus')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bus Uji')
            ->assertJsonPath('data.0.min_seat_price', 100000);

        $this->getJson('/api/v1/vehicles?type=car')->assertOk()
            ->assertJsonPath('data.0.name', 'Mobil Uji')
            ->assertJsonPath('data.0.price_per_day', 500000);
    }

    public function test_bus_detail_includes_schedules_with_seats_left_and_inactive_is_404(): void
    {
        $this->getJson('/api/v1/vehicles/'.$this->bus->id)->assertOk()
            ->assertJsonPath('data.schedules.0.route.destination', 'Bandung')
            ->assertJsonPath('data.schedules.0.seats_left', 2);

        $this->bus->update(['is_active' => false]);
        $this->getJson('/api/v1/vehicles/'.$this->bus->id)->assertNotFound();
    }

    public function test_search_schedules_by_route_and_date(): void
    {
        $this->getJson('/api/v1/bus/routes')->assertOk()->assertJsonPath('data.0.origin', 'Jakarta');

        $this->getJson('/api/v1/bus/schedules?route_id='.$this->route->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/bus/schedules?date='.$this->schedule->departure_date->toDateString())->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/bus/schedules?date='.now()->addDays(20)->toDateString())->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/bus/schedules?date=kemarin')->assertStatus(422);
    }

    public function test_seat_map_marks_taken_seats(): void
    {
        $this->createBusBooking();

        $res = $this->getJson('/api/v1/schedules/'.$this->schedule->id.'/seats')->assertOk()
            ->assertJsonPath('data.max_seats', 6)
            ->assertJsonPath('data.schedule.seats_left', 1);

        $status = collect($res->json('data.seats'))->pluck('status', 'number');
        $this->assertSame('taken', $status['1']);
        $this->assertSame('available', $status['2']);
    }

    public function test_car_booked_dates_and_payment_info(): void
    {
        $this->postJson('/api/v1/bookings/car', $this->carPayload())->assertCreated();

        $this->getJson('/api/v1/vehicles/'.$this->car->id.'/booked-dates')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/vehicles/'.$this->bus->id.'/booked-dates')->assertNotFound(); // bukan mobil
        $this->getJson('/api/v1/payment-info')->assertOk()->assertJsonStructure(['data' => ['bank_name', 'account_number', 'account_name']]);
    }

    // ---------------- Pemesanan ----------------

    public function test_bus_booking_returns_token_and_never_exposes_the_full_nik(): void
    {
        $res = $this->postJson('/api/v1/bookings/bus', $this->busPayload())->assertCreated()
            ->assertJsonPath('data.status.value', 'pending')
            ->assertJsonPath('data.total_price', 100000)
            ->assertJsonPath('data.destination', 'Bandung')
            ->assertJsonPath('data.seats', ['1'])
            ->assertJsonPath('data.payment.can_upload_proof', true)
            ->assertJsonPath('data.customer.whatsapp', '6281234567890');

        $this->assertMatchesRegularExpression('/^RENT-\d{8}-/', $res->json('data.code'));
        $this->assertNotEmpty($res->json('access_token'));
        $this->assertStringNotContainsString('3201010101010001', $res->getContent());
    }

    public function test_bus_booking_validates_input_and_rejects_taken_seats(): void
    {
        $this->postJson('/api/v1/bookings/bus', $this->busPayload(['nik' => '123', 'whatsapp' => 'abc']))
            ->assertStatus(422)->assertJsonValidationErrors(['nik', 'whatsapp']);

        $this->postJson('/api/v1/bookings/bus', $this->busPayload())->assertCreated();
        $this->postJson('/api/v1/bookings/bus', $this->busPayload())->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_car_booking_totals_all_days_and_overlap_is_rejected(): void
    {
        $this->postJson('/api/v1/bookings/car', $this->carPayload())->assertCreated()
            ->assertJsonPath('data.total_price', 1500000); // 3 hari x 500.000

        $this->postJson('/api/v1/bookings/car', $this->carPayload(['nik' => '3201010101010003', 'whatsapp' => '081200000001']))
            ->assertStatus(422)->assertJsonStructure(['message']);

        $this->postJson('/api/v1/bookings/car', $this->carPayload(['passenger_count' => 9]))
            ->assertStatus(422)->assertJsonValidationErrors(['passenger_count']);
    }

    // ---------------- Akses ber-token ----------------

    public function test_booking_endpoints_require_the_matching_token(): void
    {
        [$code, $token] = $this->createBusBooking();

        $this->getJson('/api/v1/bookings/'.$code)->assertNotFound();
        $this->getJson('/api/v1/bookings/'.$code, $this->bearer('ngawur'))->assertNotFound();
        $this->getJson('/api/v1/bookings/'.$code, $this->bearer($token))->assertOk()->assertJsonPath('data.code', $code);

        // Token milik pemesanan lain tidak membuka pemesanan ini.
        $other = $this->postJson('/api/v1/bookings/car', $this->carPayload())->assertCreated();
        $this->getJson('/api/v1/bookings/'.$code, $this->bearer($other->json('access_token')))->assertNotFound();
    }

    public function test_expired_or_forged_tokens_are_rejected(): void
    {
        [$code] = $this->createBusBooking();

        $expired = Crypt::encryptString(json_encode(['c' => $code, 'e' => now()->subMinute()->getTimestamp()]));
        $this->getJson('/api/v1/bookings/'.$code, $this->bearer($expired))->assertNotFound();

        $this->assertTrue(BookingToken::valid(BookingToken::issue($code), $code));
        $this->assertFalse(BookingToken::valid(BookingToken::issue($code), 'RENT-LAIN'));
    }

    public function test_lookup_with_code_and_whatsapp_gives_a_token_and_wrong_data_gives_one_generic_error(): void
    {
        [$code] = $this->createBusBooking();

        $ok = $this->postJson('/api/v1/bookings/lookup', ['booking_code' => strtolower($code), 'whatsapp' => '081234567890'])->assertOk();
        $this->getJson('/api/v1/bookings/'.$code, $this->bearer($ok->json('access_token')))->assertOk();

        $wrongNumber = $this->postJson('/api/v1/bookings/lookup', ['booking_code' => $code, 'whatsapp' => '081111111111']);
        $wrongCode = $this->postJson('/api/v1/bookings/lookup', ['booking_code' => 'RENT-00000000-XXXX', 'whatsapp' => '081234567890']);

        $wrongNumber->assertStatus(422);
        $this->assertSame($wrongNumber->json('message'), $wrongCode->json('message'));
    }

    public function test_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/bookings/lookup', ['booking_code' => 'RENT-1', 'whatsapp' => '081234567890'])->assertStatus(422);
        }

        $this->postJson('/api/v1/bookings/lookup', ['booking_code' => 'RENT-1', 'whatsapp' => '081234567890'])->assertStatus(429);
    }

    // ---------------- Bukti, batal, tiket ----------------

    public function test_proof_upload_moves_payment_to_waiting_verification(): void
    {
        [$code, $token] = $this->createBusBooking();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        $this->post('/api/v1/bookings/'.$code.'/proof', ['proof' => UploadedFile::fake()->createWithContent('bukti.png', $png)], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.payment.status.value', 'waiting_verification')
            ->assertJsonPath('data.payment.can_upload_proof', false)
            ->assertJsonPath('data.can_cancel', false);
    }

    public function test_proof_upload_rejects_non_images_and_requires_token(): void
    {
        [$code, $token] = $this->createBusBooking();

        $this->post('/api/v1/bookings/'.$code.'/proof', ['proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['proof']);

        $this->post('/api/v1/bookings/'.$code.'/proof', ['proof' => UploadedFile::fake()->image('b.png')], ['Accept' => 'application/json'])
            ->assertNotFound();
    }

    public function test_customer_can_cancel_an_unpaid_booking_and_the_seat_is_released(): void
    {
        [$code, $token] = $this->createBusBooking();

        $this->postJson('/api/v1/bookings/'.$code.'/cancel', [], $this->bearer($token))
            ->assertOk()->assertJsonPath('data.status.value', 'cancelled');

        $this->postJson('/api/v1/bookings/bus', $this->busPayload())->assertCreated(); // kursi bebas lagi
    }

    public function test_ticket_is_available_only_after_confirmation(): void
    {
        [$code, $token] = $this->createBusBooking();

        $this->getJson('/api/v1/bookings/'.$code.'/ticket', $this->bearer($token))->assertNotFound();

        $admin = new User;
        $admin->forceFill(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin'])->save();
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->createWithContent('b.png', $png));
        app(PaymentService::class)->verify($booking->payment()->first(), $admin->id);
        app(BookingService::class)->transition($booking, BookingStatus::Confirmed, 'admin', $admin->id);

        $this->getJson('/api/v1/bookings/'.$code.'/ticket', $this->bearer($token))->assertOk()
            ->assertJsonPath('data.invoice_number', 'INV-'.$code)
            ->assertJsonPath('data.qr_value', $code)
            ->assertJsonPath('data.can_view_ticket', true)
            ->assertJsonPath('data.payment.status.value', 'paid');
    }

    public function test_errors_are_json_even_without_accept_header(): void
    {
        $this->get('/api/v1/vehicles/999999')->assertNotFound()->assertHeader('content-type', 'application/json');
    }
}
