@extends('layouts.public')

@section('title', __('Gestion simplifiée des véhicules au Bénin'))
@section('meta_description', __('Autosûr — la plateforme de référence pour gérer vos documents automobiles, assurances et échéances au Bénin. Rappels automatiques, coffre-fort numérique et paiements en ligne.'))

@section('content')
@php
    $primaryCtaHref  = auth()->check() ? route('dashboard') : route('client.register');
    $primaryCtaLabel = auth()->check() ? __('Accéder à mon espace') : __('Créer mon espace');
@endphp

{{-- HERO --}}
<section class="ud-hero" id="home">
  <div class="container">
    <div class="row align-items-center g-5">

      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".1s">
        <div class="ud-hero-content">
          <span class="public-kicker mb-4">{{ __('Plateforme de conformité automobile') }}</span>
          <h1 class="ud-hero-title">
            {{ __('Vos véhicules,') }}<br>
            <span>{{ __('toujours en règle.') }}</span>
          </h1>
          <p class="ud-hero-desc public-lead">
            {{ __("Assurance, visite technique, TVM : Autosûr rassemble vos documents, calcule les échéances à risque et vous guide vers la prochaine action utile avant qu'un oubli ne devienne un problème.") }}
          </p>
          <div class="public-pill-row my-4">
            <span class="public-pill"><i class="lni lni-shield"></i>{{ __('Assurance') }}</span>
            <span class="public-pill"><i class="lni lni-car-alt"></i>{{ __('Visite technique') }}</span>
            <span class="public-pill"><i class="lni lni-wallet"></i>{{ __('TVM & paiements') }}</span>
          </div>
          <ul class="ud-hero-buttons">
            <li><a href="{{ $primaryCtaHref }}" class="ud-main-btn ud-white-btn">{{ $primaryCtaLabel }}</a></li>
            <li><a href="#how-it-works" class="ud-main-btn ud-link-btn">{{ __('Comment ça marche ?') }} <i class="lni lni-arrow-right"></i></a></li>
          </ul>
          <ul class="public-proof-list mt-4">
            <li>
              <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
              <span>{{ __('Une seule timeline pour voir les documents valides, ceux qui approchent et ceux qui exigent une action immédiate.') }}</span>
            </li>
            <li>
              <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
              <span>{{ __('Un coffre-fort numérique pour retrouver vos pièces sans passer entre WhatsApp, emails et classeurs.') }}</span>
            </li>
            <li>
              <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
              <span>{{ __('Des rappels envoyés au bon moment, sur les canaux disponibles, pour les particuliers comme pour les flottes.') }}</span>
            </li>
          </ul>
        </div>

        <div class="public-metric-strip mt-4">
          <div class="public-metric-card">
            <span class="public-metric-label">{{ __('Véhicules gérés') }}</span>
            <span class="public-metric-value"><span class="ud-counter" data-target="500" data-suffix="+">0</span></span>
            <span class="public-metric-note">{{ __('Suivis dans un tableau de bord unique') }}</span>
          </div>
          <div class="public-metric-card">
            <span class="public-metric-label">{{ __('Clients satisfaits') }}</span>
            <span class="public-metric-value"><span class="ud-counter" data-target="98" data-suffix="%">0</span></span>
            <span class="public-metric-note">{{ __('Des rappels qui arrivent avant la pénalité') }}</span>
          </div>
          <div class="public-metric-card">
            <span class="public-metric-label">{{ __('Accès en ligne') }}</span>
            <span class="public-metric-value">24/7</span>
            <span class="public-metric-note">{{ __('Pour retrouver un document depuis le bureau ou la route') }}</span>
          </div>
        </div>
      </div>

      <div class="col-lg-6 wow fadeInUp" data-wow-delay=".3s">
        <div class="ud-hero-image public-hero-stack">
          <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="bg-dark px-3 py-2 d-flex align-items-center gap-2" style="border-bottom:1px solid rgba(255,255,255,.05);">
              <span class="rounded-circle bg-danger" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-warning" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="rounded-circle bg-success" style="width:10px;height:10px;display:inline-block;"></span>
              <span class="text-secondary small ms-2">myautosur.bj/dashboard</span>
            </div>
            <div class="bg-light p-4">
              <div class="row g-3 mb-4">
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white" style="background:#1d4ed8;">
                    <div class="small fw-semibold opacity-75">{{ __('Véhicules') }}</div>
                    <div class="fs-3 fw-bold">12</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white" style="background:#0B7A4B;">
                    <div class="small fw-semibold opacity-75">{{ __('Documents') }}</div>
                    <div class="fs-3 fw-bold">47</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="rounded-3 p-3 text-white bg-warning">
                    <div class="small fw-semibold opacity-75">{{ __('Rappels') }}</div>
                    <div class="fs-3 fw-bold">3</div>
                  </div>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                <span class="text-uppercase text-muted small fw-bold" style="letter-spacing:.06em;">{{ __('Prochaines échéances') }}</span>
                <span class="small text-primary fw-semibold">{{ __('Voir tout') }}</span>
              </div>
              <div class="d-flex flex-column gap-2">
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm border border-danger border-opacity-10">
                  <div>
                    <div class="fw-semibold small">{{ __('Assurance · Toyota Corolla') }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ __('Expire dans 7 jours') }}</div>
                  </div>
                  <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill">{{ __('Urgent') }}</span>
                </div>
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm border border-warning border-opacity-10">
                  <div>
                    <div class="fw-semibold small">{{ __('Visite technique · Honda CR-V') }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ __('Expire dans 28 jours') }}</div>
                  </div>
                  <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill">{{ __('Bientôt') }}</span>
                </div>
                <div class="bg-white rounded-3 p-3 d-flex justify-content-between align-items-center shadow-sm opacity-60">
                  <div>
                    <div class="fw-semibold small">{{ __('TVM · Renault Logan') }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ __('Valide — expire déc. 2026') }}</div>
                  </div>
                  <span class="badge bg-success bg-opacity-10 text-success rounded-pill">OK</span>
                </div>
              </div>
            </div>
          </div>
          <div class="public-floating-note">
            <strong>{{ __('3 urgences à traiter cette semaine') }}</strong>
            <small>{{ __('La bonne promesse produit : voir tout de suite ce qui demande une action, sans fouiller plusieurs pages ni plusieurs canaux.') }}</small>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>


{{-- FEATURES --}}
<section class="ud-features" id="features">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-5 wow fadeInUp" data-wow-delay=".05s">
        <div class="ud-section-title mb-0">
          <span>{{ __('Ce que la plateforme change') }}</span>
          <h2>{{ __("Moins d'oubli, moins de dispersion, plus de décisions utiles") }}</h2>
          <p>{{ __("AutoSûr ne cherche pas à tout montrer. La plateforme vous aide surtout à voir l'urgence, retrouver la preuve et déclencher l'action juste sans friction.") }}</p>
        </div>
        <div class="public-callout mt-4">
          <strong>{{ __('Un bon espace public doit déjà préparer le produit.') }}</strong>
          <p class="text-muted mb-0 mt-2">{{ __('Nous mettons donc en avant quatre bénéfices concrets, pas une liste de fonctionnalités de plus. Le détail vient ensuite dans les espaces, les tarifs et les parcours.') }}</p>
        </div>
      </div>
      <div class="col-lg-7">
        @php
          $coreBenefits = [
              ['icon' => 'lni-alarm', 'title' => __('Voir l’échéance avant le problème'), 'desc' => __('Les rappels remontent progressivement avant l’expiration au lieu de vous surprendre au dernier moment.')],
              ['icon' => 'lni-lock', 'title' => __('Retrouver la bonne pièce en quelques secondes'), 'desc' => __('Chaque document est stocké dans un même espace, avec un statut lisible et un accès simple.')],
              ['icon' => 'lni-credit-cards', 'title' => __('Payer, prouver et historiser dans le même flux'), 'desc' => __('Les paiements et reçus restent visibles avec le contexte du document ou de l’échéance liée.')],
              ['icon' => 'lni-car', 'title' => __('Passer d’un véhicule à toute une flotte sans changer d’outil'), 'desc' => __('Le même socle sert aux particuliers, aux équipes terrain et aux organisations plus structurées.')],
          ];
        @endphp
        <div class="row g-4">
          @foreach ($coreBenefits as $benefit)
            <div class="col-md-6 wow fadeInUp" data-wow-delay=".{{ $loop->iteration + 1 }}s">
              <div class="public-story-card h-100">
                <div class="ud-feature-icon mb-3">
                  <i class="lni {{ $benefit['icon'] }}"></i>
                </div>
                <h3 class="mb-2" style="font-size: 1.2rem;">{{ $benefit['title'] }}</h3>
                <p>{{ $benefit['desc'] }}</p>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>

{{-- TESTIMONIALS --}}
<section class="ud-testimonials" id="testimonials">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="ud-section-title mx-auto wow fadeInUp" data-wow-delay=".1s">
          <span class="ud-section-tag">{{ __('Témoignages') }}</span>
          <h2>{{ __("Ils nous font confiance") }}</h2>
          <p class="ud-section-desc">{{ __("Découvrez comment Autosûr simplifie le quotidien de nos utilisateurs au Bénin.") }}</p>
        </div>
      </div>
    </div>

    <div class="row g-4 justify-content-center">
      
      {{-- Témoignage 1 (Particulier) --}}
      <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay=".15s">
        <div class="ud-single-testimonial">
          <p class="ud-testimonial-quote">
            "Je ne compte plus le nombre de fois où j'ai payé des pénalités de retard pour la visite technique. Depuis que j'utilise Autosûr, je reçois un SMS 7 jours avant. Une vraie charge mentale en moins."
          </p>
          <div class="ud-testimonial-author">
            <div class="ud-author-avatar">A</div>
            <div>
              <div class="ud-author-name">Alain K.</div>
              <div class="ud-author-role">Particulier (2 véhicules)</div>
            </div>
          </div>
        </div>
      </div>

      {{-- Témoignage 2 (Entreprise) - Highlighted --}}
      <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay=".25s">
        <div class="ud-single-testimonial ud-testimonial-featured">
          <p class="ud-testimonial-quote">
            "Gérer une flotte de 15 véhicules était un casse-tête quotidien avec nos tableaux Excel. Aujourd'hui, tout est centralisé. Le tableau de bord nous permet de suivre les dépenses et les alertes en temps réel."
          </p>
          <div class="ud-testimonial-author">
            <div class="ud-author-avatar">M</div>
            <div>
              <div class="ud-author-name">Marcelle D.</div>
              <div class="ud-author-role">Gérante de flotte (15 véhicules)</div>
            </div>
          </div>
        </div>
      </div>

      {{-- Témoignage 3 (Partenaire) --}}
      <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay=".35s">
        <div class="ud-single-testimonial">
          <p class="ud-testimonial-quote">
            "En tant que courtier en assurance, Autosûr me permet de relancer mes clients automatiquement avant l'expiration de leurs contrats. Mon taux de renouvellement a augmenté de 40%."
          </p>
          <div class="ud-testimonial-author">
            <div class="ud-author-avatar">S</div>
            <div>
              <div class="ud-author-name">Samuel F.</div>
              <div class="ud-author-role">Courtier partenaire</div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

{{-- COMMENT ÇA MARCHE --}}
<section class="ud-about" id="how-it-works">
  <div class="container">
    <div class="ud-about-wrapper wow fadeInUp" data-wow-delay=".2s">
      <div class="row justify-content-center">
        <div class="col-lg-9">
          <div class="ud-about-content text-center mx-auto mb-5">
            <span class="public-kicker mb-3">{{ __('Simple & rapide') }}</span>
            <h2 class="mb-3">{{ __('Un parcours clair, dès les premières minutes') }}</h2>
            <p>
              {{ __("Vous créez votre compte, vous ajoutez vos véhicules et vos documents, puis AutoSûr prend le relais pour surveiller les échéances et vous montrer ce qui mérite votre attention.") }}
            </p>
          </div>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-lg-4 col-md-6 mb-4">
          <div class="ud-step-card h-100 wow fadeInUp" data-wow-delay=".1s">
            <div class="ud-step-card-content">
              <h5>{{ __('Créez votre compte') }}</h5>
              <p>{{ __("Vous démarrez gratuitement, sans carte, avec un accès immédiat à votre espace personnel.") }}</p>
            </div>
            <div class="ud-step-card-num">01</div>
          </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
          <div class="ud-step-card h-100 wow fadeInUp" data-wow-delay=".2s">
            <div class="ud-step-card-content">
              <h5>{{ __('Ajoutez vos véhicules') }}</h5>
              <p>{{ __("Plaque, documents et dates clés : le système recompose ensuite une vue claire de votre conformité.") }}</p>
            </div>
            <div class="ud-step-card-num">02</div>
          </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
          <div class="ud-step-card h-100 wow fadeInUp" data-wow-delay=".3s">
            <div class="ud-step-card-content">
              <h5>{{ __('Recevez vos alertes') }}</h5>
              <p>{{ __('Les rappels partent au bon moment et votre tableau de bord garde une trace lisible de chaque action utile.') }}</p>
            </div>
            <div class="ud-step-card-num">03</div>
          </div>
        </div>
      </div>

      <div class="row justify-content-center mt-2">
        <div class="col-lg-10">
          <div class="public-metric-strip">
            <div class="public-metric-card public-metric-card--light">
              <span class="public-metric-label">{{ __('Pour les particuliers') }}</span>
              <span class="public-metric-value">{{ __('Démarrage direct') }}</span>
              <span class="public-metric-note">{{ __('Créer un compte, charger ses pièces, recevoir ses rappels.') }}</span>
            </div>
            <div class="public-metric-card public-metric-card--light">
              <span class="public-metric-label">{{ __('Pour les équipes') }}</span>
              <span class="public-metric-value">{{ __('Vue partagée') }}</span>
              <span class="public-metric-note">{{ __('Même logique pour suivre plusieurs véhicules et plusieurs responsables.') }}</span>
            </div>
            <div class="public-metric-card public-metric-card--light">
              <span class="public-metric-label">{{ __('Pour les urgences') }}</span>
              <span class="public-metric-value">{{ __('Action lisible') }}</span>
              <span class="public-metric-note">{{ __('Le tableau de bord montre d’abord ce qui exige une décision immédiate.') }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12 text-center mt-2 wow fadeInUp" data-wow-delay=".4s">
          <a href="{{ $primaryCtaHref }}" class="ud-main-btn">
            {{ $primaryCtaLabel }}
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- POURQUOI AUTOSUR --}}
<section class="ud-features" id="why-autosur" style="background-color: #ffffff;">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="ud-section-title text-center mx-auto">
          <span>{{ __('Pourquoi AutoSûr') }}</span>
          <h2>{{ __('Un copilote fiable pour vos obligations automobiles') }}</h2>
          <p>{{ __("Autosûr n'est pas une vitrine de plus. C'est un outil conçu au Bénin pour rendre les échéances lisibles, les documents retrouvables et les prochaines actions évidentes.") }}</p>
        </div>
      </div>
    </div>

    <div class="row g-4 align-items-stretch">
      <div class="col-lg-5 wow fadeInUp" data-wow-delay=".1s">
        <div class="public-section-shell h-100">
          <span class="public-kicker mb-3">{{ __('Conçu pour le terrain') }}</span>
          <h3 class="mb-3">{{ __('Pensé pour le quotidien réel des conducteurs et des gestionnaires de flotte') }}</h3>
          <p class="text-muted mb-3">
            {{ __("Entre l'assurance, la visite technique, la TVM et les justificatifs à retrouver au bon moment, la conformité automobile reste fragile quand elle est suivie sur plusieurs canaux.") }}
          </p>
          <p class="text-muted mb-0">
            {{ __('AutoSûr rassemble tout dans un seul espace, avec une logique simple : voir ce qui est à risque, comprendre ce qui est valide, agir sans perdre de temps.') }}
          </p>
          <div class="public-callout mt-4">
            <strong>{{ __('Le vrai gain n’est pas seulement le rappel.') }}</strong>
            <p class="text-muted mb-0 mt-2">{{ __('Le gain, c’est la capacité à expliquer ce qui est conforme, ce qui manque et ce qui a déjà été envoyé, sans repartir de zéro à chaque contrôle ou renouvellement.') }}</p>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="row g-4">
          @php
            $trustPillars = [
                ['icon' => 'lni-eye', 'title' => __('Lisibilité immédiate'), 'desc' => __('Les échéances importantes remontent sans noyer le reste de vos véhicules.')],
                ['icon' => 'lni-lock', 'title' => __('Traçabilité et sécurité'), 'desc' => __('Documents, paiements et rappels restent retrouvables et compréhensibles à tout moment.')],
                ['icon' => 'lni-users', 'title' => __('Accompagnement local'), 'desc' => __('Le produit et le support restent ancrés dans les usages béninois, sans jargon inutile.')],
            ];
          @endphp
          @foreach ($trustPillars as $pillar)
            <div class="col-md-4 wow fadeInUp" data-wow-delay=".{{ $loop->iteration + 1 }}s">
              <div class="public-story-card public-story-card--tinted h-100">
                <div class="ud-feature-icon">
                  <i class="lni {{ $pillar['icon'] }}"></i>
                </div>
                <h3 class="mb-2" style="font-size: 1.1rem;">{{ $pillar['title'] }}</h3>
                <p>{{ $pillar['desc'] }}</p>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>


{{-- POUR QUI --}}
<section class="ud-pricing" id="pricing">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="ud-section-title text-center mx-auto">
                    <span>{{ __('Choisissez votre parcours') }}</span>
                    <h2>{{ __('Une entrée claire selon votre usage') }}</h2>
                    <p>{{ __("L’espace public doit vous faire gagner du temps : choisissez le parcours qui vous ressemble, puis basculez vers la bonne action sans naviguer entre plusieurs pages presque identiques.") }}</p>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing first-item wow fadeInUp" data-wow-delay=".15s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Je gère mes véhicules') }}</h3>
                        <h4>{{ __('Démarrage gratuit') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Pour centraliser ses documents et ne plus rater une échéance personnelle.') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            @foreach([__('Créer un espace en quelques minutes'), __('Rappels automatiques'), __('Coffre-fort numérique'), __('Support email')] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('public.solutions') }}#particuliers" class="ud-main-btn ud-border-btn">
                            {{ __("Voir le parcours") }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing active wow fadeInUp" data-wow-delay=".1s">
                    <span class="ud-popular-tag">{{ __('Populaire') }}</span>
                    <div class="ud-pricing-header">
                        <h3>{{ __('Je structure une activité') }}</h3>
                        <h4>{{ __('Formules payantes') }}<span></span></h4>
                        <p class="text-white text-opacity-75 small">{{ __('Pour suivre plusieurs véhicules, plusieurs responsables et garder une vue plus robuste.') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            @foreach([__('Accès multi-utilisateurs'), __('Rapports PDF exportables'), __('Historique de suivi plus complet'), __('Accompagnement dédié'), __('Support prioritaire')] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('public.tarifs') }}" class="ud-main-btn ud-white-btn">
                            {{ __("Comparer les formules") }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="ud-single-pricing last-item wow fadeInUp" data-wow-delay=".15s">
                    <div class="ud-pricing-header">
                        <h3>{{ __('Je pilote une flotte') }}</h3>
                        <h4>{{ __('Accompagnement sur mesure') }}<span></span></h4>
                        <p class="text-muted small">{{ __('Pour les organisations qui veulent un espace partagé, des rôles et un cadre de suivi plus avancé.') }}</p>
                    </div>
                    <div class="ud-pricing-body">
                        <ul>
                            @foreach([__('Parcours flotte dédié'), __('API d\'intégration'), __('Back-office partagé'), __('Accompagnement opérationnel')] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="ud-pricing-footer">
                        <a href="{{ route('public.solutions') }}#fleet" class="ud-main-btn ud-border-btn">
                            {{ __("Découvrir la solution") }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="ud-faq" id="faq">
  <div class="container">
    <div class="row">
      <div class="col-lg-5 wow fadeInUp" data-wow-delay=".1s">
        <div class="ud-section-title mb-lg-0">
          <span class="ud-section-tag">{{ __('FAQ') }}</span>
          <h2>{{ __("Questions fréquentes") }}</h2>
          <p class="ud-section-desc mb-4">
            {{ __("Les réponses ci-dessous couvrent l’essentiel. Pour le reste, l’équipe peut vous orienter vers le bon parcours ou la bonne formule.") }}
          </p>
          <div class="public-callout mb-4">
            <strong>{{ __('Ce que les visiteurs demandent le plus souvent') }}</strong>
            <ul class="public-proof-list mt-3">
              <li>
                <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                <span>{{ __('Comment démarrer gratuitement et charger ses premiers documents.') }}</span>
              </li>
              <li>
                <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                <span>{{ __('Quels canaux sont utilisés pour les rappels et à quel moment ils partent.') }}</span>
              </li>
              <li>
                <span class="public-proof-dot"><i class="lni lni-checkmark"></i></span>
                <span>{{ __('À partir de quand il devient utile de parler à l’équipe pour une flotte ou une formule dédiée.') }}</span>
              </li>
            </ul>
          </div>
          <a href="{{ route('public.contact') }}" class="ud-faq-contact-link">
            {{ __("Vous avez d'autres questions ? Contactez-nous") }} <i class="lni lni-arrow-right"></i>
          </a>
        </div>
      </div>

      <div class="col-lg-6 offset-lg-1 wow fadeInUp" data-wow-delay=".2s">
        <div class="ud-faq-accordion">
          
          <div class="ud-faq-item">
            <button class="ud-faq-question">
              Est-ce que l'inscription est vraiment gratuite ?
              <i class="lni lni-plus ud-faq-icon"></i>
            </button>
            <div class="ud-faq-answer">
              <p>Oui, l'inscription et la gestion jusqu'à 3 véhicules sont 100% gratuites à vie pour les particuliers. Vous bénéficiez des alertes SMS/Email et du coffre-fort numérique sans frais cachés.</p>
            </div>
          </div>

          <div class="ud-faq-item">
            <button class="ud-faq-question">
              Comment sont envoyées les alertes ?
              <i class="lni lni-plus ud-faq-icon"></i>
            </button>
            <div class="ud-faq-answer">
              <p>Notre système calcule automatiquement vos échéances et vous notifie par SMS, Email et WhatsApp à J-30, J-7 et J-1 de la date d'expiration de chaque document (Assurance, Visite Technique, TVM).</p>
            </div>
          </div>

          <div class="ud-faq-item">
            <button class="ud-faq-question">
              Mes documents sont-ils en sécurité ?
              <i class="lni lni-plus ud-faq-icon"></i>
            </button>
            <div class="ud-faq-answer">
              <p>Absolument. Vos documents sont chiffrés et stockés sur des serveurs sécurisés. Vous seul, ainsi que nos administrateurs certifiés pour le traitement de vos requêtes, y avez accès.</p>
            </div>
          </div>

          <div class="ud-faq-item">
            <button class="ud-faq-question">
              Puis-je payer mes renouvellements sur la plateforme ?
              <i class="lni lni-plus ud-faq-icon"></i>
            </button>
            <div class="ud-faq-answer">
              <p>Oui, pour nos offres premium. Nous intégrons les paiements sécurisés via Mobile Money (MoMo, Celtiis) et Cartes Bancaires avec nos partenaires FedaPay et KKiaPay pour faciliter vos démarches de renouvellement en ligne.</p>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

{{-- CTA FINAL --}}
<section class="ud-cta">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="ud-cta-content wow fadeInUp" data-wow-delay=".2s">
                    <h2 class="ud-cta-title">
                        {{ __('Prêt à simplifier votre gestion automobile ?') }}
                    </h2>
                    <p class="ud-cta-desc">
                        {{ __("Rejoignez les propriétaires qui font confiance à Autosûr pour rester en règle toute l'année.") }}
                    </p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ud-cta-btn wow fadeInUp" data-wow-delay=".2s">
                    <a class="ud-main-btn ud-white-btn" href="{{ $primaryCtaHref }}">
                        {{ $primaryCtaLabel }}
                    </a>
                    <a class="ud-main-btn ud-link-btn" href="{{ route('public.tarifs') }}">
                        {{ __('Voir les tarifs') }}
                        <i class="lni lni-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
