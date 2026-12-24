<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\TravelRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // RefreshDatabase mengosongkan database: jangan sampai mengenai MySQL development.
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: null);

        if ($connection !== 'sqlite') {
            $this->markTestSkipped('Test ini hanya boleh jalan di sqlite (atur DB_CONNECTION dan DB_DATABASE di phpunit.xml).');
        }

        parent::setUp();

        Storage::fake(PaymentService::DISK);
    }

    private function payments(): PaymentService
    {
        return app(PaymentService::class);
    }

    private function bookings(): BookingService
    {
        return app(BookingService::class);
    }

    private function proofFile(string $name = 'bukti.png'): UploadedFile
    {
        // PNG 1x1 piksel (tanpa butuh ekstensi GD).
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function newBooking(): Booking
    {
        $category = VehicleCategory::create(['name' => 'Bus Test', 'service_type' => 'bus']);
        $bus = Vehicle::create([
            'category_id' => $category->id,
            'name' => 'Bus Test',
            'type' => 'bus',
            'plate_number' => 'T 1 TEST',
            'capacity' => 2,
        ]);

        $seat = Seat::create(['vehicle_id' => $bus->id, 'seat_number' => '1', 'row_no' => 1, 'col_no' => 1]);
        $route = TravelRoute::create(['origin' => 'A', 'destination' => 'B']);

        $schedule = Schedule::create([
            'vehicle_id' => $bus->id,
            'route_id' => $route->id,
            'departure_date' => now()->addDays(3)->toDateString(),
            'departure_time' => '08:00:00',
            'price_per_seat' => 100000,
            'status' => 'open',
        ]);

        return $this->bookings()->createBusBooking(
            ['name' => 'Budi', 'nik' => '3201010101010001', 'whatsapp' => '081234567890'],
            $schedule->id,
            [$seat->id],
            ['pickup_location' => 'Terminal A', 'destination' => 'Terminal B'],
        );
    }

    public function test_submit_proof_stores_file_privately_and_waits_for_verification(): void
    {
        $booking = $this->newBooking();

        $payment = $this->payments()->submitProof($booking, $this->proofFile());

        $this->assertSame(PaymentStatus::WaitingVerification, $payment->status);
        $this->assertStringStartsWith('payment-proofs/'.$booking->booking_code, $payment->proof_path);
        Storage::disk(PaymentService::DISK)->assertExists($payment->proof_path);
        $this->assertSame(2, $booking->statusLogs()->count()); // dibuat + bukti diunggah
    }

    public function test_invalid_files_are_rejected_and_nothing_is_stored(): void
    {
        $booking = $this->newBooking();

        $pdf = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf');
        $tooBig = UploadedFile::fake()->create('besar.png', 3000, 'image/png');

        foreach ([$pdf, $tooBig] as $file) {
            try {
                $this->payments()->submitProof($booking, $file);
                $this->fail('Seharusnya ditolak: '.$file->getClientOriginalName());
            } catch (PaymentException) {
                // diharapkan
            }
        }

        $this->assertSame(PaymentStatus::Unpaid, $booking->payment()->first()->status);
        $this->assertSame([], Storage::disk(PaymentService::DISK)->allFiles());
    }

    public function test_cannot_submit_again_while_waiting_verification(): void
    {
        $booking = $this->newBooking();
        $this->payments()->submitProof($booking, $this->proofFile());

        $this->expectException(PaymentException::class);
        $this->payments()->submitProof($booking, $this->proofFile('lagi.png'));
    }

    public function test_cannot_submit_after_payment_window_closed(): void
    {
        $booking = $this->newBooking();
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->expectException(PaymentException::class);
        $this->payments()->submitProof($booking, $this->proofFile());
    }

    public function test_verify_marks_paid_and_allows_booking_confirmation(): void
    {
        $admin = User::factory()->create();
        $booking = $this->newBooking();
        $payment = $this->payments()->submitProof($booking, $this->proofFile());

        $paid = $this->payments()->verify($payment, $admin->id);

        $this->assertSame(PaymentStatus::Paid, $paid->status);
        $this->assertSame($admin->id, $paid->verified_by);
        $this->assertNotNull($paid->paid_at);

        $confirmed = $this->bookings()->transition($booking->fresh(), BookingStatus::Confirmed, 'admin', $admin->id);
        $this->assertSame(BookingStatus::Confirmed, $confirmed->status);
    }

    public function test_verify_requires_waiting_verification(): void
    {
        $admin = User::factory()->create();
        $booking = $this->newBooking();

        $this->expectException(PaymentException::class);
        $this->payments()->verify($booking->payment, $admin->id); // masih unpaid
    }

    public function test_reject_needs_a_reason_and_keeps_the_proof_for_review(): void
    {
        $admin = User::factory()->create();
        $booking = $this->newBooking();
        $payment = $this->payments()->submitProof($booking, $this->proofFile());

        try {
            $this->payments()->rejectProof($payment, $admin->id, '   ');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (PaymentException) {
            $this->assertSame(PaymentStatus::WaitingVerification, $payment->fresh()->status);
        }

        $rejected = $this->payments()->rejectProof($payment, $admin->id, 'Nominal tidak sesuai');

        $this->assertSame(PaymentStatus::Rejected, $rejected->status);
        $this->assertSame('Nominal tidak sesuai', $rejected->reject_reason);
        Storage::disk(PaymentService::DISK)->assertExists($rejected->proof_path);
    }

    public function test_reupload_after_rejection_replaces_the_old_file(): void
    {
        $admin = User::factory()->create();
        $booking = $this->newBooking();
        $first = $this->payments()->submitProof($booking, $this->proofFile());
        $oldPath = $first->proof_path;

        $this->payments()->rejectProof($first, $admin->id, 'Buram');

        $second = $this->payments()->submitProof($booking, $this->proofFile('ulang.png'));

        $this->assertSame(PaymentStatus::WaitingVerification, $second->status);
        $this->assertNull($second->reject_reason);
        $this->assertNotSame($oldPath, $second->proof_path);
        Storage::disk(PaymentService::DISK)->assertMissing($oldPath);
        Storage::disk(PaymentService::DISK)->assertExists($second->proof_path);
    }

    public function test_verify_is_refused_after_booking_was_cancelled(): void
    {
        $admin = User::factory()->create();
        $booking = $this->newBooking();
        $payment = $this->payments()->submitProof($booking, $this->proofFile());

        $this->bookings()->transition($booking, BookingStatus::Cancelled, 'admin', $admin->id, 'Dibatalkan');

        try {
            $this->payments()->verify($payment, $admin->id);
            $this->fail('Pembayaran pemesanan yang dibatalkan tidak boleh dilunasi.');
        } catch (PaymentException) {
            $this->assertNotSame(PaymentStatus::Paid, $payment->fresh()->status);
        }
    }

    public function test_proof_response_is_served_only_when_the_file_exists(): void
    {
        $booking = $this->newBooking();

        try {
            $this->payments()->proofResponse($booking->payment); // belum ada bukti
            $this->fail('Seharusnya gagal karena belum ada bukti.');
        } catch (PaymentException) {
            // diharapkan
        }

        $payment = $this->payments()->submitProof($booking, $this->proofFile());

        $this->assertSame(200, $this->payments()->proofResponse($payment)->getStatusCode());
    }
}
