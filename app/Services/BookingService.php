<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Events\BookingNotificationRequested;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\BookingStatusLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\Vehicle;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly BookingCodeGenerator $codes,
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Buat pemesanan bus.
     *
     * @param  array{name:string, nik:string, whatsapp:string, email?:?string}  $customer
     * @param  array<int, int|string>  $seatIds
     * @param  array{pickup_location:string, destination:string, notes?:?string}  $details
     *
     * @throws BookingException
     */
    public function createBusBooking(array $customer, int $scheduleId, array $seatIds, array $details): Booking
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        if ($seatIds === []) {
            throw BookingException::invalidSeats();
        }

        return DB::transaction(function () use ($customer, $scheduleId, $seatIds, $details) {
            // Kunci baris jadwal: pemesan lain untuk jadwal yang sama menunggu di sini.
            $schedule = Schedule::whereKey($scheduleId)->lockForUpdate()->firstOrFail();

            if ($schedule->status !== 'open' || ! $this->departureIsInFuture($schedule)) {
                throw BookingException::scheduleClosed();
            }

            $seatCount = Seat::whereIn('id', $seatIds)
                ->where('vehicle_id', $schedule->vehicle_id)
                ->where('is_active', true)
                ->count();

            if ($seatCount !== count($seatIds)) {
                throw BookingException::invalidSeats();
            }

            $alreadyTaken = BookingSeat::where('schedule_id', $schedule->id)
                ->whereIn('seat_id', $seatIds)
                ->exists();

            if ($alreadyTaken) {
                throw BookingException::seatUnavailable();
            }

            $date = $schedule->departure_date->toDateString();

            $booking = $this->persistBooking($customer, $details, [
                'service_type' => ServiceType::Bus,
                'vehicle_id' => $schedule->vehicle_id,
                'schedule_id' => $schedule->id,
                'start_date' => $date,
                'end_date' => $date,
                'pickup_time' => $schedule->departure_time,
                'passenger_count' => count($seatIds),
                'total_price' => $schedule->price_per_seat * count($seatIds),
            ]);

            try {
                foreach ($seatIds as $seatId) {
                    BookingSeat::create([
                        'booking_id' => $booking->id,
                        'schedule_id' => $schedule->id,
                        'seat_id' => $seatId,
                    ]);
                }
            } catch (UniqueConstraintViolationException) {
                // Penjaga terakhir (unique schedule_id + seat_id); transaksi ikut dibatalkan.
                throw BookingException::seatUnavailable();
            }

            return $booking->load(['customer', 'payment', 'seats']);
        });
    }

    /**
     * Buat pemesanan mobil untuk rentang tanggal (tanggal selesai ikut dihitung).
     *
     * @param  array{name:string, nik:string, whatsapp:string, email?:?string}  $customer
     * @param  array{pickup_location:string, destination:string, pickup_time?:?string, passenger_count?:int, notes?:?string}  $details
     *
     * @throws BookingException
     */
    public function createCarBooking(array $customer, int $vehicleId, string $startDate, string $endDate, array $details): Booking
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start) || $start->lt(today())) {
            throw BookingException::invalidDates();
        }

        return DB::transaction(function () use ($customer, $vehicleId, $start, $end, $details) {
            // Kunci baris kendaraan: pemesan lain untuk mobil yang sama menunggu di sini.
            $vehicle = Vehicle::whereKey($vehicleId)->lockForUpdate()->firstOrFail();

            if (! $vehicle->is_active || $vehicle->type !== ServiceType::Car || $vehicle->price_per_day === null) {
                throw BookingException::vehicleUnavailable();
            }

            if ($this->availability->carHasOverlap($vehicle->id, $start->toDateString(), $end->toDateString())) {
                throw BookingException::vehicleUnavailable();
            }

            $days = (int) round($start->diffInDays($end)) + 1;

            $booking = $this->persistBooking($customer, $details, [
                'service_type' => ServiceType::Car,
                'vehicle_id' => $vehicle->id,
                'schedule_id' => null,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'pickup_time' => $details['pickup_time'] ?? null,
                'passenger_count' => $details['passenger_count'] ?? 1,
                'total_price' => $vehicle->price_per_day * $days,
            ]);

            return $booking->load(['customer', 'payment']);
        });
    }

    /**
     * Satu-satunya pintu untuk mengubah status pemesanan.
     * Memvalidasi transisi, melepas kursi saat batal/ditolak, dan menulis log.
     *
     * @throws BookingException
     */
    public function transition(
        Booking $booking,
        BookingStatus $to,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $note = null,
    ): Booking {
        return DB::transaction(function () use ($booking, $to, $actorType, $actorId, $note) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw BookingException::invalidTransition($from, $to);
            }

            $payment = $locked->payment;

            if ($to === BookingStatus::Confirmed && $payment?->status !== PaymentStatus::Paid) {
                throw BookingException::paymentNotVerified();
            }

            if ($to === BookingStatus::Cancelled || $to === BookingStatus::Rejected) {
                $locked->cancel_reason = $note;

                // Lepas kursi agar bisa dipesan orang lain.
                $locked->bookingSeats()->delete();

                if ($payment && $payment->status->canTransitionTo(PaymentStatus::Expired)) {
                    $payment->update(['status' => PaymentStatus::Expired]);
                }
            }

            $locked->status = $to;
            $locked->save();

            $this->log($locked, $from, $to, $actorType, $actorId, $note);

            $notification = match (true) {
                $to === BookingStatus::Confirmed => 'booking_confirmed',
                $to === BookingStatus::Rejected => 'booking_rejected',
                $to === BookingStatus::Cancelled && $actorType === 'system' => 'booking_expired',
                $to === BookingStatus::Cancelled => 'booking_cancelled',
                default => null,
            };

            if ($notification !== null) {
                BookingNotificationRequested::afterCommit($locked, $notification);
            }

            return $locked;
        });
    }

    /**
     * Batalkan pemesanan pending yang melewati batas waktu bayar.
     * Pesanan yang buktinya sudah diunggah (menunggu verifikasi) tidak ikut dibatalkan,
     * karena keputusannya ada di admin.
     *
     * @return int jumlah pemesanan yang dibatalkan
     */
    public function expirePending(): int
    {
        $ids = Booking::where('status', BookingStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->whereHas('payment', fn ($q) => $q->whereIn('status', [
                PaymentStatus::Unpaid->value,
                PaymentStatus::Rejected->value,
            ]))
            ->pluck('id');

        $count = 0;

        foreach ($ids as $id) {
            try {
                $booking = Booking::findOrFail($id);
                $this->transition(
                    $booking,
                    BookingStatus::Cancelled,
                    'system',
                    null,
                    'Kedaluwarsa: melewati batas waktu pembayaran',
                );
                $count++;
            } catch (BookingException) {
                // Status berubah di antara query dan transaksi (mis. admin baru menindak); lewati.
            }
        }

        return $count;
    }

    /**
     * Simpan customer, booking, pembayaran awal, dan log. Dipanggil di dalam transaksi.
     *
     * @param  array<string, mixed>  $customerData
     * @param  array<string, mixed>  $details
     * @param  array<string, mixed>  $attributes
     */
    private function persistBooking(array $customerData, array $details, array $attributes): Booking
    {
        foreach (['pickup_location', 'destination'] as $key) {
            if (blank($details[$key] ?? null)) {
                throw new InvalidArgumentException("Data {$key} wajib diisi.");
            }
        }

        $customer = $this->upsertCustomer($customerData);

        $booking = Booking::create([
            'booking_code' => $this->codes->generate(),
            'customer_id' => $customer->id,
            'service_type' => $attributes['service_type'],
            'vehicle_id' => $attributes['vehicle_id'],
            'schedule_id' => $attributes['schedule_id'],
            'start_date' => $attributes['start_date'],
            'end_date' => $attributes['end_date'],
            'pickup_time' => $attributes['pickup_time'],
            'pickup_location' => $details['pickup_location'],
            'destination' => $details['destination'],
            'passenger_count' => $attributes['passenger_count'],
            'notes' => $details['notes'] ?? null,
            'total_price' => $attributes['total_price'],
            'status' => BookingStatus::Pending,
            'expires_at' => now()->addHours((int) config('booking.pending_expiry_hours', 24)),
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'method' => 'transfer',
            'amount' => $booking->total_price,
            'status' => PaymentStatus::Unpaid,
        ]);

        $this->log($booking, null, BookingStatus::Pending, 'customer', null, 'Pemesanan dibuat');

        BookingNotificationRequested::afterCommit($booking, 'booking_created');

        return $booking;
    }

    /** @param  array<string, mixed>  $data */
    private function upsertCustomer(array $data): Customer
    {
        $nik = preg_replace('/\D/', '', (string) $data['nik']) ?? '';
        $whatsapp = Phone::normalize((string) $data['whatsapp']);

        $customer = Customer::firstOrNew([
            'whatsapp' => $whatsapp,
            'nik_hash' => Customer::hashNik($nik),
        ]);

        $customer->fill([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'nik_encrypted' => $nik,
        ])->save();

        return $customer;
    }

    private function log(
        Booking $booking,
        ?BookingStatus $from,
        BookingStatus $to,
        string $actorType,
        ?int $actorId,
        ?string $note,
    ): void {
        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'note' => $note,
        ]);
    }

    private function departureIsInFuture(Schedule $schedule): bool
    {
        $departure = Carbon::parse($schedule->departure_date->toDateString().' '.$schedule->departure_time);

        return $departure->isFuture();
    }
}
