<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LookupBookingRequest;
use App\Http\Requests\StoreBusBookingRequest;
use App\Http\Requests\StoreCarBookingRequest;
use App\Http\Requests\UploadProofRequest;
use App\Models\Booking;
use App\Models\Schedule;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Support\ApiPresenter;
use App\Support\BookingToken;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;

/**
 * Pemesanan lewat API. Controller tipis: validasi memakai FormRequest yang sama dengan web,
 * keputusan bisnis tetap di BookingService / PaymentService.
 */
class BookingApiController extends Controller
{
    public function storeBus(StoreBusBookingRequest $request, BookingService $bookings): JsonResponse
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
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->created($booking);
    }

    public function storeCar(StoreCarBookingRequest $request, BookingService $bookings): JsonResponse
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
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->created($booking);
    }

    /** Cek Booking: kode + nomor WhatsApp. Berhasil = dapat token akses. */
    public function lookup(LookupBookingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $whatsapp = Phone::normalize($data['whatsapp']);

        $booking = Booking::where('booking_code', $data['booking_code'])
            ->whereHas('customer', fn ($q) => $q->where('whatsapp', $whatsapp))
            ->first();

        if (! $booking) {
            // Pesan sama untuk "kode salah" dan "nomor salah": tidak membocorkan mana yang benar.
            return response()->json(['message' => 'Kode booking atau nomor WhatsApp tidak cocok.'], 422);
        }

        return response()->json([
            'data' => ApiPresenter::booking($booking),
            'access_token' => BookingToken::issue($booking->booking_code),
        ]);
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json(['data' => ApiPresenter::booking($booking)]);
    }

    public function proof(UploadProofRequest $request, Booking $booking, PaymentService $payments): JsonResponse
    {
        try {
            $payments->submitProof($booking, $request->file('proof'));
        } catch (PaymentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => ApiPresenter::booking($booking->fresh())]);
    }

    public function cancel(Booking $booking, BookingService $bookings): JsonResponse
    {
        $booking->loadMissing('payment');

        // Sama dengan halaman web: yang sudah menunggu verifikasi diputuskan admin, bukan dibatalkan sepihak.
        $cancellable = $booking->status === \App\Enums\BookingStatus::Pending
            && in_array($booking->payment?->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true);

        if (! $cancellable) {
            return response()->json(['message' => 'Pemesanan ini tidak dapat dibatalkan sendiri. Hubungi admin.'], 422);
        }

        try {
            $bookings->transition($booking, \App\Enums\BookingStatus::Cancelled, 'customer', null, 'Dibatalkan oleh customer');
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => ApiPresenter::booking($booking->fresh())]);
    }

    /** E-tiket (data) untuk pemesanan yang sudah dikonfirmasi. `qr_value` untuk dibuat QR di aplikasi. */
    public function ticket(Booking $booking): JsonResponse
    {
        $data = ApiPresenter::booking($booking);

        abort_unless($data['can_view_ticket'], 404);

        return response()->json(['data' => $data + [
            'invoice_number' => 'INV-'.$booking->booking_code,
            'qr_value' => $booking->booking_code,
        ]]);
    }

    private function created(Booking $booking): JsonResponse
    {
        return response()->json([
            'data' => ApiPresenter::booking($booking),
            'access_token' => BookingToken::issue($booking->booking_code),
        ], 201);
    }
}
