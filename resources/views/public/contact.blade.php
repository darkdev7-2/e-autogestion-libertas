@extends('layouts.public')

@section('title', __('seo.contact.title'))
@section('meta_description', __('seo.contact.description'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/contact.css') }}">
@endpush

@section('content')
@php
    $subject = old('subject', request()->query('subject'));
    $values = array_filter(session()->getOldInput(), 'is_string');
    $faqs = [
        [__('Puis-je gérer plusieurs véhicules ?'), __('Oui. AutoSûr fonctionne pour un seul véhicule comme pour une flotte suivie dans un même espace.')],
        [__('Comment demander une démo flotte ?'), __('Choisissez « Demander une démo » comme sujet et indiquez le nombre de véhicules que vous gérez.')],
        [__('Que faire si je ne reçois plus mes notifications ?'), __('Vérifiez vos préférences dans votre espace, puis contactez-nous si le problème continue. Nous regarderons avec vous le bon canal.')],
    ];
@endphp

<div class="contact-page">
    <section class="contact-opening" aria-labelledby="contact-title">
        <div class="container contact-opening-grid">
            <div class="contact-intro">
                <h1 id="contact-title">{{ __('Contactez l’équipe AutoSûr') }}</h1>
                <p>{{ __('Une question sur votre compte, vos démarches ou la gestion de votre flotte ?') }}</p>
                <a class="contact-text-link" href="#faq">{{ __('Consulter la FAQ') }} <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>

            <section class="contact-form-panel" id="formulaire-contact" tabindex="-1" aria-labelledby="contact-form-title">
                <header class="contact-form-heading">
                    <h2 id="contact-form-title">{{ __('Écrivez-nous') }}</h2>
                    <p>{{ __('Les champs marqués d’un astérisque sont obligatoires.') }}</p>
                </header>

                @if (session('success'))
                    <div class="alert alert-success" role="status" tabindex="-1" autofocus>
                        <strong>{{ __('Message envoyé') }}</strong>
                        <p class="mb-0">{{ session('success') }}</p>
                    </div>
                @elseif (session('contact_delivery_failed'))
                    <div class="alert alert-danger" role="alert" tabindex="-1" autofocus>
                        <strong>{{ __('Impossible d’envoyer le message pour le moment.') }}</strong>
                        <p class="mb-0">
                            {{ __('Réessayez dans quelques instants ou écrivez-nous directement à') }}
                            <a class="alert-link" href="mailto:contact@myautosur.bj">contact@myautosur.bj</a>.
                        </p>
                    </div>
                @elseif ($errors->any())
                    <div class="alert alert-danger" role="alert" tabindex="-1" autofocus>
                        <strong>{{ __('Le formulaire contient des erreurs.') }}</strong>
                        <p class="mb-0">{{ __('Vérifiez les champs signalés, puis renvoyez votre message.') }}</p>
                    </div>
                @endif

                <form class="contact-form" action="{{ route('public.contact.submit') }}" method="POST">
                    @csrf
                    <div hidden>
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="contact-fields">
                        <div>
                            <label for="name" class="form-label">{{ __('Nom complet') }} <span class="contact-required" aria-hidden="true">*</span></label>
                            <input type="text" id="name" name="name" autocomplete="name" required maxlength="255" value="{{ $values['name'] ?? '' }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                            <x-input-error id="contact-name-error" :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <label for="email" class="form-label">{{ __('Email') }} <span class="contact-required" aria-hidden="true">*</span></label>
                            <input type="email" id="email" name="email" autocomplete="email" required maxlength="255" value="{{ $values['email'] ?? '' }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                            <x-input-error id="contact-email-error" :messages="$errors->get('email')" />
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="form-label">{{ __('Sujet') }}</label>
                        <select name="subject" id="subject" class="form-select @error('subject') is-invalid @enderror"
                                @error('subject') aria-invalid="true" aria-describedby="contact-subject-error" @enderror>
                            <option value="">{{ __('Choisissez un sujet') }}</option>
                            @foreach ($subjects as $value => $label)
                                <option value="{{ $value }}" @selected($subject === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                        <x-input-error id="contact-subject-error" :messages="$errors->get('subject')" />
                    </div>

                    <div>
                        <label for="message" class="form-label">{{ __('Message') }} <span class="contact-required" aria-hidden="true">*</span></label>
                        <textarea name="message" id="message" rows="5" required maxlength="2000"
                                  placeholder="{{ __('Décrivez votre besoin ou votre question...') }}"
                                  class="form-control @error('message') is-invalid @enderror"
                                  @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ $values['message'] ?? '' }}</textarea>
                        <x-input-error id="contact-message-error" :messages="$errors->get('message')" />
                    </div>

                    <div class="contact-form-footer">
                        <button type="submit" class="contact-submit">
                            {{ __('Envoyer le message') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                        <p>
                            {{ __('En envoyant ce formulaire, vous acceptez notre') }}
                            <a href="{{ route('public.privacy') }}">{{ __('politique de confidentialité') }}</a>.
                        </p>
                    </div>
                </form>
            </section>

            <aside class="contact-channels" aria-labelledby="contact-channels-title">
                <h2 id="contact-channels-title">{{ __('Nos coordonnées') }}</h2>
                <ul role="list">
                    <li>
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <div>
                            <strong>{{ __('Email') }}</strong>
                            <a href="mailto:contact@myautosur.bj">contact@myautosur.bj</a>
                            <a href="mailto:support@myautosur.bj">support@myautosur.bj</a>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        <a href="https://wa.me/22921000000">{{ __('Ouvrir WhatsApp') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </li>
                    <li>
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <div>
                            <strong>{{ __('Bureau') }}</strong>
                            <p>{{ __('Quartier Haie Vive, Cotonou') }}<br>{{ __('République du Bénin') }}</p>
                        </div>
                    </li>
                </ul>
            </aside>
        </div>
    </section>

    <section class="contact-faq" id="faq" aria-labelledby="contact-faq-title">
        <div class="container contact-faq-grid">
            <div>
                <h2 id="contact-faq-title">{{ __('Questions fréquentes') }}</h2>
                <a class="contact-text-link" href="#formulaire-contact">
                    {{ __('Revenir au formulaire') }} <i class="bi bi-arrow-up" aria-hidden="true"></i>
                </a>
            </div>
            <div class="contact-faq-list">
                @foreach ($faqs as [$question, $answer])
                    <details>
                        <summary>
                            <span>{{ $question }}</span>
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        </summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
