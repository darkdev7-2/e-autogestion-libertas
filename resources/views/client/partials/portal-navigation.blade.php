@php
    $items = collect($clientNavigation['sections'])->pluck('items')->collapse()->keyBy('route');
    $labels = [
        'client.dashboard' => __('client_portal.overview'),
        'vehicles.index' => __('Mes véhicules'),
        'documents.index' => __('Mes documents'),
        'client.reminders.index' => __('Mes rappels'),
        'client.requests.index' => __('Mes prestations'),
        'client.payments.index' => __('Mes Paiements'),
        'tickets.index' => __('Support Client'),
    ];
    $more = $items->except(array_keys($labels));
@endphp

<nav id="client-portal-navigation" class="collapse client-portal-navigation" aria-label="{{ __('client_portal.entry') }}">
    <div class="container">
        <ul class="client-portal-links">
            @foreach ($labels as $route => $label)
                <li>
                    <a href="{{ route($route) }}" @if ($items[$route]['active']) aria-current="page" @endif>{{ $label }}</a>
                </li>
            @endforeach
            <li class="dropdown">
                <button type="button" class="dropdown-toggle @if ($more->contains('active', true)) active @endif" data-bs-toggle="dropdown" aria-expanded="false">
                    {{ __('client_portal.more') }}
                </button>
                <ul class="dropdown-menu">
                    @foreach ($more as $item)
                        <li>
                            <a class="dropdown-item" href="{{ route($item['route']) }}" @if ($item['active']) aria-current="page" @endif>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </li>
        </ul>
    </div>
</nav>
