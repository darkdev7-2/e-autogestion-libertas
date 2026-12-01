@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-libertas-black']) }}>
    {{ $value ?? $slot }}
</label>