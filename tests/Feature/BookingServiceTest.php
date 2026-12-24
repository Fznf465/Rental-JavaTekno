<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database. Jangan sampai mengenai database development (MySQL):
        // test hanya jalan jika phpunit.xml mengatur DB_CONNECTION=sqlite.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();
    }

    private function service(): BookingService
    {
        return app(BookingService::class);
    }

    /** @return array{name:string, nik:string, whatsapp:string, email:?string} */
    private function customer(): array
    {
        return [
            'name' => 'Budi',
            'nik' => '3201010101010001',
            'whatsapp' => '081234567890',
            'email' => null,
        ];
    }

    /** @return array{pickup_location:string, destination:string} */
    private function details(): array
    {
        return ['pickup_location' => 'Terminal A', 'destination' => 'Terminal B'];
    }

    /** @return array{0: Vehicle, 1: \Illuminate\Support\Collection, 2: Schedule} */
    private function busFixture(): array
    {
        $category = VehicleCategory::create(['name' => 'Bus Test', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $category->id,
            'name' => 'Bus Test',
            'type' => 'bus',
            'plate_number' => 'T 1 TEST',
            'capacity' => 4,
        ]);

        $seats = collect(range(1, 4))->map(fn (int $n) => Seat::create([
            'vehicle_id' => $bus->id,
            'seat_number' => (string) $n,
            'row_no' => 1,
            'col_no' => $n,
        ]));

        $route = TravelRoute::create(['origin' => 'A', 'destination' => 'B']);

        $schedule = Schedule::create([
            'vehicle_id' => $bus->id,
            'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(),
            'departure_time' => '08:00:00',
            'price_per_seat' => 100000,
            'status' => 'open',
        ]);

        return [$bus, $seats, $schedule];
    }

    private function carFixture(): Vehicle
    {
        $category = VehicleCategory::create(['name' => 'Mobil Test', 'service_type' => 'car']);

        return Vehicle::create([
            'category_id' => $category->id,
            'name' => 'Mobil Test',
            'type' => 'car',
            'plate_number' => 'T 2 TEST',
            'capacity' => 7,
            'price_per_day' => 500000,
        ]);
    }

    public function test_bus_booking_creates_all_records(): void
    {
        [, $seats, $schedule] = $this->busFixture();

        $booking = $this->service()->createBusBooking(
            $this->customer(),
            $schedule->id,
            [$seats[0]->id, $seats[1]->id],
            $this->details(),
        );

        $this->assertMatchesRegularExpression('/^RENT-\d{8}-[A-Z0-9]{4}$/', $booking->booking_code);
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(200000, $booking->total_price);
        $this->assertSame(PaymentStatus::Unpaid, $booking->payment->status);
        $this->assertSame(2, BookingSeat::where('booking_id', $booking->id)->count());
        $this->assertSame(1, $booking->statusLogs()->count());
        $this->assertSame('6281234567890', $booking->customer->whatsapp);
    }

    public function test_same_seat_cannot_be_booked_twice(): void
    {
        [, $seats, $schedule] = $this->busFixture();

        $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());

        $this->expectException(BookingException::class);
        $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());
    }

    public function test_database_constraint_blocks_duplicate_seat_even_if_checks_are_bypassed(): void
    {
        [, $seats, $schedule] = $this->busFixture();

        $booking = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());

        $this->expectException(UniqueConstraintViolationException::class);
        BookingSeat::create([
            'booking_id' => $booking->id,
            'schedule_id' => $schedule->id,
            'seat_id' => $seats[0]->id,
        ]);
    }

    public function test_cancel_releases_seats_and_expires_unpaid_payment(): void
    {
        [, $seats, $schedule] = $this->busFixture();

        $booking = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());

        $cancelled = $this->service()->transition($booking, BookingStatus::Cancelled, 'customer', null, 'Batal');

        $this->assertSame(BookingStatus::Cancelled, $cancelled->status);
        $this->assertSame(0, BookingSeat::where('schedule_id', $schedule->id)->count());
        $this->assertSame(PaymentStatus::Expired, $cancelled->payment()->first()->status);

        // Kursi yang sama bisa dipesan lagi.
        $again = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());
        $this->assertSame(BookingStatus::Pending, $again->status);
    }

    public function test_car_booking_rejects_overlapping_dates(): void
    {
        $car = $this->carFixture();
        $start = now()->addDays(10);

        $first = $this->service()->createCarBooking(
            $this->customer(),
            $car->id,
            $start->toDateString(),
            $start->copy()->addDays(2)->toDateString(),
            $this->details(),
        );

        $this->assertSame(1500000, $first->total_price); // 3 hari x 500.000

        try {
            $this->service()->createCarBooking(
                $this->customer(),
                $car->id,
                $start->copy()->addDays(2)->toDateString(), // hari terakhir booking pertama
                $start->copy()->addDays(4)->toDateString(),
                $this->details(),
            );
            $this->fail('Seharusnya ditolak karena tanggal beririsan.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('tidak tersedia', $e->getMessage());
        }

        $third = $this->service()->createCarBooking(
            $this->customer(),
            $car->id,
            $start->copy()->addDays(3)->toDateString(),
            $start->copy()->addDays(4)->toDateString(),
            $this->details(),
        );

        $this->assertSame(BookingStatus::Pending, $third->status);
    }

    public function test_confirm_requires_verified_payment(): void
    {
        [, $seats, $schedule] = $this->busFixture();
        $booking = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());

        try {
            $this->service()->transition($booking, BookingStatus::Confirmed, 'admin', 1);
            $this->fail('Seharusnya ditolak karena pembayaran belum lunas.');
        } catch (BookingException) {
            $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
        }

        $booking->payment->update(['status' => PaymentStatus::Paid]);

        $confirmed = $this->service()->transition($booking->fresh(), BookingStatus::Confirmed, 'admin', 1);
        $this->assertSame(BookingStatus::Confirmed, $confirmed->status);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        [, $seats, $schedule] = $this->busFixture();
        $booking = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());

        $this->expectException(BookingException::class);
        $this->service()->transition($booking, BookingStatus::Ongoing, 'admin', 1);
    }

    public function test_expire_skips_bookings_waiting_for_verification(): void
    {
        [, $seats, $schedule] = $this->busFixture();

        $unpaid = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[0]->id], $this->details());
        $waiting = $this->service()->createBusBooking($this->customer(), $schedule->id, [$seats[1]->id], $this->details());

        $waiting->payment->update(['status' => PaymentStatus::WaitingVerification]);
        Booking::query()->update(['expires_at' => now()->subMinute()]);

        $count = $this->service()->expirePending();

        $this->assertSame(1, $count);
        $this->assertSame(BookingStatus::Cancelled, $unpaid->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $waiting->fresh()->status);
    }
}
