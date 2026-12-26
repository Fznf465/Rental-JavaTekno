<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Requests\StoreBusBookingRequest;
use App\Models\Schedule;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BookingAccess;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Form pemesanan bus: peta kursi + data pemesan. */
    public function create(Request $request, AvailabilityService $availability): View|RedirectResponse
    {
        // Pemesanan mobil dibuat di langkah berikutnya.
        if ($request->filled('vehicle')) {
            return redirect()
                ->route('catalog.show', $request->integer('vehicle'))
                ->with('notice', 'Formulir sewa mobil sedang disiapkan.');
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
}
