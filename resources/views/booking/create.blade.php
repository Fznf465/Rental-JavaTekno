@php
    use App\Support\Money;

    // Susun grid kursi. Kalau ada 4 kolom atau lebih, beri lorong di tengah.
    $maxCol = max(1, (int) $seats->max('col'));
    $aisleAfter = $maxCol >= 4 ? intdiv($maxCol, 2) : null;

    $template = [];
    for ($c = 1; $c <= $maxCol; $c++) {
        if ($aisleAfter !== null && $c === $aisleAfter + 1) {
            $template[] = '1.5rem';
        }
        $template[] = '2.75rem';
    }

    $seatData = $seats->map(fn ($s) => $s + [
        'gridCol' => $s['col'] + ($aisleAfter !== null && $s['col'] > $aisleAfter ? 1 : 0),
    ])->values();
@endphp

<x-layouts.app title="Pesan Kursi">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <a href="{{ route('catalog.show', $schedule->vehicle_id) }}" class="text-sm font-medium text-primary-600 hover:underline">
            &larr; Kembali ke {{ $schedule->vehicle->name }}
        </a>

        <h1 class="mt-4 text-3xl font-bold">Pesan kursi bus</h1>
        <p class="mt-2 text-neutral-600">
            {{ $schedule->route->origin }} &rarr; {{ $schedule->route->destination }},
            {{ $schedule->departure_date->translatedFormat('d F Y') }}, {{ substr($schedule->departure_time, 0, 5) }}
            &middot; {{ Money::rupiah($schedule->price_per_seat) }}/kursi
        </p>

        <form method="POST" action="{{ route('booking.store') }}" class="mt-8 grid gap-8 lg:grid-cols-2"
              x-data="{
                  seats: @js($seatData),
                  selected: @js(array_map('intval', (array) old('seats', []))),
                  init() {
                    this.selected = this.selected.filter(id => this.seats.find(s => s.id === id)?.status === 'available');
                },
                  price: {{ $schedule->price_per_seat }},
                  max: {{ $maxSeats }},
                  toggle(seat) {
                      if (seat.status !== 'available') return;
                      const i = this.selected.indexOf(seat.id);
                      if (i > -1) { this.selected.splice(i, 1); }
                      else if (this.selected.length < this.max) { this.selected.push(seat.id); }
                  },
                  numbers() {
                      return this.selected.map(id => this.seats.find(s => s.id === id)?.number).join(', ');
                  },
                  get total() { return this.selected.length * this.price; },
                  rupiah(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
              }">
            @csrf
            <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">

            {{-- Peta kursi --}}
            <section>
                <h2 class="text-lg font-semibold">1. Pilih kursi</h2>
                <p class="mt-1 text-sm text-neutral-600">Maksimal {{ $maxSeats }} kursi per pemesanan.</p>

                <div class="mt-4 flex flex-wrap gap-4 text-xs text-neutral-600">
                    <span class="flex items-center gap-2"><span class="h-4 w-4 rounded border border-neutral-300 bg-white"></span>Tersedia</span>
                    <span class="flex items-center gap-2"><span class="h-4 w-4 rounded bg-primary-600"></span>Dipilih</span>
                    <span class="flex items-center gap-2"><span class="h-4 w-4 rounded bg-neutral-300"></span>Terisi</span>
                </div>

                <div class="mt-4 inline-block rounded-xl border border-neutral-200 bg-white p-4">
                    <p class="mb-3 text-center text-xs font-medium uppercase tracking-wide text-neutral-400">Depan (sopir)</p>
                    <div class="grid gap-2" style="grid-template-columns: {{ implode(' ', $template) }}">
                        <template x-for="seat in seats" :key="seat.id">
                            <button type="button" @click="toggle(seat)" :disabled="seat.status !== 'available'"
                                    :style="`grid-row: ${seat.row}; grid-column: ${seat.gridCol}`"
                                    :aria-pressed="selected.includes(seat.id)"
                                    :aria-label="`Kursi ${seat.number}`"
                                    class="h-11 rounded-lg border text-sm font-semibold"
                                    :class="seat.status !== 'available'
                                        ? 'cursor-not-allowed border-neutral-300 bg-neutral-300 text-neutral-500'
                                        : (selected.includes(seat.id)
                                            ? 'border-primary-600 bg-primary-600 text-white'
                                            : 'border-neutral-300 bg-white text-neutral-800 hover:border-primary-600')"
                                    x-text="seat.number"></button>
                        </template>
                    </div>
                </div>

                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="seats[]" :value="id">
                </template>
                @error('seats')
                    <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>
                @enderror

                <div class="mt-4 rounded-xl bg-primary-100 p-4 text-sm">
                    <p>Kursi dipilih: <strong x-text="selected.length ? numbers() : '-'"></strong></p>
                    <p class="mt-1">Total: <strong class="text-lg" x-text="rupiah(total)"></strong></p>
                </div>
            </section>

            {{-- Data pemesan --}}
            <section>
                <h2 class="text-lg font-semibold">2. Data pemesan</h2>
                <div class="mt-4 space-y-4">
                    <x-input name="name" label="Nama lengkap" autocomplete="name" />
                    <x-input name="nik" label="NIK (16 digit)" inputmode="numeric" maxlength="20"
                             hint="NIK disimpan terenkripsi dan hanya dipakai untuk data pemesanan." />
                    <x-input name="whatsapp" label="Nomor WhatsApp" type="tel" autocomplete="tel"
                             hint="Contoh: 0812 3456 7890. Dipakai untuk notifikasi dan Cek Booking." />
                    <x-input name="email" label="Email" type="email" :required="false" autocomplete="email" />
                    <x-input name="pickup_location" label="Titik jemput" placeholder="Contoh: Terminal Pulogebang" />

                    <div>
                        <label class="block text-sm font-medium text-neutral-800">Tujuan</label>
                        <p class="mt-1 rounded-lg bg-neutral-100 px-3 py-2 text-sm text-neutral-700">{{ $schedule->route->destination }}</p>
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-neutral-800">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="500"
                                  class="mt-1 block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-primary-600 focus:outline-none focus:ring-1 focus:ring-primary-600">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <button type="submit" :disabled="selected.length === 0"
                        class="mt-6 w-full rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Buat pemesanan
                </button>
                <p class="mt-2 text-center text-xs text-neutral-500">Setelah ini Anda diarahkan ke halaman pembayaran.</p>
            </section>
        </form>
    </div>
</x-layouts.app>
