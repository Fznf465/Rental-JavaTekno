<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingPagesTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        $this->withoutVite();

        $category = VehicleCategory::firstOrCreate(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 2, 'is_active' => true,
        ]);
        $seat = Seat::create(['vehicle_id' => $bus->id, 'seat_number' => '1', 'row_no' => 1, 'col_no' => 1, 'is_active' => true]);
        $route = TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);
        $schedule = Schedule::create([
            'vehicle_id' => $bus->id, 'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '08:00:00',
            'price_per_seat' => 100000, 'status' => 'open',
        ]);

        $this->booking = app(BookingService::class)->createBusBooking(
            ['name' => 'Budi Santoso', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $schedule->id,
            [$seat->id],
            ['pickup_location' => 'Terminal Pulogebang', 'destination' => 'Bandung'],
        );
    }

    private function asOwner(): static
    {
        return $this->withSession(['booking_access' => [$this->booking->booking_code => true]]);
    }

    private function confirm(): void
    {
        $this->booking->payment->update(['status' => PaymentStatus::Paid]);
        app(BookingService::class)->transition($this->booking, BookingStatus::Confirmed, 'admin', 1);
    }

    public function test_lookup_form_is_shown(): void
    {
        $this->get(route('booking.lookup'))->assertOk()->assertSee('Cek booking');
    }

    public function test_lookup_with_matching_code_and_whatsapp_grants_access(): void
    {
        $this->post(route('booking.lookup.submit'), [
            'booking_code' => strtolower($this->booking->booking_code), // huruf kecil tetap diterima
            'whatsapp' => '+62 812-3456-7890',                         // format lain, nomor sama
        ])
            ->assertRedirect(route('booking.pay', $this->booking->booking_code))
            ->assertSessionHas('booking_access.'.$this->booking->booking_code);
    }

    public function test_lookup_error_is_the_same_for_wrong_code_and_wrong_number(): void
    {
        $wrongNumber = $this->post(route('booking.lookup.submit'), [
            'booking_code' => $this->booking->booking_code,
            'whatsapp' => '089999999999',
        ]);
        $wrongCode = $this->post(route('booking.lookup.submit'), [
            'booking_code' => 'RENT-20200101-0000',
            'whatsapp' => '081234567890',
        ]);

        $wrongNumber->assertSessionHasErrors('booking_code');
        $wrongCode->assertSessionHasErrors('booking_code');
        $this->assertSame(
            session('errors')->first('booking_code'),
            'Kode booking atau nomor WhatsApp tidak cocok.',
        );
        $wrongNumber->assertSessionMissing('booking_access');
    }

    public function test_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('booking.lookup.submit'), ['booking_code' => 'X', 'whatsapp' => '1']);
        }

        $this->post(route('booking.lookup.submit'), ['booking_code' => 'X', 'whatsapp' => '1'])
            ->assertStatus(429);
    }

    public function test_ticket_is_not_available_for_pending_booking(): void
    {
        $this->asOwner()->get(route('booking.ticket', $this->booking->booking_code))->assertNotFound();
    }

    public function test_ticket_requires_access_even_when_confirmed(): void
    {
        $this->confirm();

        $this->flushSession();
        $this->get(route('booking.ticket', $this->booking->booking_code))->assertNotFound();
    }

    public function test_ticket_shows_masked_nik_for_confirmed_booking(): void
    {
        $this->confirm();

        $this->asOwner()->get(route('booking.ticket', $this->booking->booking_code))
            ->assertOk()
            ->assertSee($this->booking->booking_code)
            ->assertSee('3201')
            ->assertDontSee('3201010101010001');
    }

    public function test_customer_can_cancel_unpaid_booking_and_seat_is_released(): void
    {
        $this->asOwner()->post(route('booking.cancel', $this->booking->booking_code))
            ->assertRedirect(route('booking.pay', $this->booking->booking_code));

        $this->assertSame(BookingStatus::Cancelled, $this->booking->fresh()->status);
        $this->assertSame(0, $this->booking->bookingSeats()->count());
    }

    public function test_customer_cannot_cancel_when_proof_is_waiting_verification(): void
    {
        $this->booking->payment->update(['status' => PaymentStatus::WaitingVerification]);

        $this->asOwner()->post(route('booking.cancel', $this->booking->booking_code))
            ->assertSessionHasErrors('cancel');

        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }

    public function test_cancel_requires_access(): void
    {
        $this->flushSession();
        $this->post(route('booking.cancel', $this->booking->booking_code))->assertNotFound();

        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }
}
