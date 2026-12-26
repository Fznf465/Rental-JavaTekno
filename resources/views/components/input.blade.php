@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => true])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-neutral-800">
        {{ $label }}@if ($required)<span class="text-red-600"> *</span>@endif
    </label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}"
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-primary-600 focus:outline-none focus:ring-1 focus:ring-primary-600']) }}>
    @if ($hint)
        <p class="mt-1 text-xs text-neutral-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
