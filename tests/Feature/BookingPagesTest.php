<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingPagesTest extends TestCase
{
    use RefreshDatabase;

    private Schedule $schedule;

    /** @var array<int, Seat> */
    private array $seats = [];

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        $this->withoutVite();
        Storage::fake(PaymentService::DISK);

        $category = VehicleCategory::firstOrCreate(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 2, 'is_active' => true,
        ]);

        foreach ([1, 2] as $col) {
            $this->seats[] = Seat::create([
                'vehicle_id' => $bus->id, 'seat_number' => (string) $col,
                'row_no' => 1, 'col_no' => $col, 'is_active' => true,
            ]);
        }

        $route = TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);

        $this->schedule = Schedule::create([
            'vehicle_id' => $bus->id, 'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '08:00:00',
            'price_per_seat' => 100000, 'status' => 'open',
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'schedule_id' => $this->schedule->id,
            'seats' => [$this->seats[0]->id],
            'name' => 'Budi Santoso',
            'nik' => '3201010101010001',
            'whatsapp' => '0812-3456-7890',
            'email' => 'budi@example.com',
            'pickup_location' => 'Terminal Pulogebang',
            'notes' => null,
        ], $overrides);
    }

    private function makeBooking(): Booking
    {
        $this->post(route('booking.store'), $this->payload())->assertRedirect();

        return Booking::firstOrFail();
    }

    /** Meniru pemilik: sesi yang punya hak akses ke satu pemesanan. */
    private function asOwner(Booking $booking): static
    {
        return $this->withSession(['booking_access' => [$booking->booking_code => true]]);
    }

    private function pngFile(string $name = 'bukti.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_create_page_shows_schedule_and_form(): void
    {
        $this->get(route('booking.create', ['schedule' => $this->schedule->id]))
            ->assertOk()
            ->assertSee('Jakarta')
            ->assertSee('Bandung')
            ->assertSee('Rp 100.000', false)
            ->assertSee('Buat pemesanan');
    }

    public function test_create_page_is_not_found_without_valid_schedule(): void
    {
        $this->get(route('booking.create'))->assertNotFound();
        $this->get(route('booking.create', ['schedule' => 9999]))->assertNotFound();

        $this->schedule->update(['status' => 'closed']);
        $this->get(route('booking.create', ['schedule' => $this->schedule->id]))->assertNotFound();
    }

    public function test_store_creates_booking_and_redirects_to_payment_page(): void
    {
        $response = $this->post(route('booking.store'), $this->payload(['seats' => [$this->seats[0]->id, $this->seats[1]->id]]));

        $booking = Booking::firstOrFail();

        $response->assertRedirect(route('booking.pay', $booking->booking_code));
        $response->assertSessionHas('booking_access.'.$booking->booking_code);
        $this->assertSame(200000, $booking->total_price);
        $this->assertSame('Bandung', $booking->destination);
        $this->assertSame(2, $booking->bookingSeats()->count());
        $this->assertSame(PaymentStatus::Unpaid, $booking->payment->status);
    }

    public function test_store_rejects_seat_that_is_already_taken(): void
    {
        $this->post(route('booking.store'), $this->payload())->assertRedirect();

        $this->post(route('booking.store'), $this->payload(['name' => 'Orang Lain', 'nik' => '3201010101010002']))
            ->assertSessionHasErrors('seats');

        $this->assertSame(1, Booking::count());
    }

    public function test_store_validates_input(): void
    {
        $this->post(route('booking.store'), $this->payload(['nik' => '123', 'whatsapp' => 'abc', 'seats' => []]))
            ->assertSessionHasErrors(['nik', 'whatsapp', 'seats']);

        $this->post(route('booking.store'), $this->payload(['seats' => range(1, 7)]))
            ->assertSessionHasErrors('seats');

        $this->assertSame(0, Booking::count());
    }

    public function test_nik_with_spaces_is_accepted(): void
    {
        $this->post(route('booking.store'), $this->payload(['nik' => '3201 0101 0101 0001']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::count());
    }

    public function test_payment_page_requires_session_access(): void
    {
        $booking = $this->makeBooking();

        // Sesi baru (tanpa hak akses): halaman tidak boleh terbuka.
        $this->flushSession();
        $this->get(route('booking.pay', $booking->booking_code))->assertNotFound();
        $this->post(route('booking.proof', $booking->booking_code), ['proof' => $this->pngFile()])->assertNotFound();
    }

    public function test_access_to_one_booking_does_not_open_another(): void
    {
        $booking = $this->makeBooking();
        $this->flushSession();

        $this->withSession(['booking_access' => ['RENT-20260101-9999' => true]])
            ->get(route('booking.pay', $booking->booking_code))
            ->assertNotFound();
    }

    public function test_owner_sees_payment_page(): void
    {
        $booking = $this->makeBooking();

        $this->asOwner($booking)->get(route('booking.pay', $booking->booking_code))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Rp 100.000', false)
            ->assertSee('Unggah bukti transfer')
            // NIK tidak boleh pernah tampil di halaman ini.
            ->assertDontSee('3201010101010001');
    }

    public function test_owner_can_upload_proof(): void
    {
        $booking = $this->makeBooking();

        $this->asOwner($booking)->post(route('booking.proof', $booking->booking_code), ['proof' => $this->pngFile()])
            ->assertRedirect(route('booking.pay', $booking->booking_code))
            ->assertSessionHas('status');

        $payment = $booking->payment()->first();
        $this->assertSame(PaymentStatus::WaitingVerification, $payment->status);
        Storage::disk(PaymentService::DISK)->assertExists($payment->proof_path);
    }

    public function test_upload_rejects_non_image(): void
    {
        $booking = $this->makeBooking();

        $this->asOwner($booking)->post(route('booking.proof', $booking->booking_code), [
            'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('proof');

        $this->assertSame(PaymentStatus::Unpaid, $booking->payment()->first()->status);
    }
}
