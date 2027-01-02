<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Exceptions\PaymentException;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PaymentService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/**
 * Aksi admin pada pemesanan. Tidak ada logika bisnis di sini: semuanya dilempar ke
 * PaymentService / BookingService, sama seperti halaman customer. Admin tidak pernah
 * mengubah kolom status langsung.
 */
class BookingActions
{
    /** @return array<int, Action> */
    public static function all(): array
    {
        return [
            self::verifyPayment(),
            self::rejectProof(),
            self::confirm(),
            self::reject(),
            self::transition('startTrip', 'Mulai perjalanan', BookingStatus::Ongoing, 'info',
                fn (Booking $b) => $b->status === BookingStatus::Confirmed),
            self::transition('complete', 'Selesaikan', BookingStatus::Completed, 'success',
                fn (Booking $b) => $b->status === BookingStatus::Ongoing),
            self::cancel(),
        ];
    }

    private static function verifyPayment(): Action
    {
        return Action::make('verifyPayment')
            ->label('Verifikasi pembayaran')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Pastikan nominal dan nama pengirim pada bukti sudah sesuai.')
            ->visible(fn (Booking $record) => self::waitingVerification($record))
            ->action(function (Booking $record) {
                self::guard(function () use ($record) {
                    app(PaymentService::class)->verify($record->payment, (int) auth()->id());
                }, $record, 'Pembayaran diverifikasi lunas.');
            });
    }

    private static function rejectProof(): Action
    {
        return Action::make('rejectProof')
            ->label('Tolak bukti')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->schema([
                Textarea::make('reason')->label('Alasan penolakan')->required()->maxLength(300),
            ])
            ->visible(fn (Booking $record) => self::waitingVerification($record))
            ->action(function (Booking $record, array $data) {
                self::guard(function () use ($record, $data) {
                    app(PaymentService::class)->rejectProof($record->payment, (int) auth()->id(), $data['reason']);
                }, $record, 'Bukti ditolak. Customer dapat mengunggah ulang.');
            });
    }

    private static function confirm(): Action
    {
        return self::transition('confirmBooking', 'Konfirmasi pemesanan', BookingStatus::Confirmed, 'success',
            fn (Booking $b) => $b->status === BookingStatus::Pending && $b->payment?->status === PaymentStatus::Paid);
    }

    /** Admin menolak pemesanan baru (status "Ditolak"). Beda dengan Batalkan: khusus pemesanan yang masih menunggu. */
    private static function reject(): Action
    {
        return Action::make('rejectBooking')
            ->label('Tolak pemesanan')
            ->icon('heroicon-o-hand-raised')
            ->color('danger')
            ->modalDescription('Pemesanan ditolak dan kursi dilepas. Jika pembayaran sudah lunas, pengembalian dana dilakukan manual.')
            ->schema([
                Textarea::make('reason')->label('Alasan penolakan')->required()->maxLength(300),
            ])
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Pending
                // Bukti yang menunggu diperiksa harus diputuskan dulu (verifikasi atau tolak bukti).
                && ! self::waitingVerification($record))
            ->action(function (Booking $record, array $data) {
                self::guard(function () use ($record, $data) {
                    app(BookingService::class)->transition($record, BookingStatus::Rejected, 'admin', (int) auth()->id(), $data['reason']);
                }, $record, 'Pemesanan ditolak dan kursi dilepas.');
            });
    }

    private static function cancel(): Action
    {
        return Action::make('cancelBooking')
            ->label('Batalkan pemesanan')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->schema([
                Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(300),
            ])
            ->visible(fn (Booking $record) => in_array($record->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)
                // Bukti yang menunggu diperiksa harus diputuskan dulu (verifikasi atau tolak).
                && ! self::waitingVerification($record))
            ->action(function (Booking $record, array $data) {
                self::guard(function () use ($record, $data) {
                    app(BookingService::class)->transition($record, BookingStatus::Cancelled, 'admin', (int) auth()->id(), $data['reason']);
                }, $record, 'Pemesanan dibatalkan dan kursi dilepas.');
            });
    }

    /** Aksi transisi status sederhana (konfirmasi dialog, tanpa isian). */
    private static function transition(string $name, string $label, BookingStatus $to, string $color, Closure $visible): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->requiresConfirmation()
            ->visible($visible)
            ->action(function (Booking $record) use ($to) {
                self::guard(function () use ($record, $to) {
                    app(BookingService::class)->transition($record, $to, 'admin', (int) auth()->id());
                }, $record, 'Status pemesanan diubah menjadi '.$to->label().'.');
            });
    }

    private static function waitingVerification(Booking $booking): bool
    {
        return $booking->status === BookingStatus::Pending
            && $booking->payment?->status === PaymentStatus::WaitingVerification;
    }

    /** Jalankan aksi; tampilkan pesan galat bisnis sebagai notifikasi, bukan halaman error. */
    private static function guard(Closure $work, Booking $record, string $successMessage): void
    {
        try {
            $work();
        } catch (BookingException|PaymentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        } finally {
            // Muat ulang agar tampilan dan visibilitas tombol mengikuti status terbaru.
            $record->refresh();
        }

        Notification::make()->title($successMessage)->success()->send();
    }
}
