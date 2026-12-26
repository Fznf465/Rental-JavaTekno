@php
    use App\Enums\ServiceType;

    $label = $type === ServiceType::Bus ? 'Bus' : 'Mobil';
@endphp

<x-layouts.app :title="'Layanan '.$label">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="text-3xl font-bold">Layanan {{ $label }}</h1>
        <p class="mt-2 text-neutral-600">
            @if ($type === ServiceType::Bus)
                Pilih bus, lalu tentukan jadwal dan nomor kursi Anda.
            @else
                Pilih mobil, lalu tentukan tanggal dan lokasi penjemputan.
            @endif
        </p>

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
    </div>
</x-layouts.app>
