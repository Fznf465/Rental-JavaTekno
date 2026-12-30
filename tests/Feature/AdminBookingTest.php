<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\PaymentService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    private User $admin;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        Storage::fake(PaymentService::DISK);
        Filament::setCurrentPanel('admin');

        $this->admin = $this->makeUser('admin');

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

    private function makeUser(string $role): User
    {
        $user = new User;
        $user->forceFill([
            'name' => ucfirst($role), 'email' => $role.'@example.test',
            'password' => 'rahasia-123', 'role' => $role,
        ])->save();

        return $user;
    }

    private function uploadProof(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($this->booking, UploadedFile::fake()->createWithContent('bukti.png', $png));
        $this->booking->refresh();
    }

    private function viewPage()
    {
        return Livewire::actingAs($this->admin)->test(ViewBooking::class, ['record' => $this->booking->getRouteKey()]);
    }

    public function test_non_admin_cannot_open_the_panel(): void
    {
        $this->actingAs($this->makeUser('staff'))->get('/admin/bookings')->assertForbidden();
    }

    public function test_admin_can_open_list_and_detail(): void
    {
        $this->actingAs($this->admin)->get('/admin/bookings')->assertOk()->assertSee($this->booking->booking_code);
        $this->actingAs($this->admin)->get('/admin/bookings/'.$this->booking->getRouteKey())->assertOk();
    }

    public function test_proof_file_is_only_served_to_admin(): void
    {
        $this->uploadProof();
        $payment = $this->booking->payment;

        $this->get(route('admin.payment-proof', $payment))->assertForbidden();
        $this->actingAs($this->makeUser('staff'))->get(route('admin.payment-proof', $payment))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.payment-proof', $payment))->assertOk();
    }

    public function test_proof_route_is_not_found_when_nothing_uploaded(): void
    {
        $this->actingAs($this->admin)->get(route('admin.payment-proof', $this->booking->payment))->assertNotFound();
    }

    public function test_actions_follow_the_status_flow(): void
    {
        // Belum ada bukti: tidak ada yang bisa diverifikasi atau dikonfirmasi.
        $this->viewPage()
            ->assertActionHidden('verifyPayment')
            ->assertActionHidden('confirmBooking')
            ->assertActionVisible('cancelBooking');

        $this->uploadProof();

        // Bukti menunggu: verifikasi/tolak tampil, batal disembunyikan sampai diputuskan.
        $this->viewPage()
            ->assertActionVisible('verifyPayment')
            ->assertActionVisible('rejectProof')
            ->assertActionHidden('cancelBooking')
            ->assertActionHidden('confirmBooking');
    }

    public function test_admin_verifies_then_confirms(): void
    {
        $this->uploadProof();

        $this->viewPage()->callAction('verifyPayment')->assertHasNoActionErrors();
        $this->assertSame(PaymentStatus::Paid, $this->booking->payment()->first()->status);

        $this->viewPage()->assertActionVisible('confirmBooking')->callAction('confirmBooking');
        $this->assertSame(BookingStatus::Confirmed, $this->booking->fresh()->status);
    }

    public function test_reject_requires_a_reason_and_lets_customer_reupload(): void
    {
        $this->uploadProof();

        $this->viewPage()->callAction('rejectProof', ['reason' => ''])->assertHasActionErrors(['reason' => 'required']);
        $this->assertSame(PaymentStatus::WaitingVerification, $this->booking->payment()->first()->status);

        $this->viewPage()->callAction('rejectProof', ['reason' => 'Nominal tidak sesuai'])->assertHasNoActionErrors();

        $payment = $this->booking->payment()->first();
        $this->assertSame(PaymentStatus::Rejected, $payment->status);
        $this->assertSame('Nominal tidak sesuai', $payment->reject_reason);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }

    public function test_admin_cancels_confirmed_booking_and_seat_is_released(): void
    {
        $this->uploadProof();
        $this->viewPage()->callAction('verifyPayment');
        $this->viewPage()->callAction('confirmBooking');

        $this->viewPage()->callAction('cancelBooking', ['reason' => 'Bus rusak'])->assertHasNoActionErrors();

        $this->assertSame(BookingStatus::Cancelled, $this->booking->fresh()->status);
        $this->assertSame('Bus rusak', $this->booking->fresh()->cancel_reason);
        $this->assertSame(0, $this->booking->bookingSeats()->count());
    }

    public function test_trip_goes_through_ongoing_to_completed(): void
    {
        $this->uploadProof();
        $this->viewPage()->callAction('verifyPayment');
        $this->viewPage()->callAction('confirmBooking');

        $this->viewPage()->callAction('startTrip');
        $this->assertSame(BookingStatus::Ongoing, $this->booking->fresh()->status);

        $this->viewPage()->callAction('complete');
        $this->assertSame(BookingStatus::Completed, $this->booking->fresh()->status);
    }
}
