@extends('layouts.admin')

@section('header', __('Rapport des Échéances'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Rapports'), 'url' => route('admin.reports.index')],
        ['label' => __('Rapport des Échéances')],
    ]" />
@endsection

@section('content')
    @php
        $reportGenerateRoute = \Illuminate\Support\Facades\Route::has('admin.reports.generate')
            ? route('admin.reports.generate')
            : null;
    @endphp

    <div class="card card-outline card-primary border-0 shadow-sm autosur-toolbar-card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <h2 class="h4 fw-bold text-dark mb-1">{{ __('Configuration du Rapport') }}</h2>
                    <p class="text-secondary mb-0">{{ __('Exportez la liste des documents arrivant à échéance pour le suivi préventif.') }}</p>
                </div>
                <div class="col-lg-4">
                    <div class="callout callout-info mb-0 py-3">
                        <h5 class="mb-1">{{ __('Astuce') }}</h5>
                        <p class="mb-0 small">{{ __('Combinez une période et un client spécifique pour produire un export de relance ciblé.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ $reportGenerateRoute ?? url()->current() }}" method="POST">
        @csrf
        <input type="hidden" name="report_type" value="echeances">

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card content-card shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title fw-semibold">{{ __('Périmètre du rapport') }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label for="date_from" class="form-label small fw-semibold text-secondary">{{ __('Du') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                    <input id="date_from" type="date" name="date_from" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="date_to" class="form-label small fw-semibold text-secondary">{{ __('Au') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                    <input id="date_to" type="date" name="date_to" class="form-control">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label small fw-semibold text-secondary">{{ __('Statut') }}</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="">{{ __('Tous les statuts') }}</option>
                                    <option value="active">{{ __('Actif / Valide') }}</option>
                                    <option value="expired">{{ __('Déjà Expiré') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="client_name" class="form-label small fw-semibold text-secondary">{{ __('Filtrage Client') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input
                                        id="client_name"
                                        type="text"
                                        name="client_name"
                                        class="form-control"
                                        placeholder="{{ __('Rechercher un client spécifique...') }}"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card content-card shadow-sm h-100">
                    <div class="card-header">
                        <h3 class="card-title fw-semibold">{{ __('Format de sortie') }}</h3>
                    </div>
                    <div class="card-body">
                        @unless($reportGenerateRoute)
                            <div class="callout callout-warning">
                                <p class="mb-0 small">{{ __('Le moteur de génération de ce rapport n\'est pas encore branché dans le routage back-office.') }}</p>
                            </div>
                        @endunless

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="format" id="format_excel" value="excel" checked>
                            <label class="form-check-label w-100" for="format_excel">
                                <span class="d-flex align-items-center justify-content-between">
                                    <span>
                                        <span class="d-block fw-semibold text-dark">Excel</span>
                                        <span class="small text-muted">{{ __('Tableur (.xlsx)') }}</span>
                                    </span>
                                    <i class="bi bi-filetype-xlsx text-success fs-4"></i>
                                </span>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="format" id="format_pdf" value="pdf">
                            <label class="form-check-label w-100" for="format_pdf">
                                <span class="d-flex align-items-center justify-content-between">
                                    <span>
                                        <span class="d-block fw-semibold text-dark">PDF</span>
                                        <span class="small text-muted">{{ __('Document (.pdf)') }}</span>
                                    </span>
                                    <i class="bi bi-filetype-pdf text-danger fs-4"></i>
                                </span>
                            </label>
                        </div>

                        <hr>

                        <div class="callout callout-warning mb-0">
                            <p class="mb-0 small">{{ __('Le format Excel est recommandé pour les analyses et le PDF pour le partage opérationnel.') }}</p>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-grid">
                        <button type="submit" class="btn btn-primary" @disabled(!$reportGenerateRoute)>
                            <i class="bi bi-download me-1"></i>{{ __('Générer et Télécharger') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
