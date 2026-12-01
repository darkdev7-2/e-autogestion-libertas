@extends('layouts.public')

@section('title', __('Contactez-nous'))
@section('meta_description', __("Contactez l'équipe Autosûr pour démarrer, demander une démo flotte ou obtenir de l'aide."))

@push('styles')
<style>
    .contact-banner {
        padding: 5.5rem 0 3.25rem;
        background:
            radial-gradient(circle at top left, oklch(96.5% 0.028 262) 0, transparent 34%),
            radial-gradient(circle at top right, oklch(97.2% 0.02 38) 0, transparent 26%),
            linear-gradient(180deg, oklch(98.9% 0.008 264) 0%, oklch(97.8% 0.014 264) 100%);
        border-bottom: 1px solid oklch(91.5% 0.014 264);
    }

    .contact-banner .ud-banner-content {
        max-width: 760px;
        margin: 0 auto;
        text-align: center;
    }

    .contact-banner .ud-banner-content h1 {
        font-size: clamp(2.95rem, 7vw, 4.85rem);
        line-height: .94;
        letter-spacing: -0.05em;
        font-weight: 800;
        text-wrap: balance;
        margin: 0 auto 1.1rem;
    }

    .contact-banner .public-lead {
        max-width: 34rem !important;
        font-size: 1.06rem;
        line-height: 1.62;
    }

    .contact-page-shell {
        padding: 1.35rem 0 5rem;
        background:
            linear-gradient(180deg, oklch(98.8% 0.01 264) 0%, oklch(99.4% 0.004 264) 100%);
    }

    .contact-grid {
        display: grid;
        gap: 2rem;
        align-items: start;
    }

    .contact-rail {
        display: grid;
        gap: 1.75rem;
        padding: 1.85rem;
        border-radius: 1.65rem;
        background:
            linear-gradient(180deg, oklch(96.9% 0.024 264) 0%, oklch(98.4% 0.012 264) 100%);
        border: 1px solid oklch(90.8% 0.016 264);
        box-shadow: 0 20px 44px rgba(47, 85, 212, 0.06);
    }

    .contact-rail-copy h2 {
        font-size: clamp(1.8rem, 2.5vw, 2.28rem);
        line-height: 1.08;
        letter-spacing: -0.038em;
        margin-bottom: .7rem;
        color: var(--autosur-ink);
    }

    .contact-intent-list {
        border-top: 1px solid rgba(47, 85, 212, 0.13);
    }

    .contact-intent-item {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 1rem;
        padding: 1.1rem 0;
        border-bottom: 1px solid rgba(47, 85, 212, 0.13);
    }

    .contact-intent-index {
        color: var(--autosur-blue);
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        padding-top: .15rem;
    }

    .contact-intent-item h3 {
        font-size: 1rem;
        line-height: 1.28;
        margin-bottom: .25rem;
        font-weight: 700;
        color: var(--autosur-ink);
    }

    .contact-intent-item p {
        margin: 0;
        color: var(--autosur-muted);
        line-height: 1.65;
    }

    .contact-reach {
        padding-top: 1.25rem;
        border-top: 1px solid rgba(47, 85, 212, 0.14);
    }

    .contact-reach h3 {
        font-size: 1rem;
        margin-bottom: .95rem;
        font-weight: 700;
        color: var(--autosur-ink);
    }

    .contact-reach-list {
        display: grid;
        gap: 1rem;
    }

    .contact-reach-row {
        display: grid;
        grid-template-columns: 2.2rem minmax(0, 1fr);
        gap: .9rem;
        align-items: start;
    }

    .contact-reach-row h4 {
        font-size: .95rem;
        margin-bottom: .2rem;
        font-weight: 700;
        color: var(--autosur-ink);
    }

    .contact-reach-row p,
    .contact-reach-row a {
        margin: 0;
        color: var(--autosur-muted);
        text-decoration: none;
    }

    .contact-reach-row a:hover {
        color: var(--autosur-blue);
    }

    .contact-reach-row .public-proof-dot {
        width: 2.2rem;
        height: 2.2rem;
        background: rgba(47, 85, 212, 0.12);
        color: var(--autosur-blue);
        box-shadow: none;
    }

    .contact-quick-action {
        margin-top: .4rem;
    }

    .contact-form-panel {
        border-radius: 1.65rem;
        padding: 2rem;
        background:
            linear-gradient(180deg, oklch(99.2% 0.004 264) 0%, oklch(98.1% 0.008 264) 100%);
        border: 1px solid oklch(90.8% 0.013 264);
        box-shadow: 0 22px 52px rgba(17, 24, 39, 0.06);
    }

    .contact-form-heading {
        margin-bottom: 1.5rem;
    }

    .contact-form-heading h2 {
        font-size: clamp(1.72rem, 2.3vw, 2.12rem);
        line-height: 1.1;
        letter-spacing: -0.034em;
        margin-bottom: .45rem;
        color: var(--autosur-ink);
    }

    .contact-form-heading p {
        margin: 0;
        color: var(--autosur-muted);
    }

    .contact-subject-hint {
        display: flex;
        flex-wrap: wrap;
        gap: .6rem;
        align-items: center;
        padding: .9rem 1rem 1rem;
        margin-bottom: 1.5rem;
        border: 1px solid rgba(47, 85, 212, 0.12);
        border-radius: 1rem;
        background: rgba(47, 85, 212, 0.04);
    }

    .contact-subject-hint-label {
        color: var(--autosur-ink);
        font-size: .95rem;
        font-weight: 700;
    }

    .contact-topic-pill {
        display: inline-flex;
        align-items: center;
        padding: .48rem .8rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.8);
        border: 1px solid rgba(47, 85, 212, 0.12);
        color: var(--autosur-blue);
        font-size: .88rem;
        font-weight: 600;
    }

    .contact-form-panel .alert {
        border-radius: 1rem;
        border: 1px solid rgba(220, 228, 243, 0.95);
    }

    .contact-form-panel .form-label {
        color: var(--autosur-muted);
        font-size: .86rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .contact-form-panel .form-control,
    .contact-form-panel .form-select {
        border-radius: .95rem;
        border: 1px solid rgba(202, 214, 236, 0.95);
        padding: .9rem 1rem;
        color: var(--autosur-ink-soft);
        background: rgba(246, 247, 251, 0.65);
        box-shadow: none;
    }

    .contact-form-panel .form-control:focus,
    .contact-form-panel .form-select:focus {
        border-color: rgba(47, 85, 212, 0.45);
        box-shadow: 0 0 0 .2rem rgba(47, 85, 212, 0.08);
        background: #fff;
    }

    .contact-form-panel textarea.form-control {
        min-height: 170px;
        resize: vertical;
    }

    .contact-form-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1rem;
        align-items: center;
        margin-top: 2rem;
    }

    .contact-form-footer p {
        margin: 0;
        max-width: 34rem;
        color: var(--autosur-muted);
        font-size: .94rem;
    }

    .contact-form-footer a {
        color: var(--autosur-blue);
    }

    .contact-faq-section {
        padding: 3.2rem 0 5rem;
        background:
            linear-gradient(180deg, oklch(97.9% 0.014 264) 0%, oklch(99.1% 0.004 264) 100%);
        border-top: 1px solid oklch(92.5% 0.012 264);
    }

    .contact-faq-head {
        max-width: 40rem;
        margin: 0 auto 2rem;
        text-align: center;
    }

    .contact-faq-head h2 {
        font-size: clamp(1.78rem, 2.5vw, 2.2rem);
        line-height: 1.1;
        letter-spacing: -0.034em;
        margin: 0 auto .7rem;
        color: var(--autosur-ink);
    }

    .contact-faq-head p {
        margin: 0;
        color: var(--autosur-muted);
    }

    .contact-faq-section .accordion-item {
        border: 1px solid rgba(47, 85, 212, 0.1) !important;
        border-radius: 1rem !important;
        margin-bottom: .85rem;
        overflow: hidden;
        box-shadow: none;
        background: rgba(255, 255, 255, 0.72);
    }

    .contact-faq-section .accordion-button {
        padding: 1rem 1.15rem;
        background: rgba(255, 255, 255, 0.84);
    }

    .contact-faq-section .accordion-body {
        color: var(--autosur-muted);
        line-height: 1.7;
        background: rgba(255, 255, 255, 0.62);
    }

    @media (min-width: 992px) {
        .contact-grid {
            grid-template-columns: minmax(0, .92fr) minmax(0, 1.18fr);
            gap: 3rem;
        }
    }

    @media (max-width: 767px) {
        .contact-banner {
            padding: 4.5rem 0 2.5rem;
        }

        .contact-rail {
            padding: 1.4rem;
            border-radius: 1.35rem;
        }

        .contact-form-panel {
            padding: 1.4rem;
            border-radius: 1.25rem;
        }

        .contact-form-footer {
            align-items: stretch;
        }

        .contact-form-footer .ud-main-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')

<section class="ud-page-banner contact-banner">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="ud-banner-content wow fadeInUp" data-wow-delay=".2s">
                    <span class="public-kicker mb-4">{{ __('Contact') }}</span>
                    <h1>{{ __('Parlez-nous') }}</h1>
                    <p class="public-lead mx-auto">
                        {{ __('Choisissez votre sujet, laissez votre message, nous vous orientons.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="contact-page-shell">
    <div class="container">
        <div class="contact-grid">
            <aside class="contact-rail wow fadeInLeft" data-wow-delay=".1s">
                <div class="contact-rail-copy">
                    <h2>{{ __('Vous venez pour quoi ?') }}</h2>
                    <p class="public-lead">
                        {{ __('Cette page sert à trois choses : démarrer, parler d’un besoin flotte ou résoudre un blocage.') }}
                    </p>
                </div>

                <div class="contact-intent-list">
                    <article class="contact-intent-item">
                        <span class="contact-intent-index">01</span>
                        <div>
                            <h3>{{ __('Démarrer avec AutoSûr') }}</h3>
                            <p>{{ __('Vous voulez créer un compte, ajouter vos véhicules et comprendre comment suivre vos pièces.') }}</p>
                        </div>
                    </article>
                    <article class="contact-intent-item">
                        <span class="contact-intent-index">02</span>
                        <div>
                            <h3>{{ __('Parler d’une flotte') }}</h3>
                            <p>{{ __('Vous gérez plusieurs véhicules et vous cherchez une vue plus structurée, avec un parcours d’équipe.') }}</p>
                        </div>
                    </article>
                    <article class="contact-intent-item">
                        <span class="contact-intent-index">03</span>
                        <div>
                            <h3>{{ __('Obtenir de l’aide') }}</h3>
                            <p>{{ __('Vous avez un blocage de compte, une question sur vos rappels ou un besoin d’orientation rapide.') }}</p>
                        </div>
                    </article>
                </div>

                <div class="contact-reach">
                    <h3>{{ __('Nous joindre aussi') }}</h3>
                    <div class="contact-reach-list">
                        <div class="contact-reach-row">
                            <span class="public-proof-dot"><i class="lni lni-whatsapp"></i></span>
                            <div>
                                <h4>WhatsApp</h4>
                                <p>{{ __('Pratique pour une question rapide ou un premier contact flotte.') }}</p>
                                <a href="https://wa.me/22921000000" target="_blank" rel="noopener noreferrer" class="contact-quick-action">
                                    {{ __('Démarrer un chat') }}
                                </a>
                            </div>
                        </div>

                        <div class="contact-reach-row">
                            <span class="public-proof-dot"><i class="lni lni-envelope"></i></span>
                            <div>
                                <h4>{{ __('Email') }}</h4>
                                <a href="mailto:contact@myautosur.bj">contact@myautosur.bj</a><br>
                                <a href="mailto:support@myautosur.bj">support@myautosur.bj</a>
                            </div>
                        </div>

                        <div class="contact-reach-row">
                            <span class="public-proof-dot"><i class="lni lni-map-marker"></i></span>
                            <div>
                                <h4>{{ __('Bureau') }}</h4>
                                <p>{{ __('Quartier Haie Vive, Cotonou') }}<br>{{ __('République du Bénin') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="contact-form-panel wow fadeInRight" data-wow-delay=".1s">
                @if(session('success'))
                    <div class="alert alert-success d-flex gap-2 align-items-start mb-4">
                        <i class="lni lni-checkmark-circle fs-5 flex-shrink-0 mt-1"></i>
                        <div>
                            <strong>{{ __('Message envoyé') }}</strong><br>
                            <span class="small">{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger d-flex gap-2 align-items-start mb-4">
                        <i class="lni lni-close-circle fs-5 flex-shrink-0 mt-1"></i>
                        <div>
                            <strong>{{ __('Le formulaire contient des erreurs.') }}</strong><br>
                            <span class="small">{{ __('Vérifiez les champs signalés, puis renvoyez votre message.') }}</span>
                        </div>
                    </div>
                @endif

                <div class="contact-form-heading">
                    <h2>{{ __('Écrivez-nous directement') }}</h2>
                    <p>{{ __('Quelques lignes suffisent pour nous orienter.') }}</p>
                </div>

                <div class="contact-subject-hint">
                    <span class="contact-subject-hint-label">{{ __('Les sujets les plus fréquents') }}</span>
                    <span class="contact-topic-pill">{{ __('Créer un compte') }}</span>
                    <span class="contact-topic-pill">{{ __('Besoin flotte') }}</span>
                    <span class="contact-topic-pill">{{ __('Support') }}</span>
                </div>

                <form action="{{ route('public.contact.submit') }}" method="POST">
                    @csrf
                    <div style="display:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-sm-6">
                            <label for="name" class="form-label">{{ __('Nom complet') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                required
                                value="{{ old('name') }}"
                                placeholder="{{ __('Jean Gbaguidi') }}"
                                class="form-control @error('name') is-invalid @enderror"
                            >
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-sm-6">
                            <label for="email" class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                required
                                value="{{ old('email') }}"
                                placeholder="{{ __('jean@example.bj') }}"
                                class="form-control @error('email') is-invalid @enderror"
                            >
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="subject" class="form-label">{{ __('Sujet') }}</label>
                        <select name="subject" id="subject" class="form-select @error('subject') is-invalid @enderror">
                            <option value="">{{ __('Choisissez un sujet') }}</option>
                            <option value="demo" {{ old('subject') === 'demo' ? 'selected' : '' }}>{{ __('Demander une démo') }}</option>
                            <option value="tarifs" {{ old('subject') === 'tarifs' ? 'selected' : '' }}>{{ __('Questions tarifaires') }}</option>
                            <option value="flotte" {{ old('subject') === 'flotte' ? 'selected' : '' }}>{{ __('Gestion de flotte entreprise') }}</option>
                            <option value="support" {{ old('subject') === 'support' ? 'selected' : '' }}>{{ __('Support technique') }}</option>
                            <option value="partenariat" {{ old('subject') === 'partenariat' ? 'selected' : '' }}>{{ __('Partenariat') }}</option>
                            <option value="autre" {{ old('subject') === 'autre' ? 'selected' : '' }}>{{ __('Autre') }}</option>
                        </select>
                        @error('subject')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="message" class="form-label">{{ __('Message') }} <span class="text-danger">*</span></label>
                        <textarea
                            name="message"
                            id="message"
                            rows="6"
                            required
                            placeholder="{{ __('Décrivez votre besoin ou votre question...') }}"
                            class="form-control @error('message') is-invalid @enderror"
                        >{{ old('message') }}</textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="contact-form-footer">
                        <p>
                            {{ __('En envoyant ce formulaire, vous acceptez notre') }}
                            <a href="{{ route('public.privacy') }}" class="text-decoration-underline">{{ __('politique de confidentialité') }}</a>.
                        </p>

                        <button type="submit" class="ud-main-btn ud-base-btn">
                            {{ __('Envoyer le message') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="contact-faq-section" id="faq">
    <div class="container">
        <div class="contact-faq-head">
            <span class="public-kicker mb-3">{{ __('FAQ') }}</span>
            <h2>{{ __('Les réponses utiles avant d’écrire') }}</h2>
            <p>{{ __('Si vous hésitez encore, voici les trois questions qui reviennent le plus souvent.') }}</p>
        </div>

        @php
            $faqs = [
                [
                    'q' => __('Puis-je gérer plusieurs véhicules ?'),
                    'a' => __('Oui. AutoSûr fonctionne pour un seul véhicule comme pour une flotte suivie dans un même espace.'),
                ],
                [
                    'q' => __('Comment demander une démo flotte ?'),
                    'a' => __('Choisissez le sujet lié à la flotte dans le formulaire ou démarrez sur WhatsApp. Nous vous orienterons ensuite vers le bon parcours.'),
                ],
                [
                    'q' => __('Que faire si je ne reçois plus mes notifications ?'),
                    'a' => __('Vérifiez vos préférences dans votre espace, puis contactez-nous si le problème continue. Nous regarderons avec vous le bon canal.'),
                ],
            ];
        @endphp

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="contactFaqAccordion">
                    @foreach($faqs as $i => $faq)
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button
                                    class="accordion-button {{ $i !== 0 ? 'collapsed' : '' }} fw-semibold"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#contactFaq{{ $i }}"
                                    aria-expanded="{{ $i === 0 ? 'true' : 'false' }}"
                                >
                                    {{ $faq['q'] }}
                                </button>
                            </h2>
                            <div
                                id="contactFaq{{ $i }}"
                                class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}"
                                data-bs-parent="#contactFaqAccordion"
                            >
                                <div class="accordion-body">{{ $faq['a'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
