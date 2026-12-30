@php
    use App\Support\Money;
@endphp

<x-layouts.app :title="'Sewa '.$vehicle->name">
    <div class="mx-auto max-w-5xl px-4 py-10">
        <a href="{{ route('catalog.show', $vehicle->id) }}" class="text-sm font-medium text-primary-600 hover:underline">
            &larr; Kembali ke {{ $vehicle->name }}
        </a>

        <h1 class="mt-4 text-3xl font-bold">Sewa {{ $vehicle->name }}</h1>
        <p class="mt-2 text-neutral-600">
            {{ $vehicle->category->name }} &middot; kapasitas {{ $vehicle->capacity }} penumpang &middot;
            {{ Money::rupiah($vehicle->price_per_day) }}/hari
        </p>

        @if ($booked->isNotEmpty())
            <div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                <p class="font-semibold">Tanggal yang sudah terisi:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($booked as $range)
                        <li>
                            {{ $range->start_date->translatedFormat('d M Y') }}
                            @if (! $range->start_date->isSameDay($range->end_date))
                                &ndash; {{ $range->end_date->translatedFormat('d M Y') }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('booking.store.car') }}" class="mt-8 grid gap-8 lg:grid-cols-2"
              x-data="{
                  start: @js(old('start_date', '')),
                  end: @js(old('end_date', '')),
                  price: {{ $vehicle->price_per_day }},
                  get days() {
                      if (!this.start || !this.end) return 0;
                      const d = Math.round((new Date(this.end) - new Date(this.start)) / 86400000) + 1;
                      return d > 0 ? d : 0;
                  },
                  get total() { return this.days * this.price; },
                  rupiah(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
              }">
            @csrf
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">

            <section>
                <h2 class="text-lg font-semibold">1. Jadwal dan perjalanan</h2>
                <div class="mt-4 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input name="start_date" label="Tanggal mulai" type="date" min="{{ today()->toDateString() }}" x-model="start" />
                        <x-input name="end_date" label="Tanggal selesai" type="date" min="{{ today()->toDateString() }}" x-model="end"
                                 hint="Tanggal selesai ikut dihitung sebagai hari sewa." />
                    </div>
                    <x-input name="pickup_time" label="Jam penjemputan" type="time" :required="false" />
                    <x-input name="pickup_location" label="Lokasi penjemputan" placeholder="Contoh: Bandara Soekarno-Hatta" />
                    <x-input name="destination" label="Tujuan" placeholder="Contoh: Yogyakarta" />
                    <x-input name="passenger_count" label="Jumlah penumpang" type="number" min="1" max="{{ $vehicle->capacity }}"
                             hint="Maksimal {{ $vehicle->capacity }} orang." />
                </div>

                <div class="mt-6 rounded-xl bg-primary-100 p-4 text-sm">
                    <p>Lama sewa: <strong x-text="days ? days + ' hari' : '-'"></strong></p>
                    <p class="mt-1">Total: <strong class="text-lg" x-text="rupiah(total)"></strong></p>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-semibold">2. Data pemesan</h2>
                <div class="mt-4 space-y-4">
                    <x-input name="name" label="Nama lengkap" autocomplete="name" />
                    <x-input name="nik" label="NIK (16 digit)" inputmode="numeric" maxlength="20"
                             hint="NIK disimpan terenkripsi dan hanya dipakai untuk data pemesanan." />
                    <x-input name="whatsapp" label="Nomor WhatsApp" type="tel" autocomplete="tel"
                             hint="Contoh: 0812 3456 7890. Dipakai untuk notifikasi dan Cek Booking." />
                    <x-input name="email" label="Email" type="email" :required="false" autocomplete="email" />

                    <div>
                        <label for="notes" class="block text-sm font-medium text-neutral-800">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="500"
                                  class="mt-1 block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-primary-600 focus:outline-none focus:ring-1 focus:ring-primary-600">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <button type="submit" :disabled="days === 0"
                        class="mt-6 w-full rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Buat pemesanan
                </button>
                <p class="mt-2 text-center text-xs text-neutral-500">Setelah ini Anda diarahkan ke halaman pembayaran.</p>
            </section>
        </form>
    </div>
</x-layouts.app>
