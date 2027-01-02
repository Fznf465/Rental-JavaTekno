<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\WhatsappLog;
use App\Services\BookingService;
use App\Services\PaymentService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Menutup celah terhadap dokumen tugas: Tolak pemesanan, filter rute/tanggal bus, rincian pembayaran di tiket. */
class GapFixesTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $bus;

    private Seat $seat;

    private TravelRoute $route;

    private Schedule $schedule;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        $this->withoutVite();
        config(['whatsapp.driver' => 'log', 'queue.default' => 'sync']);
        Storage::fake(PaymentService::DISK);
        Filament::setCurrentPanel('admin');

        $category = VehicleCategory::firstOrCreate(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $this->bus = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 2, 'is_active' => true,
        ]);
        $this->seat = Seat::create(['vehicle_id' => $this->bus->id, 'seat_number' => '1', 'row_no' => 1, 'col_no' => 1, 'is_active' => true]);
        $this->route = TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);
        $this->schedule = $this->makeSchedule($this->route, now()->addDays(3)->toDateString());
    }

    private function makeSchedule(TravelRoute $route, string $date, ?Vehicle $bus = null): Schedule
    {
        return Schedule::create([
            'vehicle_id' => ($bus ?? $this->bus)->id, 'route_id' => $route->id,
            'departure_date' => $date, 'departure_time' => '08:00:00',
            'price_per_seat' => 100000, 'status' => 'open',
        ]);
    }

    private function book(): Booking
    {
        return app(BookingService::class)->createBusBooking(
            ['name' => 'Budi Santoso', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $this->schedule->id,
            [$this->seat->id],
            ['pickup_location' => 'Terminal', 'destination' => 'Bandung'],
        );
    }

    private function admin(): User
    {
        $user = new User;
        $user->forceFill(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin'])->save();

        return $user;
    }

    private function viewPage(User $admin, Booking $booking)
    {
        return Livewire::actingAs($admin)->test(ViewBooking::class, ['record' => $booking->getRouteKey()]);
    }

    // ---------------- Tolak pemesanan ----------------

    public function test_admin_can_reject_a_pending_booking_and_release_the_seat(): void
    {
        $admin = $this->admin();
        $booking = $this->book();

        $this->viewPage($admin, $booking)
            ->assertActionVisible('rejectBooking')
            ->callAction('rejectBooking', ['reason' => 'Armada tidak tersedia']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame('Armada tidak tersedia', $booking->cancel_reason);
        $this->assertSame(0, $booking->bookingSeats()->count());
        $this->assertTrue(WhatsappLog::where('booking_id', $booking->id)->where('message', 'like', '%tidak dapat kami proses%')->exists());
    }

    public function test_reject_requires_a_reason(): void
    {
        $booking = $this->book();

        $this->viewPage($this->admin(), $booking)
            ->callAction('rejectBooking', ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_reject_is_hidden_while_proof_waits_and_after_a_final_status(): void
    {
        $admin = $this->admin();
        $booking = $this->book();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->createWithContent('b.png', $png));

        $this->viewPage($admin, $booking)->assertActionHidden('rejectBooking');

        app(PaymentService::class)->rejectProof($booking->payment()->first(), $admin->id, 'Buram');
        app(BookingService::class)->transition($booking, BookingStatus::Rejected, 'admin', $admin->id, 'Ditolak');

        $this->viewPage($admin, $booking->fresh())->assertActionHidden('rejectBooking');
    }

    // ---------------- Filter rute dan tanggal ----------------

    public function test_bus_catalog_shows_the_search_form_and_the_fleet_by_default(): void
    {
        $this->get('/layanan/bus')
            ->assertOk()
            ->assertSee('Cari jadwal')
            ->assertSee('Jakarta &rarr; Bandung', false) // opsi rute
            ->assertSee('Bus Uji');
    }

    public function test_search_by_route_lists_matching_schedules_only(): void
    {
        $other = TravelRoute::create(['origin' => 'Surabaya', 'destination' => 'Malang', 'distance_km' => 90, 'is_active' => true]);
        $this->makeSchedule($other, now()->addDays(4)->toDateString());

        $this->get('/layanan/bus?rute='.$this->route->id)
            ->assertOk()
            ->assertSee('Pilih kursi')
            ->assertSee('Jakarta')
            ->assertDontSee('Malang</p>', false);
    }

    public function test_search_by_date_filters_schedules(): void
    {
        $date = $this->schedule->departure_date->toDateString();

        $this->get('/layanan/bus?tanggal='.$date)->assertOk()->assertSee('Pilih kursi');

        $this->get('/layanan/bus?tanggal='.now()->addDays(10)->toDateString())
            ->assertOk()
            ->assertSee('Tidak ada jadwal yang cocok')
            ->assertDontSee('Pilih kursi');
    }

    public function test_search_hides_inactive_vehicles_and_full_buses_offer_no_button(): void
    {
        $this->book(); // satu-satunya kursi terdaftar sudah dipesan
        $this->get('/layanan/bus?rute='.$this->route->id)->assertOk()->assertSee('Kursi penuh')->assertDontSee('Pilih kursi');

        $this->bus->update(['is_active' => false]);
        $this->get('/layanan/bus?rute='.$this->route->id)->assertOk()->assertSee('Tidak ada jadwal yang cocok');
    }

    public function test_invalid_filter_input_is_ignored_not_an_error(): void
    {
        $this->get('/layanan/bus?rute=abc&tanggal=bukan-tanggal')
            ->assertOk()
            ->assertSee('Armada kami')
            ->assertDontSee('Jadwal tersedia');
    }

    public function test_car_catalog_is_unchanged(): void
    {
        $this->get('/layanan/mobil')->assertOk()->assertDontSee('Cari jadwal');
    }

    // ---------------- Rincian pembayaran di tiket ----------------

    public function test_ticket_shows_payment_details_with_invoice_number(): void
    {
        $admin = $this->admin();
        $booking = $this->book();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->createWithContent('b.png', $png));
        app(PaymentService::class)->verify($booking->payment()->first(), $admin->id);
        app(BookingService::class)->transition($booking, BookingStatus::Confirmed, 'admin', $admin->id);

        $this->withSession(['booking_access' => [$booking->booking_code => true]])
            ->get(route('booking.ticket', $booking->booking_code))
            ->assertOk()
            ->assertSee('Rincian pembayaran')
            ->assertSee('INV-'.$booking->booking_code)
            ->assertSee('Transfer manual')
            ->assertSee('Lunas')
            ->assertSee('Rp 100.000');
    }
}
