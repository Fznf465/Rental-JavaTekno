@props(['title' => null])
@php
    $links = [
        ['label' => 'Mobil', 'href' => route('catalog.index', 'mobil'), 'active' => request()->is('layanan/mobil')],
        ['label' => 'Bus', 'href' => route('catalog.index', 'bus'), 'active' => request()->is('layanan/bus')],
        ['label' => 'Cek Booking', 'href' => url('/cek-booking'), 'active' => request()->is('cek-booking')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-neutral-50 text-neutral-900 antialiased">
    <header class="sticky top-0 z-30 print:hidden border-b border-neutral-200 bg-white/90 backdrop-blur" x-data="{ open: false }">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
            <a href="{{ route('home') }}" class="text-lg font-bold text-primary-600">{{ config('app.name') }}</a>

            <nav class="hidden items-center gap-6 text-sm font-medium md:flex" aria-label="Menu utama">
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}"
                       class="{{ $link['active'] ? 'text-primary-600' : 'text-neutral-600 hover:text-neutral-900' }}">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <button type="button" class="rounded-lg p-2 text-neutral-600 hover:bg-neutral-100 md:hidden"
                    @click="open = !open" :aria-expanded="open" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>
        </div>

        <nav class="border-t border-neutral-200 px-4 py-2 md:hidden" x-show="open" x-cloak aria-label="Menu seluler">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}"
                   class="block rounded-lg px-3 py-2 text-sm font-medium {{ $link['active'] ? 'bg-primary-100 text-primary-600' : 'text-neutral-700' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>
    </header>

    @if (session('notice'))
        <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-center text-sm text-amber-800 print:hidden" role="status">
            {{ session('notice') }}
        </div>
    @endif

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-neutral-200 bg-white print:hidden">
        <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-neutral-500">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Pemesanan tanpa daftar akun.
        </div>
    </footer>
</body>
</html>
