@php
    use App\Enums\ServiceType;
    use App\Support\Money;

    $label = $type === ServiceType::Bus ? 'Bus' : 'Mobil';
    $isBus = $type === ServiceType::Bus;
@endphp

<x-layouts.app :title="'Layanan '.$label">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="text-3xl font-bold">Layanan {{ $label }}</h1>
        <p class="mt-2 text-neutral-600">
            @if ($isBus)
                Pilih rute dan tanggal keberangkatan, lalu tentukan jadwal dan nomor kursi Anda.
            @else
                Pilih mobil, lalu tentukan tanggal dan lokasi penjemputan.
            @endif
        </p>

        @if ($isBus)
            <form method="GET" action="{{ route('catalog.index', 'bus') }}"
                  class="mt-6 grid gap-4 rounded-xl border border-neutral-200 bg-white p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="rute" class="block text-sm font-medium">Rute</label>
                    <select id="rute" name="rute" class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2">
                        <option value="">Semua rute</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route->id }}" @selected($routeId === $route->id)>{{ $route->origin }} &rarr; {{ $route->destination }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal" class="block text-sm font-medium">Tanggal berangkat</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ $date }}" min="{{ today()->toDateString() }}"
                           class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2">
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="rounded-lg bg-primary-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-700">Cari jadwal</button>
                    @if ($searched)
                        <a href="{{ route('catalog.index', 'bus') }}" class="rounded-lg border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-100">Reset</a>
                    @endif
                </div>
            </form>
        @endif

        @if ($isBus && $searched)
            <h2 class="mt-8 text-xl font-semibold">Jadwal tersedia</h2>

            @if ($schedules->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-neutral-300 p-10 text-center text-neutral-500">
                    Tidak ada jadwal yang cocok. Coba ubah rute atau tanggal.
                </p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($schedules as $schedule)
                        <li class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-4">
                            <div>
                                <p class="font-semibold">{{ $schedule->route->origin }} &rarr; {{ $schedule->route->destination }}</p>
                                <p class="text-sm text-neutral-600">
                                    {{ $schedule->departure_date->translatedFormat('l, d F Y') }}, {{ substr($schedule->departure_time, 0, 5) }}
                                    &middot; {{ $schedule->vehicle->name }}
                                </p>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="text-right">
                                    <p class="font-bold">{{ Money::rupiah($schedule->price_per_seat) }} <span class="text-sm font-normal text-neutral-500">/kursi</span></p>
                                    <p class="text-sm {{ $schedule->seats_left > 0 ? 'text-neutral-600' : 'text-red-600' }}">
                                        {{ $schedule->seats_left > 0 ? $schedule->seats_left.' kursi tersisa' : 'Kursi penuh' }}
                                    </p>
                                </div>
                                @if ($schedule->seats_left > 0)
                                    <a href="{{ url('/booking/create?schedule='.$schedule->id) }}"
                                       class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-700">Pilih kursi</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        @else
            @if ($isBus)
                <h2 class="mt-8 text-xl font-semibold">Armada kami</h2>
            @endif

            @if ($vehicles->isEmpty())
                <p class="mt-8 rounded-xl border border-dashed border-neutral-300 p-10 text-center text-neutral-500">
                    Belum ada {{ strtolower($label) }} yang tersedia saat ini.
                </p>
            @else
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($vehicles as $vehicle)
                        <x-vehicle-card :vehicle="$vehicle" />
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
