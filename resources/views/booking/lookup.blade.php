<x-layouts.app title="Cek Booking">
    <div class="mx-auto max-w-md px-4 py-10">
        <h1 class="text-3xl font-bold">Cek booking</h1>
        <p class="mt-2 text-neutral-600">Masukkan kode booking dan nomor WhatsApp yang Anda pakai saat memesan.</p>

        <form method="POST" action="{{ route('booking.lookup.submit') }}" class="mt-6 space-y-4 rounded-xl border border-neutral-200 bg-white p-6">
            @csrf
            <x-input name="booking_code" label="Kode booking" placeholder="RENT-20261226-0001" autocomplete="off" />
            <x-input name="whatsapp" label="Nomor WhatsApp" type="tel" placeholder="0812 3456 7890" />
            <button type="submit" class="w-full rounded-lg bg-primary-600 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-700">
                Cek
            </button>
        </form>
    </div>
</x-layouts.app>
