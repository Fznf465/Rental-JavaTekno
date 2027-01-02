<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Vehicle;

/**
 * Bentuk JSON untuk API. Satu tempat supaya format konsisten dan mudah dipakai aplikasi mobile.
 * Uang selalu bilangan bulat rupiah; tanggal "YYYY-MM-DD"; jam "HH:MM".
 */
final class ApiPresenter
{
    /** @return array<string, mixed> */
    public static function vehicle(Vehicle $vehicle): array
    {
        $isBus = $vehicle->type === ServiceType::Bus;

        return [
            'id' => $vehicle->id,
            'name' => $vehicle->name,
            'type' => $vehicle->type->value,
            'category' => $vehicle->category?->name,
            'capacity' => (int) $vehicle->capacity,
            'facilities' => $vehicle->facilities ?? [],
            'photo_url' => $vehicle->photo_path ? asset('storage/'.$vehicle->photo_path) : null,
            'price_per_day' => $isBus || $vehicle->price_per_day === null ? null : (int) $vehicle->price_per_day,
            // Hanya ada kalau dimuat lewat CatalogService::vehicles() (bus).
            'min_seat_price' => $isBus && isset($vehicle->getAttributes()['min_seat_price'])
                ? (int) $vehicle->getAttributes()['min_seat_price'] : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function schedule(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'route' => [
                'id' => $schedule->route->id,
                'origin' => $schedule->route->origin,
                'destination' => $schedule->route->destination,
            ],
            'departure_date' => $schedule->departure_date->toDateString(),
            'departure_time' => substr((string) $schedule->departure_time, 0, 5),
            'price_per_seat' => $schedule->price_per_seat,
            'seats_left' => isset($schedule->getAttributes()['seats_left']) ? (int) $schedule->getAttributes()['seats_left'] : null,
            'vehicle' => $schedule->relationLoaded('vehicle')
                ? ['id' => $schedule->vehicle->id, 'name' => $schedule->vehicle->name]
                : null,
        ];
    }

    /** @return array{bank_name: mixed, account_number: mixed, account_name: mixed} */
    public static function paymentInfo(): array
    {
        return [
            'bank_name' => config('payment.bank_name'),
            'account_number' => config('payment.account_number'),
            'account_name' => config('payment.account_name'),
        ];
    }

    /** @return array<string, mixed> */
    public static function booking(Booking $booking): array
    {
        $booking->loadMissing(['customer', 'payment', 'seats', 'vehicle', 'schedule.route']);
        $payment = $booking->payment;

        $expired = $booking->expires_at !== null && $booking->expires_at->isPast();
        $pending = $booking->status === BookingStatus::Pending;
        $unpaidOrRejected = in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true);
        $canUploadProof = $pending && ! $expired && $unpaidOrRejected;

        return [
            'code' => $booking->booking_code,
            'service_type' => $booking->service_type->value,
            'status' => ['value' => $booking->status->value, 'label' => $booking->status->label()],
            'customer' => [
                'name' => $booking->customer->name,
                'whatsapp' => $booking->customer->whatsapp,
                'email' => $booking->customer->email,
                'nik_masked' => $booking->customer->maskedNik(),
            ],
            'vehicle' => ['id' => $booking->vehicle->id, 'name' => $booking->vehicle->name],
            'route' => $booking->schedule
                ? ['origin' => $booking->schedule->route->origin, 'destination' => $booking->schedule->route->destination]
                : null,
            'start_date' => $booking->start_date->toDateString(),
            'end_date' => $booking->end_date->toDateString(),
            'pickup_time' => $booking->pickup_time ? substr((string) $booking->pickup_time, 0, 5) : null,
            'pickup_location' => $booking->pickup_location,
            'destination' => $booking->destination,
            'passenger_count' => $booking->passenger_count === null ? null : (int) $booking->passenger_count,
            'seats' => $booking->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->values()->all(),
            'notes' => $booking->notes,
            // Alasan tolak/batal (null bila tidak ada). Bukti ditolak: payment.reject_reason.
            'cancel_reason' => $booking->cancel_reason,
            'total_price' => $booking->total_price,
            'expires_at' => $booking->expires_at?->toIso8601String(),
            'created_at' => $booking->created_at?->toIso8601String(),
            'payment' => [
                'method' => $payment->method,
                'status' => ['value' => $payment->status->value, 'label' => $payment->status->label()],
                'amount' => $payment->amount,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'reject_reason' => $payment->reject_reason,
                'can_upload_proof' => $canUploadProof,
                // Rekening tujuan hanya relevan selama customer masih bisa membayar.
                'bank_account' => $canUploadProof ? self::paymentInfo() : null,
            ],
            'can_cancel' => $pending && $unpaidOrRejected,
            'can_view_ticket' => in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Ongoing, BookingStatus::Completed], true),
        ];
    }
}
