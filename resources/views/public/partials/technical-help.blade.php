@php
    $options = [
        [
            'icon' => 'bi-car-front',
            'title' => __('Je dépose le véhicule'),
            'description' => __('Présentez votre véhicule au lieu convenu une fois le créneau confirmé.'),
        ],
        [
            'icon' => 'bi-geo-alt',
            'title' => __('Je demande la récupération'),
            'description' => __('Indiquez l’adresse. L’équipe confirme si elle peut y récupérer le véhicule.'),
        ],
        [
            'icon' => 'bi-telephone',
            'title' => __('Je veux d’abord être rappelé'),
            'description' => __('Échangez avec l’équipe avant de choisir le mode de prise en charge.'),
        ],
    ];
@endphp

<section class="home-visit" id="technical-help" aria-labelledby="home-visit-title">
    <div class="container">
        <div class="home-visit-panel">
            <div class="home-visit-copy">
                <p class="home-visit-label">{{ __('Besoin ponctuel') }}</p>
                <h2 id="home-visit-title">{{ __('Une visite technique à organiser ?') }}</h2>
                <p class="home-visit-intro">{{ __('Proposez un créneau et un mode de prise en charge sans créer de compte. Notre équipe vous rappelle pour les confirmer.') }}</p>

                <div class="home-visit-actions">
                    <a href="{{ route('public.technical-visit') }}" class="home-visit-action home-visit-action--primary">
                        {{ __('Demander de l’aide') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('public.contact') }}" class="home-visit-action home-visit-action--secondary">
                        {{ __('Parler à l’équipe') }}
                    </a>
                </div>
            </div>
        </div>

        <ul class="home-visit-options" role="list">
            @foreach ($options as $option)
                <li class="home-visit-option">
                    <span class="home-visit-icon" aria-hidden="true"><i class="bi {{ $option['icon'] }}"></i></span>
                    <div>
                        <h3>{{ $option['title'] }}</h3>
                        <p>{{ $option['description'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
