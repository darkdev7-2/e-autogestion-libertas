@props(['date', 'format' => 'd M Y', 'human' => false])

@php
    $d = \Carbon\Carbon::parse($date);
    // Set locale to ensure French format if app locale is FR
    $d->locale(app()->getLocale());
@endphp

<span {{ $attributes->merge(['class' => 'text-sm']) }} title="{{ $d->format('d/m/Y H:i') }}">
    @if($human)
        {{ $d->diffForHumans() }}
    @else
        {{ $d->translatedFormat($format) }}
    @endif
</span>