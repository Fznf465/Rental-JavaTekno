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
use App\Models\WhatsappLog;
use App\Models\WhatsappTemplate;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Support\BookingToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alasan tolak bukti, tolak pemesanan, dan pembatalan harus sampai ke customer (WhatsApp dan API). */
class ReasonNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Schedule $schedule;

    private Seat $seat;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        config(['whatsapp.driver' => 'log', 'queue.default' => 'sync']);
        Storage::fake(PaymentService::DISK);

        $category = VehicleCategory::create(['name' => 'Bus Antar Kota', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Bus Uji', 'type' => 'bus',
            'plate_number' => 'B 1 UJI', 'capacity' => 2, 'is_active' => true,
        ]);
        $this->seat = Seat::create(['vehicle_id' => $bus->id, 'seat_number' => '7', 'row_no' => 1, 'col_no' => 1, 'is_active' => true]);
        $route = TravelRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'is_active' => true]);
        $this->schedule = Schedule::create([
            'vehicle_id' => $bus->id, 'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(), 'departure_time' => '08:00:00',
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
        $admin = new User;
        $admin->forceFill(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin'])->save();

        return $admin;
    }

    private function lastMessage(): string
    {
        return (string) WhatsappLog::latest('id')->value('message');
    }

    public function test_cancel_reason_is_added_to_the_cancel_message(): void
    {
        $booking = $this->book();

        app(BookingService::class)->transition($booking, BookingStatus::Cancelled, 'customer', null, 'Berubah rencana');

        $this->assertStringContainsString('telah dibatalkan', $this->lastMessage());
        $this->assertStringContainsString("\nAlasan: Berubah rencana", $this->lastMessage());
    }

    public function test_booking_rejection_reason_is_added_to_the_reject_message(): void
    {
        $booking = $this->book();

        app(BookingService::class)->transition($booking, BookingStatus::Rejected, 'admin', $this->admin()->id, 'Jadwal dialihkan');

        $this->assertStringContainsString('tidak dapat kami proses', $this->lastMessage());
        $this->assertStringContainsString("\nAlasan: Jadwal dialihkan", $this->lastMessage());
    }

    public function test_payment_rejection_reason_is_added_to_the_rejected_proof_message(): void
    {
        $booking = $this->book();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->createWithContent('b.png', $png));

        app(PaymentService::class)->rejectProof($booking->payment()->first(), $this->admin()->id, 'Gambar buram');

        $this->assertStringContainsString('belum dapat kami terima', $this->lastMessage());
        $this->assertStringContainsString("\nAlasan: Gambar buram", $this->lastMessage());
    }

    public function test_template_that_uses_the_alasan_variable_is_not_given_a_second_reason_line(): void
    {
        WhatsappTemplate::create(['key' => 'booking_cancelled', 'message' => 'Dibatalkan {kode}. Sebab: {alasan}']);

        $booking = $this->book();
        app(BookingService::class)->transition($booking, BookingStatus::Cancelled, 'customer', null, 'Berubah rencana');

        $this->assertSame("Dibatalkan {$booking->booking_code}. Sebab: Berubah rencana", $this->lastMessage());
    }

    public function test_no_reason_means_no_reason_line(): void
    {
        $booking = $this->book();

        app(BookingService::class)->transition($booking, BookingStatus::Cancelled, 'customer');

        $this->assertStringContainsString('telah dibatalkan', $this->lastMessage());
        $this->assertStringNotContainsString('Alasan', $this->lastMessage());
    }

    public function test_expiry_message_never_gets_a_reason_line(): void
    {
        $booking = $this->book();

        app(BookingService::class)->transition($booking, BookingStatus::Cancelled, 'system', null, 'Kedaluwarsa');

        $this->assertStringContainsString('melewati batas waktu', $this->lastMessage());
        $this->assertStringNotContainsString('Alasan', $this->lastMessage());
    }

    public function test_api_exposes_the_cancel_reason_to_the_booking_owner(): void
    {
        $booking = $this->book();
        app(BookingService::class)->transition($booking, BookingStatus::Rejected, 'admin', $this->admin()->id, 'Jadwal dialihkan');

        $token = BookingToken::issue($booking->booking_code);

        $this->getJson('/api/v1/bookings/'.$booking->booking_code, ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('data.cancel_reason', 'Jadwal dialihkan');
    }
}
