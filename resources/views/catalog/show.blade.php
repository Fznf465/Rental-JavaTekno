@php
    use App\Enums\ServiceType;
    use App\Support\Money;

    $isBus = $vehicle->type === ServiceType::Bus;
    $backType = $isBus ? 'bus' : 'mobil';
@endphp

<x-layouts.app :title="$vehicle->name">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <a href="{{ route('catalog.index', $backType) }}" class="text-sm font-medium text-primary-600 hover:underline">
            &larr; Kembali ke daftar {{ $isBus ? 'bus' : 'mobil' }}
        </a>

        <div class="mt-6 grid gap-8 lg:grid-cols-2">
            <div class="flex aspect-video items-center justify-center overflow-hidden rounded-xl bg-primary-100">
                @if ($vehicle->photo_path)
                    <img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="{{ $vehicle->name }}" class="h-full w-full object-cover">
                @else
                    <span class="text-sm text-primary-600/70">Foto belum tersedia</span>
                @endif
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-secondary-600">{{ $vehicle->category->name }}</p>
                <h1 class="mt-1 text-3xl font-bold">{{ $vehicle->name }}</h1>
                <p class="mt-3 text-neutral-600">Kapasitas {{ $vehicle->capacity }} penumpang</p>

                @if (! empty($vehicle->facilities))
                    <h2 class="mt-6 text-sm font-semibold text-neutral-900">Fasilitas</h2>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($vehicle->facilities as $facility)
                            <li class="rounded-full bg-neutral-100 px-3 py-1 text-sm text-neutral-700">{{ $facility }}</li>
                        @endforeach
                    </ul>
                @endif

                @unless ($isBus)
                    <p class="mt-8 text-3xl font-bold">
                        {{ Money::rupiah($vehicle->price_per_day) }}
                        <span class="text-base font-normal text-neutral-500">/hari</span>
                    </p>
                    <a href="{{ url('/booking/create?vehicle='.$vehicle->id) }}"
                       class="mt-4 inline-block rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700">
                        Sewa mobil ini
                    </a>
                @endunless
            </div>
        </div>

        @if ($isBus)
            <section class="mt-12">
                <h2 class="text-2xl font-bold">Jadwal keberangkatan</h2>

                @if ($schedules->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-neutral-300 p-8 text-center text-neutral-500">
                        Belum ada jadwal yang tersedia untuk bus ini.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-neutral-200 overflow-hidden rounded-xl border border-neutral-200 bg-white">
                        @foreach ($schedules as $schedule)
                            <li class="flex flex-wrap items-center justify-between gap-4 p-4">
                                <div>
                                    <p class="font-semibold">{{ $schedule->route->origin }} &rarr; {{ $schedule->route->destination }}</p>
                                    <p class="text-sm text-neutral-600">
                                        {{ $schedule->departure_date->translatedFormat('d F Y') }}, {{ substr($schedule->departure_time, 0, 5) }}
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
                                           class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">
                                            Pilih kursi
                                        </a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>
