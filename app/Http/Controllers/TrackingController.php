<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Http\Requests\LookupBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\BookingAccess;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Cek Booking tanpa akun: kode booking + nomor WhatsApp. */
class TrackingController extends Controller
{
    public function form(): View
    {
        return view('booking.lookup');
    }

    public function lookup(LookupBookingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $whatsapp = Phone::normalize($data['whatsapp']);

        $booking = Booking::where('booking_code', $data['booking_code'])
            ->whereHas('customer', fn ($q) => $q->where('whatsapp', $whatsapp))
            ->first();

        if (! $booking) {
            // Pesan sama untuk "kode salah" dan "nomor salah": tidak membocorkan mana yang benar.
            return back()->withInput()->withErrors([
                'booking_code' => 'Kode booking atau nomor WhatsApp tidak cocok.',
            ]);
        }

        BookingAccess::grant($booking->booking_code);

        return redirect()->route('booking.pay', $booking->booking_code);
    }

    public function ticket(Booking $booking): View
    {
        abort_unless(BookingAccess::has($booking->booking_code), 404);

        // Tiket hanya untuk pemesanan yang sudah dikonfirmasi admin.
        abort_unless(
            in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Ongoing, BookingStatus::Completed], true),
            404,
        );

        $booking->load(['customer', 'payment', 'seats', 'vehicle', 'schedule.route']);

        return view('booking.ticket', ['booking' => $booking]);
    }

    public function cancel(Booking $booking, BookingService $bookings): RedirectResponse
    {
        abort_unless(BookingAccess::has($booking->booking_code), 404);

        $payment = $booking->payment;

        // Bukti yang sudah diunggah dan menunggu verifikasi diputuskan admin, bukan dibatalkan sepihak.
        $cancellable = $booking->status === BookingStatus::Pending
            && in_array($payment?->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true);

        if (! $cancellable) {
            return back()->withErrors(['cancel' => 'Pemesanan ini tidak dapat dibatalkan sendiri. Hubungi admin.']);
        }

        try {
            $bookings->transition($booking, BookingStatus::Cancelled, 'customer', null, 'Dibatalkan oleh customer');
        } catch (BookingException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()
            ->route('booking.pay', $booking->booking_code)
            ->with('status', 'Pemesanan dibatalkan. Kursi sudah dilepas.');
    }
}
