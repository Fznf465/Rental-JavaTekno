@php
    use App\Support\Money;

    $seatNumbers = $booking->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->implode(', ');
@endphp

<x-layouts.app :title="'Tiket '.$booking->booking_code">
    <div class="mx-auto max-w-2xl px-4 py-10">
        <div class="rounded-xl border-2 border-dashed border-neutral-300 bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-neutral-500">{{ config('app.name') }}</p>
                    <h1 class="text-2xl font-bold">E-Tiket</h1>
                </div>
                <x-status-badge :label="$booking->status->label()" :color="$booking->status->color()" />
            </div>

            <p class="mt-6 text-sm text-neutral-500">Kode booking</p>
            <p class="text-3xl font-bold tracking-tight">{{ $booking->booking_code }}</p>

            <dl class="mt-6 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-neutral-500">Pemesan</dt><dd class="font-medium">{{ $booking->customer->name }}</dd></div>
                <div><dt class="text-neutral-500">NIK</dt><dd class="font-medium">{{ $booking->customer->maskedNik() }}</dd></div>
                <div><dt class="text-neutral-500">WhatsApp</dt><dd class="font-medium">{{ $booking->customer->whatsapp }}</dd></div>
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

            <p class="mt-6 border-t border-neutral-200 pt-4">
                Total dibayar: <strong class="text-xl">{{ Money::rupiah($booking->total_price) }}</strong>
                <span class="text-sm text-neutral-500">({{ $booking->payment->status->label() }})</span>
            </p>
        </div>

        <div class="mt-6 flex flex-wrap gap-3 print:hidden">
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700">Cetak tiket</button>
            <a href="{{ route('booking.pay', $booking->booking_code) }}"
               class="rounded-lg border border-neutral-300 px-6 py-3 text-sm font-semibold text-neutral-700 hover:bg-neutral-100">Kembali</a>
        </div>
    </div>
</x-layouts.app>
