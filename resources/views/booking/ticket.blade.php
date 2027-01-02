@php
    use App\Support\Money;

    $seatNumbers = $booking->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->implode(', ');
    $isBus = $booking->schedule !== null;
@endphp

<x-layouts.app :title="'Tiket '.$booking->booking_code">
    <div class="mx-auto max-w-2xl px-4 py-10 print:max-w-none print:p-0">
        <article class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm print:rounded-none print:shadow-none [print-color-adjust:exact] [-webkit-print-color-adjust:exact]">
            {{-- Kepala tiket --}}
            <header class="flex items-start justify-between gap-4 bg-primary-600 px-6 py-5 text-white sm:px-8">
                <div>
                    <p class="text-xs font-medium uppercase tracking-widest text-white/70">{{ config('app.name') }}</p>
                    <h1 class="mt-1 text-2xl font-bold">E-Tiket {{ $isBus ? 'Bus' : 'Sewa Mobil' }}</h1>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary-700">{{ $booking->status->label() }}</span>
            </header>

            {{-- Rute / tanggal --}}
            <div class="px-6 pt-6 sm:px-8">
                @if ($isBus)
                    <div class="flex items-center gap-3 text-xl font-bold sm:text-2xl">
                        <span>{{ $booking->schedule->route->origin }}</span>
                        <span class="text-primary-600" aria-hidden="true">&rarr;</span>
                        <span>{{ $booking->schedule->route->destination }}</span>
                    </div>
                    <p class="mt-1 text-neutral-600">
                        {{ $booking->start_date->translatedFormat('l, d F Y') }} &middot; pukul {{ substr($booking->pickup_time, 0, 5) }}
                    </p>
                @else
                    <p class="text-xl font-bold sm:text-2xl">{{ $booking->vehicle->name }}</p>
                    <p class="mt-1 text-neutral-600">
                        {{ $booking->start_date->translatedFormat('d F Y') }} &ndash; {{ $booking->end_date->translatedFormat('d F Y') }}
                    </p>
                @endif

                <div class="mt-5 rounded-xl bg-primary-100 px-4 py-3 [print-color-adjust:exact]">
                    <p class="text-xs font-medium uppercase tracking-wide text-primary-700">Kode booking</p>
                    <p class="mt-0.5 break-all font-mono text-2xl font-bold tracking-wide text-neutral-900">{{ $booking->booking_code }}</p>
                </div>
            </div>

            {{-- Garis sobekan --}}
            <div class="relative my-6 print:my-4" aria-hidden="true">
                <div class="border-t-2 border-dashed border-neutral-300"></div>
                <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-neutral-50 ring-1 ring-neutral-200 print:hidden"></span>
                <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-neutral-50 ring-1 ring-neutral-200 print:hidden"></span>
            </div>

            {{-- Rincian --}}
            <dl class="grid gap-x-8 gap-y-4 px-6 pb-2 text-sm sm:grid-cols-2 sm:px-8">
                <div><dt class="text-neutral-500">Nama pemesan</dt><dd class="mt-0.5 font-semibold">{{ $booking->customer->name }}</dd></div>
                <div><dt class="text-neutral-500">NIK</dt><dd class="mt-0.5 font-semibold">{{ $booking->customer->maskedNik() }}</dd></div>
                <div><dt class="text-neutral-500">WhatsApp</dt><dd class="mt-0.5 font-semibold">{{ $booking->customer->whatsapp }}</dd></div>
                <div><dt class="text-neutral-500">Kendaraan</dt><dd class="mt-0.5 font-semibold">{{ $booking->vehicle->name }}</dd></div>
                @if ($isBus)
                    <div><dt class="text-neutral-500">Nomor kursi</dt><dd class="mt-0.5 text-lg font-bold">{{ $seatNumbers }}</dd></div>
                @endif
                <div><dt class="text-neutral-500">Titik jemput</dt><dd class="mt-0.5 font-semibold">{{ $booking->pickup_location }}</dd></div>
                <div><dt class="text-neutral-500">Tujuan</dt><dd class="mt-0.5 font-semibold">{{ $booking->destination }}</dd></div>
            </dl>

            {{-- Rincian pembayaran (invoice) --}}
            @php($payment = $booking->payment)
            <section class="mx-6 mt-6 rounded-xl border border-neutral-200 p-4 text-sm sm:mx-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">Rincian pembayaran</h2>
                    <span class="font-mono text-xs text-neutral-500">INV-{{ $booking->booking_code }}</span>
                </div>
                <dl class="mt-3 grid gap-x-8 gap-y-2 sm:grid-cols-2">
                    <div><dt class="text-neutral-500">Metode</dt><dd class="font-medium">{{ $payment->method === 'midtrans' ? 'Online (Midtrans)' : 'Transfer manual' }}</dd></div>
                    <div><dt class="text-neutral-500">Status</dt><dd class="font-medium">{{ $payment->status->label() }}</dd></div>
                    <div><dt class="text-neutral-500">Tanggal pemesanan</dt><dd class="font-medium">{{ $booking->created_at->translatedFormat('d F Y, H:i') }}</dd></div>
                    <div><dt class="text-neutral-500">Dibayar pada</dt><dd class="font-medium">{{ $payment->paid_at?->translatedFormat('d F Y, H:i') ?? '-' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-neutral-500">Nominal</dt><dd class="font-medium">{{ Money::rupiah($payment->amount) }}</dd></div>
                </dl>
            </section>

            {{-- Total --}}
            <footer class="mt-6 flex items-center justify-between gap-4 border-t border-neutral-200 bg-neutral-50 px-6 py-4 sm:px-8 [print-color-adjust:exact]">
                <span class="text-sm text-neutral-600">Total dibayar ({{ $booking->payment->status->label() }})</span>
                <strong class="text-2xl">{{ Money::rupiah($booking->total_price) }}</strong>
            </footer>
        </article>

        <p class="mt-4 text-center text-xs text-neutral-500">
            Tunjukkan tiket ini beserta kartu identitas saat keberangkatan.
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3 print:hidden">
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700">Cetak tiket</button>
            <a href="{{ route('booking.pay', $booking->booking_code) }}"
               class="rounded-lg border border-neutral-300 px-6 py-3 text-sm font-semibold text-neutral-700 hover:bg-neutral-100">Kembali</a>
        </div>
    </div>
</x-layouts.app>
