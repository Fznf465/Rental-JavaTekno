<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Widgets\ReportStats;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportAndCustomerTest extends TestCase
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

        Filament::setCurrentPanel('admin');

        $category = VehicleCategory::create(['name' => 'Mobil MPV', 'service_type' => 'car']);
        $this->car = Vehicle::create([
            'category_id' => $category->id, 'name' => 'Mobil Uji', 'type' => 'car',
            'plate_number' => 'M 1 UJI', 'capacity' => 5, 'price_per_day' => 400000, 'is_active' => true,
        ]);
    }

    private ?User $admin = null;

    /** Admin dibuat sekali per test; panggilan berikutnya memakai pengguna yang sama (email harus unik). */
    private function admin(): User
    {
        if ($this->admin === null) {
            $this->admin = new User;
            $this->admin->forceFill([
                'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'rahasia-123', 'role' => 'admin',
            ])->save();
        }

        return $this->admin;
    }

    /** Buat pemesanan mobil 1 hari (400.000) mulai $offset hari dari sekarang, dengan status tertentu. */
    private function makeBooking(int $offset, BookingStatus $status, string $nik = '3201010101010001'): Booking
    {
        $date = now()->addDays($offset)->toDateString();

        $booking = app(BookingService::class)->createCarBooking(
            ['name' => 'Budi', 'nik' => $nik, 'whatsapp' => '081234567890'],
            $this->car->id,
            $date,
            $date,
            ['pickup_location' => 'A', 'destination' => 'B'],
        );

        // Atur status langsung hanya untuk menyiapkan data uji.
        $booking->forceFill(['status' => $status])->save();

        return $booking;
    }

    private function range(): array
    {
        return [CarbonImmutable::now()->startOfDay(), CarbonImmutable::now()->endOfDay()];
    }

    public function test_revenue_counts_only_confirmed_ongoing_and_completed(): void
    {
        $this->makeBooking(1, BookingStatus::Confirmed);
        $this->makeBooking(2, BookingStatus::Completed);
        $this->makeBooking(3, BookingStatus::Pending);
        $this->makeBooking(4, BookingStatus::Cancelled);
        $this->makeBooking(5, BookingStatus::Rejected);

        [$from, $to] = $this->range();
        $summary = app(ReportService::class)->summary($from, $to);

        $this->assertSame(5, $summary['bookings']);
        $this->assertSame(800000, $summary['revenue']);
        $this->assertSame(0, $summary['bus']);
        $this->assertSame(5, $summary['car']);
        $this->assertSame(2, $summary['cancelled']);
        $this->assertSame(2, $summary['active']); // hanya pending dan confirmed (yang menahan kursi/kendaraan)
    }

    public function test_summary_ignores_bookings_outside_the_range(): void
    {
        $old = $this->makeBooking(1, BookingStatus::Confirmed);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        [$from, $to] = $this->range();

        $this->assertSame(0, app(ReportService::class)->summary($from, $to)['bookings']);
        $this->assertSame(0, app(ReportService::class)->summary($from, $to)['revenue']);
    }

    public function test_revenue_by_day_fills_empty_days_with_zero(): void
    {
        $booking = $this->makeBooking(1, BookingStatus::Confirmed);
        $booking->forceFill(['created_at' => now()->subDays(2)])->save();

        $from = CarbonImmutable::now()->subDays(3)->startOfDay();
        $to = CarbonImmutable::now()->endOfDay();

        $days = app(ReportService::class)->revenueByDay($from, $to);

        $this->assertCount(4, $days);
        $this->assertSame(400000, $days[now()->subDays(2)->toDateString()]);
        $this->assertSame(0, $days[now()->toDateString()]);
        $this->assertSame(400000, array_sum($days));
    }

    public function test_range_defaults_swaps_and_clamps(): void
    {
        $service = app(ReportService::class);

        [$from, $to] = $service->range(null, null);
        $this->assertTrue($from->isSameDay(now()->startOfMonth()));
        $this->assertTrue($to->isSameDay(now()));

        [$from, $to] = $service->range('2026-12-20', '2026-12-10'); // terbalik
        $this->assertSame('2026-12-10', $from->toDateString());
        $this->assertSame('2026-12-20', $to->toDateString());

        [$from, $to] = $service->range('2020-01-01', '2026-12-20'); // terlalu panjang
        $this->assertSame(ReportService::MAX_DAYS, (int) $from->diffInDays($to->startOfDay()) + 1);
    }

    public function test_dashboard_renders_for_admin_and_is_forbidden_for_others(): void
    {
        $this->makeBooking(1, BookingStatus::Confirmed);

        // Widget dimuat belakangan lewat Livewire, jadi HTML awal hanya memuat kerangka halaman.
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Dashboard dan laporan');

        $staff = new User;
        $staff->forceFill(['name' => 'Staff', 'email' => 'staff@example.test', 'password' => 'rahasia-123', 'role' => 'staff'])->save();
        $this->actingAs($staff)->get('/admin')->assertForbidden();
    }

    public function test_stats_widget_shows_revenue_of_confirmed_bookings(): void
    {
        $this->makeBooking(1, BookingStatus::Confirmed);
        $this->makeBooking(2, BookingStatus::Pending); // tidak dihitung sebagai pendapatan

        Livewire::actingAs($this->admin())->test(ReportStats::class)
            ->assertSee('Pendapatan')
            ->assertSee('Rp 400.000')
            ->assertSee('Menunggu verifikasi');
    }

    public function test_customer_list_shows_masked_nik_and_totals(): void
    {
        $this->makeBooking(1, BookingStatus::Confirmed);
        $this->makeBooking(3, BookingStatus::Pending);

        $customer = Customer::firstOrFail();

        $this->actingAs($this->admin())->get('/admin/customers')
            ->assertOk()
            ->assertSee('Budi')
            ->assertDontSee('3201010101010001');

        Livewire::actingAs($this->admin())->test(ListCustomers::class)
            ->assertCanSeeTableRecords([$customer]);

        $this->actingAs($this->admin())->get('/admin/customers/'.$customer->getRouteKey())
            ->assertOk()
            ->assertDontSee('3201010101010001');
    }

    public function test_customers_cannot_be_created_from_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/customers/create')->assertNotFound();
    }
}
