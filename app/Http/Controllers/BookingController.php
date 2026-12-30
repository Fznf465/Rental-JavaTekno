<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Exceptions\BookingException;
use App\Http\Requests\StoreBusBookingRequest;
use App\Http\Requests\StoreCarBookingRequest;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BookingAccess;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Form pemesanan: bus (?schedule=ID) atau mobil (?vehicle=ID). */
    public function create(Request $request, AvailabilityService $availability): View
    {
        if ($request->filled('vehicle')) {
            return $this->createCar($request->integer('vehicle'));
        }

        $schedule = Schedule::with(['route', 'vehicle'])->find($request->integer('schedule'));

        $departure = $schedule
            ? Carbon::parse($schedule->departure_date->toDateString().' '.$schedule->departure_time)
            : null;

        abort_unless(
            $schedule && $schedule->status === 'open' && $schedule->vehicle->is_active && $departure->isFuture(),
            404,
        );

        return view('booking.create', [
            'schedule' => $schedule,
            'seats' => $availability->seatMap($schedule)->values(),
            'maxSeats' => StoreBusBookingRequest::MAX_SEATS,
        ]);
    }

    private function createCar(int $vehicleId): View
    {
        $vehicle = Vehicle::with('category')->find($vehicleId);

        abort_unless(
            $vehicle && $vehicle->is_active && $vehicle->type === ServiceType::Car && $vehicle->price_per_day !== null,
            404,
        );

        // Rentang tanggal yang sudah terisi, ditampilkan agar customer memilih tanggal lain.
        $booked = Booking::active()
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get(['start_date', 'end_date']);

        return view('booking.create-car', ['vehicle' => $vehicle, 'booked' => $booked]);
    }

    public function store(StoreBusBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();
        $schedule = Schedule::with('route')->findOrFail($data['schedule_id']);

        try {
            $booking = $bookings->createBusBooking(
                [
                    'name' => $data['name'],
                    'nik' => $data['nik'],
                    'whatsapp' => $data['whatsapp'],
                    'email' => $data['email'] ?? null,
                ],
                $schedule->id,
                $data['seats'],
                [
                    'pickup_location' => $data['pickup_location'],
                    // Tujuan ditentukan rute jadwal, bukan input pengguna.
                    'destination' => $schedule->route->destination,
                    'notes' => $data['notes'] ?? null,
                ],
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['seats' => $e->getMessage()]);
        }

        BookingAccess::grant($booking->booking_code);

        return redirect()->route('booking.pay', $booking->booking_code);
    }

    public function storeCar(StoreCarBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();

        try {
            $booking = $bookings->createCarBooking(
                [
                    'name' => $data['name'],
                    'nik' => $data['nik'],
                    'whatsapp' => $data['whatsapp'],
                    'email' => $data['email'] ?? null,
                ],
                (int) $data['vehicle_id'],
                $data['start_date'],
                $data['end_date'],
                [
                    'pickup_location' => $data['pickup_location'],
                    'destination' => $data['destination'],
                    'pickup_time' => $data['pickup_time'] ?? null,
                    'passenger_count' => (int) $data['passenger_count'],
                    'notes' => $data['notes'] ?? null,
                ],
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['start_date' => $e->getMessage()]);
        }

        BookingAccess::grant($booking->booking_code);

        return redirect()->route('booking.pay', $booking->booking_code);
    }
}
