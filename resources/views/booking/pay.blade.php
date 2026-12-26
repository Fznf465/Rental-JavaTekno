@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;
    use App\Support\Money;

    $expired = $booking->expires_at !== null && $booking->expires_at->isPast();
    $canUpload = $booking->status === BookingStatus::Pending
        && ! $expired
        && in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true);
    $seatNumbers = $booking->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->implode(', ');
@endphp

<x-layouts.app :title="'Pembayaran '.$booking->booking_code">
    <div class="mx-auto max-w-3xl px-4 py-10">
        @if (session('status'))
            <div class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('status') }}</div>
        @endif

        <p class="text-sm text-neutral-500">Kode booking</p>
        <h1 class="text-3xl font-bold tracking-tight">{{ $booking->booking_code }}</h1>
        <div class="mt-3 flex flex-wrap gap-2">
            <x-status-badge :label="'Pemesanan: '.$booking->status->label()" :color="$booking->status->color()" />
            <x-status-badge :label="'Pembayaran: '.$payment->status->label()" :color="$payment->status->color()" />
        </div>
        <p class="mt-3 text-sm text-neutral-600">Simpan kode ini. Anda butuh kode dan nomor WhatsApp untuk Cek Booking.</p>

        <section class="mt-8 rounded-xl border border-neutral-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Ringkasan pemesanan</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-neutral-500">Pemesan</dt><dd class="font-medium">{{ $booking->customer->name }}</dd></div>
                <div><dt class="text-neutral-500">Kendaraan</dt><dd class="font-medium">{{ $booking->vehicle->name }}</dd></div>
                @if ($booking->schedule)
                    <div><dt class="text-neutral-500">Rute</dt><dd class="font-medium">{{ $booking->schedule->route->origin }} &rarr; {{ $booking->schedule->route->destination }}</dd></div>
                    <div><dt class="text-neutral-500">Berangkat</dt><dd class="font-medium">{{ $booking->start_date->translatedFormat('d F Y') }}, {{ substr($booking->pickup_time, 0, 5) }}</dd></div>
                    <div><dt class="text-neutral-500">Kursi</dt><dd class="font-medium">{{ $seatNumbers }}</dd></div>
                @else
                    <div><dt class="text-neutral-500">Tanggal</dt><dd class="font-medium">{{ $booking->start_date->translatedFormat('d F Y') }} &ndash; {{ $booking->end_date->translatedFormat('d F Y') }}</dd></div>
                @endif
                <div><dt class="text-neutral-500">Titik jemput</dt><dd class="font-medium">{{ $booking->pickup_location }}</dd></div>
                <div><dt class="text-neutral-500">Tujuan</dt><dd class="font-medium">{{ $booking->destination }}</dd></div>
            </dl>
            <p class="mt-5 border-t border-neutral-200 pt-4 text-lg">
                Total bayar: <strong class="text-2xl">{{ Money::rupiah($booking->total_price) }}</strong>
            </p>
        </section>

        <section class="mt-6 rounded-xl border border-neutral-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Pembayaran</h2>

            @if ($payment->status === PaymentStatus::Paid)
                <p class="mt-3 text-sm text-green-700">Pembayaran Anda sudah diverifikasi. Terima kasih.</p>
            @elseif ($booking->status !== BookingStatus::Pending)
                <p class="mt-3 text-sm text-neutral-600">Pemesanan ini berstatus {{ $booking->status->label() }}, sehingga tidak menerima pembayaran.</p>
            @elseif ($expired && $payment->status !== PaymentStatus::WaitingVerification)
                <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">Batas waktu pembayaran sudah lewat. Silakan buat pemesanan baru.</p>
            @else
                <div class="mt-4 rounded-lg bg-primary-100 p-4 text-sm">
                    <p>Transfer tepat <strong>{{ Money::rupiah($booking->total_price) }}</strong> ke:</p>
                    <p class="mt-2 text-lg font-bold">{{ config('payment.bank_name') }} &middot; {{ config('payment.account_number') }}</p>
                    <p>a.n. {{ config('payment.account_name') }}</p>
                </div>
                @if ($booking->expires_at)
                    <p class="mt-3 text-sm text-neutral-600">Bayar sebelum <strong>{{ $booking->expires_at->translatedFormat('d F Y, H:i') }}</strong>, kalau tidak pemesanan dibatalkan otomatis.</p>
                @endif
            @endif

            @if ($payment->status === PaymentStatus::WaitingVerification)
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Bukti sudah diterima dan sedang diperiksa admin.</p>
            @endif

            @if ($payment->status === PaymentStatus::Rejected && $payment->reject_reason)
                <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">Bukti ditolak: {{ $payment->reject_reason }}. Silakan unggah ulang.</p>
            @endif

            @if ($canUpload)
                <form method="POST" action="{{ route('booking.proof', $booking->booking_code) }}" enctype="multipart/form-data" class="mt-6">
                    @csrf
                    <label for="proof" class="block text-sm font-medium">Unggah bukti transfer</label>
                    <input id="proof" name="proof" type="file" accept="image/png,image/jpeg,image/webp" required
                           class="mt-2 block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-primary-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary-700">
                    <p class="mt-1 text-xs text-neutral-500">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                    @error('proof')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-4 rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700">
                        Kirim bukti
                    </button>
                </form>
            @endif
        </section>
        @php
            $hasTicket = in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Ongoing, BookingStatus::Completed], true);
            $canCancel = $booking->status === BookingStatus::Pending
                && in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Rejected], true);
        @endphp

        @if ($hasTicket)
            <a href="{{ route('booking.ticket', $booking->booking_code) }}"
               class="mt-6 inline-block rounded-lg bg-secondary-600 px-6 py-3 text-sm font-semibold text-white hover:opacity-90">
                Lihat e-tiket
            </a>
        @endif

        @if ($canCancel)
            <form method="POST" action="{{ route('booking.cancel', $booking->booking_code) }}" class="mt-6"
                  onsubmit="return confirm('Batalkan pemesanan ini? Kursi akan dilepas.')">
                @csrf
                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Batalkan pemesanan</button>
                @error('cancel')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </form>
        @endif
    </div>
</x-layouts.app>
