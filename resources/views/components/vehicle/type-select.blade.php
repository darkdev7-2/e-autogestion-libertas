@props(['selected' => null, 'emptyLabel' => __('Tous les types'), 'types' => \App\Models\Vehicle::TYPES])

<select {{ $attributes->class(['form-select'])->merge(['name' => 'type_vehicule']) }}>
    <option value="">{{ $emptyLabel }}</option>
    @foreach ($types as $value => $label)
        <option value="{{ $value }}" @selected($selected === $value)>{{ __($label) }}</option>
    @endforeach
</select>
