@php
    $benefits = [
        [
            'icon' => 'bi-folder2-open',
            'title' => __('Vos pièces au même endroit'),
            'description' => __('Retrouvez l’assurance, la TVM et la visite technique depuis votre espace.'),
        ],
        [
            'icon' => 'bi-bell',
            'title' => __('Des rappels avant les échéances'),
            'description' => __('Identifiez les pièces qui arrivent à expiration et la date à laquelle elles doivent être renouvelées.'),
        ],
        [
            'icon' => 'bi-arrow-repeat',
            'highlight' => true,
            'title' => __('Une demande de renouvellement préremplie'),
            'description' => __('Ouvrez la demande depuis l’alerte d’une pièce expirée. Le montant est validé avant paiement.'),
        ],
        [
            'icon' => 'bi-car-front',
            'title' => __('Les échéances de chaque véhicule'),
            'description' => __('Retrouvez la fiche et les dates d’expiration de chacun de vos véhicules, pour un usage personnel ou professionnel.'),
        ],
    ];
@endphp

<section class="home-benefits" id="why-autosur" aria-labelledby="home-benefits-title">
    <div class="container home-benefits-layout">
        <div class="home-benefits-panel">
            <img
                src="{{ asset('assets/images/autosur-vehicules-cotonou.webp') }}"
                srcset="{{ asset('assets/images/autosur-vehicules-cotonou-640.webp') }} 640w, {{ asset('assets/images/autosur-vehicules-cotonou.webp') }} 1024w"
                sizes="(min-width: 1400px) 624px, (min-width: 992px) 46vw, 92vw"
                width="1024"
                height="1024"
                alt=""
                loading="lazy"
                decoding="async"
            >
            <div class="home-benefits-intro">
                <h2 id="home-benefits-title">{{ __('Pourquoi AutoSûr ?') }}</h2>
                <p>{{ __('Suivez vos démarches automobiles au Bénin, depuis l’ajout d’une pièce jusqu’à son renouvellement.') }}</p>
            </div>
        </div>

        <ul class="home-benefits-list" role="list">
            @foreach ($benefits as $benefit)
                <li class="home-benefit">
                    <span @class(['home-benefit-icon', 'home-benefit-icon--highlight' => $benefit['highlight'] ?? false]) aria-hidden="true">
                        <i class="bi {{ $benefit['icon'] }}"></i>
                    </span>
                    <div>
                        <h3>{{ $benefit['title'] }}</h3>
                        <p>{{ $benefit['description'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
