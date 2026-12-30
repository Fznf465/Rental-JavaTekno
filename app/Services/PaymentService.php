<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Events\BookingNotificationRequested;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Pembayaran transfer manual: customer mengunggah bukti, admin memverifikasi atau menolak.
 * Status pemesanan TIDAK diubah di sini; konfirmasi pemesanan tetap lewat BookingService::transition().
 */
class PaymentService
{
    /** Disk privat (storage/app/private). Jangan pindah ke disk 'public'. */
    public const DISK = 'local';

    private const MAX_BYTES = 2 * 1024 * 1024;

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Customer mengunggah (atau mengunggah ulang) bukti transfer.
     * Pemanggil (controller) bertanggung jawab memastikan pengunggah memang pemilik pemesanan.
     *
     * @throws PaymentException
     */
    public function submitProof(Booking $booking, UploadedFile $file): Payment
    {
        $this->assertValidProof($file);

        $newPath = null;
        $oldPath = null;

        try {
            $payment = DB::transaction(function () use ($booking, $file, &$newPath, &$oldPath) {
                // Urutan kunci sama dengan BookingService::transition(): pemesanan dulu, lalu pembayaran.
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $payment = Payment::where('booking_id', $locked->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== BookingStatus::Pending) {
                    throw PaymentException::bookingNotPayable();
                }

                if (! $payment->status->canTransitionTo(PaymentStatus::WaitingVerification)) {
                    throw PaymentException::proofNotAllowed($payment->status);
                }

                if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                    throw PaymentException::paymentWindowClosed();
                }

                $stored = Storage::disk(self::DISK)->putFile('payment-proofs/'.$locked->booking_code, $file);

                if ($stored === false) {
                    throw new RuntimeException('Gagal menyimpan bukti pembayaran.');
                }

                $newPath = $stored;
                $oldPath = $payment->proof_path;

                $payment->update([
                    'status' => PaymentStatus::WaitingVerification,
                    'proof_path' => $newPath,
                    'reject_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $this->log($locked, 'customer', null, 'Bukti pembayaran diunggah');
                BookingNotificationRequested::afterCommit($locked, 'payment_waiting');

                return $payment;
            });
        } catch (Throwable $e) {
            // Transaksi dibatalkan: jangan tinggalkan file yatim.
            if ($newPath !== null) {
                Storage::disk(self::DISK)->delete($newPath);
            }

            throw $e;
        }

        // Berkas lama (setelah bukti ditolak lalu diunggah ulang) dihapus setelah commit.
        if ($oldPath !== null && $oldPath !== $newPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        return $payment->fresh();
    }

    /**
     * Admin menyatakan pembayaran lunas. Pemesanan masih `pending`;
     * admin lalu menerimanya lewat BookingService::transition(Confirmed).
     *
     * @throws PaymentException
     */
    public function verify(Payment $payment, int $adminId): Payment
    {
        return DB::transaction(function () use ($payment, $adminId) {
            [$booking, $locked] = $this->lockForReview($payment);

            $locked->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'verified_by' => $adminId,
                'verified_at' => now(),
                'reject_reason' => null,
            ]);

            $this->log($booking, 'admin', $adminId, 'Pembayaran diverifikasi lunas');
            BookingNotificationRequested::afterCommit($booking, 'payment_verified');

            return $locked;
        });
    }

    /**
     * Admin menolak bukti (mis. buram atau nominal salah). Customer dapat mengunggah ulang.
     *
     * @throws PaymentException
     */
    public function rejectProof(Payment $payment, int $adminId, string $reason): Payment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw PaymentException::rejectReasonRequired();
        }

        return DB::transaction(function () use ($payment, $adminId, $reason) {
            [$booking, $locked] = $this->lockForReview($payment);

            $locked->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $adminId,
                'verified_at' => now(),
                'reject_reason' => $reason,
            ]);

            $this->log($booking, 'admin', $adminId, 'Bukti pembayaran ditolak: '.$reason);
            BookingNotificationRequested::afterCommit($booking, 'payment_rejected');

            return $locked;
        });
    }

    /**
     * Respons gambar bukti untuk admin. Berkas ada di disk privat, jadi hanya bisa
     * dilayani lewat route yang sudah dilindungi (middleware admin).
     *
     * @throws PaymentException
     */
    public function proofResponse(Payment $payment): StreamedResponse
    {
        $path = $payment->proof_path;
        $disk = Storage::disk(self::DISK);

        if (blank($path) || ! $disk->exists($path)) {
            throw PaymentException::proofMissing();
        }

        return $disk->response($path);
    }

    /**
     * Kunci pemesanan lalu pembayaran, lalu pastikan pembayaran layak ditinjau.
     *
     * @return array{0: Booking, 1: Payment}
     */
    private function lockForReview(Payment $payment): array
    {
        $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
        $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

        // Pemesanan yang sudah dibatalkan/ditolak tidak boleh dianggap lunas.
        if ($booking->status !== BookingStatus::Pending) {
            throw PaymentException::bookingNotPayable();
        }

        if ($locked->status !== PaymentStatus::WaitingVerification) {
            throw PaymentException::notWaitingVerification();
        }

        if (blank($locked->proof_path)) {
            throw PaymentException::proofMissing();
        }

        return [$booking, $locked];
    }

    private function assertValidProof(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! $file->isValid()
            || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)
            || ! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            throw PaymentException::invalidFile();
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw PaymentException::fileTooLarge();
        }
    }

    /** Catatan audit: status pemesanan tidak berubah (from = to), hanya note yang menjelaskan kejadiannya. */
    private function log(Booking $booking, string $actorType, ?int $actorId, string $note): void
    {
        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => $booking->status,
            'to_status' => $booking->status,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'note' => $note,
        ]);
    }
}
