@props(['vehicle'])
@php
    use App\Enums\ServiceType;
    use App\Support\Money;

    $isBus = $vehicle->type === ServiceType::Bus;
    $facilities = array_slice($vehicle->facilities ?? [], 0, 3);
@endphp

<a href="{{ route('catalog.show', $vehicle) }}"
   class="group flex flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white transition hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600">
    <div class="flex aspect-video items-center justify-center bg-primary-100">
        @if ($vehicle->photo_path)
            <img src="{{ asset('storage/'.$vehicle->photo_path) }}" alt="{{ $vehicle->name }}"
                 loading="lazy" class="h-full w-full object-cover">
        @else
            <svg class="h-12 w-12 text-primary-600/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.16-5.16a2.25 2.25 0 0 1 3.18 0l5.16 5.16m-1.5-1.5 1.41-1.41a2.25 2.25 0 0 1 3.18 0l2.41 2.41M3.75 21h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v13.5A1.5 1.5 0 0 0 3.75 21Z" />
            </svg>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-secondary-600">{{ $vehicle->category->name }}</p>
            <h3 class="text-lg font-semibold group-hover:text-primary-600">{{ $vehicle->name }}</h3>
        </div>

        <p class="text-sm text-neutral-600">Kapasitas {{ $vehicle->capacity }} penumpang</p>

        @if ($facilities)
            <ul class="flex flex-wrap gap-1.5">
                @foreach ($facilities as $facility)
                    <li class="rounded-full bg-neutral-100 px-2.5 py-0.5 text-xs text-neutral-700">{{ $facility }}</li>
                @endforeach
            </ul>
        @endif

        <p class="mt-auto pt-2 text-lg font-bold text-neutral-900">
            @if ($isBus)
                @if ($vehicle->min_seat_price)
                    <span class="text-sm font-normal text-neutral-500">Mulai</span> {{ Money::rupiah($vehicle->min_seat_price) }}
                    <span class="text-sm font-normal text-neutral-500">/kursi</span>
                @else
                    <span class="text-sm font-normal text-neutral-500">Belum ada jadwal</span>
                @endif
            @else
                {{ Money::rupiah($vehicle->price_per_day) }} <span class="text-sm font-normal text-neutral-500">/hari</span>
            @endif
        </p>
    </div>
</a>
