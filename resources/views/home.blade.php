<x-layouts.app>
    <section class="bg-primary-600 text-white">
        <div class="mx-auto max-w-6xl px-4 py-14 md:py-20">
            <h1 class="max-w-2xl text-3xl font-bold leading-tight md:text-5xl">
                Sewa mobil dan bus dengan mudah, tanpa daftar akun
            </h1>
            <p class="mt-4 max-w-xl text-primary-100">
                Pilih kendaraan, tentukan jadwal, bayar lewat transfer, dan terima konfirmasi lewat WhatsApp.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('catalog.index', 'bus') }}"
                   class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-primary-600 hover:bg-primary-100">
                    Pesan Bus
                </a>
                <a href="{{ route('catalog.index', 'mobil') }}"
                   class="rounded-lg border border-white/60 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">
                    Sewa Mobil
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="mb-6 flex items-end justify-between">
            <h2 class="text-2xl font-bold">Bus</h2>
            <a href="{{ route('catalog.index', 'bus') }}" class="text-sm font-medium text-primary-600 hover:underline">Lihat semua</a>
        </div>
        @if ($buses->isEmpty())
            <p class="rounded-xl border border-dashed border-neutral-300 p-8 text-center text-neutral-500">Belum ada bus yang tersedia.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($buses as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
        @endif
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-12">
        <div class="mb-6 flex items-end justify-between">
            <h2 class="text-2xl font-bold">Mobil</h2>
            <a href="{{ route('catalog.index', 'mobil') }}" class="text-sm font-medium text-primary-600 hover:underline">Lihat semua</a>
        </div>
        @if ($cars->isEmpty())
            <p class="rounded-xl border border-dashed border-neutral-300 p-8 text-center text-neutral-500">Belum ada mobil yang tersedia.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cars as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
        @endif
    </section>

    <section class="border-t border-neutral-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="mb-8 text-2xl font-bold">Cara memesan</h2>
            <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
                @foreach (['Pilih kendaraan dan jadwal', 'Isi data pemesan', 'Bayar lewat transfer', 'Tunggu konfirmasi lewat WhatsApp', 'Terima tiket digital'] as $i => $step)
                    <li class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-bold text-primary-600">{{ $i + 1 }}</span>
                        <span class="text-sm text-neutral-700">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
</x-layouts.app>
