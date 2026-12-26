<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentException;
use App\Http\Requests\UploadProofRequest;
use App\Models\Booking;
use App\Services\PaymentService;
use App\Support\BookingAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentPageController extends Controller
{
    public function show(Booking $booking): View
    {
        $this->authorizeAccess($booking);

        $booking->load(['customer', 'payment', 'seats', 'vehicle', 'schedule.route']);

        return view('booking.pay', ['booking' => $booking, 'payment' => $booking->payment]);
    }

    public function upload(UploadProofRequest $request, Booking $booking, PaymentService $payments): RedirectResponse
    {
        $this->authorizeAccess($booking);

        try {
            $payments->submitProof($booking, $request->file('proof'));
        } catch (PaymentException $e) {
            return back()->withErrors(['proof' => $e->getMessage()]);
        }

        return redirect()
            ->route('booking.pay', $booking->booking_code)
            ->with('status', 'Bukti pembayaran terkirim. Admin akan memeriksanya.');
    }

    /** Hanya pemilik (yang punya akses di sesi) boleh melihat. Selain itu 404, agar kode tidak bisa ditebak. */
    private function authorizeAccess(Booking $booking): void
    {
        abort_unless(BookingAccess::has($booking->booking_code), 404);
    }
}
