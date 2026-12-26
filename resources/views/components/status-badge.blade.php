@props(['label', 'color' => 'warning'])
@php
    $classes = match ($color) {
        'success' => 'bg-green-100 text-green-800',
        'danger' => 'bg-red-100 text-red-800',
        'info' => 'bg-blue-100 text-blue-800',
        default => 'bg-amber-100 text-amber-800',
    };
@endphp
<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $classes }}">{{ $label }}</span>
