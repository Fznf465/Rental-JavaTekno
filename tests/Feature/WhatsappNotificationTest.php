<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Jobs\SendWhatsappMessage;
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
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhatsappNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Schedule $schedule;

    private Seat $seat;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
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

    private function sendProof(Booking $booking): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->createWithContent('b.png', $png));
    }

    public function test_creating_a_booking_sends_a_rendered_message(): void
    {
        $booking = $this->book();

        $log = WhatsappLog::where('booking_id', $booking->id)->sole();

        $this->assertSame('sent', $log->status);
        $this->assertSame('6281234567890', $log->phone);
        $this->assertStringContainsString($booking->booking_code, $log->message);
        $this->assertStringContainsString('Budi Santoso', $log->message);
        $this->assertStringContainsString('Rp 100.000', $log->message);
        $this->assertStringNotContainsString('{', $log->message); // semua variabel terisi
    }

    public function test_each_step_of_the_flow_sends_its_own_message(): void
    {
        // verified_by punya foreign key ke users: pakai admin sungguhan, bukan id karangan.
        $admin = new User;
        $admin->forceFill(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin'])->save();

        $booking = $this->book();
        $this->sendProof($booking);
        app(PaymentService::class)->verify($booking->payment()->first(), $admin->id);
        app(BookingService::class)->transition($booking, BookingStatus::Confirmed, 'admin', $admin->id);

        $messages = WhatsappLog::where('booking_id', $booking->id)->orderBy('id')->pluck('message')->all();

        $this->assertCount(4, $messages);
        $this->assertStringContainsString('berhasil dibuat', $messages[0]);
        $this->assertStringContainsString('sedang diverifikasi', $messages[1]);
        $this->assertStringContainsString('telah diverifikasi', $messages[2]);
        $this->assertStringContainsString('dikonfirmasi', $messages[3]);
        $this->assertStringContainsString('Kursi: 7', $messages[3]);
        $this->assertStringContainsString('Jakarta', $messages[3]);
    }

    public function test_cancel_and_expire_use_different_templates(): void
    {
        $booking = $this->book();
        app(BookingService::class)->transition($booking, BookingStatus::Cancelled, 'customer');

        $this->assertStringContainsString('telah dibatalkan', WhatsappLog::latest('id')->first()->message);

        $other = $this->book();
        app(BookingService::class)->transition($other, BookingStatus::Cancelled, 'system', null, 'Kedaluwarsa');

        $this->assertStringContainsString('melewati batas waktu', WhatsappLog::latest('id')->first()->message);
    }

    public function test_edited_template_in_database_is_used(): void
    {
        WhatsappTemplate::create(['key' => 'booking_created', 'message' => 'Kode Anda {kode}, atas nama {nama}.']);

        $booking = $this->book();

        $this->assertSame(
            "Kode Anda {$booking->booking_code}, atas nama Budi Santoso.",
            WhatsappLog::where('booking_id', $booking->id)->value('message'),
        );
    }

    public function test_gateway_failure_never_breaks_the_booking(): void
    {
        config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => 'token-uji']);
        Http::fake(['*' => Http::response(['status' => false, 'reason' => 'device disconnected'], 200)]);

        $booking = $this->book();

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);

        $log = WhatsappLog::where('booking_id', $booking->id)->sole();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('device disconnected', (string) $log->response);
    }

    public function test_missing_token_is_reported_as_failed_not_as_crash(): void
    {
        config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => null]);

        $booking = $this->book();

        $this->assertSame('failed', WhatsappLog::where('booking_id', $booking->id)->value('status'));
        $this->assertNotNull(Booking::find($booking->id));
    }

    public function test_successful_fonnte_response_marks_sent(): void
    {
        config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => 'token-uji']);
        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $booking = $this->book();

        $this->assertSame('sent', WhatsappLog::where('booking_id', $booking->id)->value('status'));
        Http::assertSent(fn ($request) => $request['target'] === '6281234567890'
            && $request->hasHeader('Authorization', 'token-uji'));
    }

    public function test_sent_message_is_not_sent_twice(): void
    {
        config(['whatsapp.driver' => 'fonnte', 'whatsapp.fonnte.token' => 'token-uji']);
        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $booking = $this->book();
        $log = WhatsappLog::where('booking_id', $booking->id)->sole();

        SendWhatsappMessage::dispatchSync($log->id); // dijalankan lagi

        Http::assertSentCount(1);
    }

    public function test_admin_can_open_message_history_and_templates(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = new User;
        $admin->forceFill(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin'])->save();

        $booking = $this->book();

        $this->actingAs($admin)->get('/admin/whatsapp-logs')->assertOk()->assertSee($booking->booking_code);

        WhatsappTemplate::create(['key' => 'booking_created', 'message' => 'x']);
        $this->actingAs($admin)->get('/admin/whatsapp-templates')->assertOk();
    }
}
