@extends('layouts.admin')

@section('uses-edit-dialog', 'yes')

@section('title', __('Coûts des prestations'))
@section('header', __('Coûts des prestations'))

@section('page-actions')
    <a href="{{ route('admin.service-fees.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Ajouter un tarif') }}
    </a>
@endsection

@section('content')
    @if (session('success'))
        <x-ui.flash class="mb-4" type="success" :message="session('success')" />
    @endif

    <div class="card content-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
            <div>
                <h2 class="h5 mb-1">{{ __('Catalogue des tarifs') }}</h2>
                <p class="small text-muted mb-0">{{ __('Les tarifs publiés s’affichent sur la page Tarifs.') }}</p>
                <a class="small" href="{{ route('public.tarifs') }}#frais-de-service">{{ __('Voir les frais sur la page Tarifs') }}</a>
            </div>
        </div>

        @if ($fees->isNotEmpty())
            <div class="admin-table-region" role="region" aria-label="{{ __('Catalogue des tarifs') }}">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="ps-3">{{ __('Prestation') }}</th>
                            <th scope="col">{{ __('Type de prestation') }}</th>
                            <th scope="col">{{ __('Montant') }}</th>
                            <th scope="col">{{ __('Publication') }}</th>
                            <th scope="col" class="text-end pe-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fees as $fee)
                            <tr>
                                <th scope="row" class="ps-3 fw-semibold">{{ __($fee->label) }}</th>
                                <td><x-request.type-label :type="$fee->request_type" /></td>
                                <td>
                                    <span class="text-nowrap">{{ __(':amount FCFA', ['amount' => number_format($fee->fee, 0, '', ' ')]) }}</span>
                                    @if ($fee->request_type === \App\Models\ServiceRequest::TYPE_ASSURANCE)
                                        <span class="d-block small text-muted">+ {{ __('montant de la prime') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span @class(['badge', 'text-bg-success' => $fee->is_published, 'text-bg-light border text-dark' => !$fee->is_published])>
                                        {{ $fee->is_published ? __('Publié') : __('Masqué') }}
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    @php
                                        $actionParams = ['serviceFee' => $fee];
                                        if ($fees->currentPage() > 1) {
                                            $actionParams['page'] = $fees->currentPage();
                                        }
                                        $feeName = __($fee->label);
                                    @endphp
                                    <div class="admin-cell-actions">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.service-fees.edit', $fee) }}"
                                           data-admin-edit aria-haspopup="dialog" aria-label="{{ __('Modifier :name', ['name' => $feeName]) }}">
                                            {{ __('Modifier') }}
                                        </a>
                                        <x-admin.list-action :action="route('admin.service-fees.publication', $actionParams)" method="PATCH"
                                            variant="outline-secondary" :label="$fee->is_published ? __('Deactivate') : __('Republier')"
                                            :confirmation="$fee->is_published
                                                ? __('Désactiver « :name » ? Ce tarif sera masqué sur la page Tarifs et retiré des nouveaux devis.', ['name' => $feeName])
                                                : __('Republier « :name » sur la page Tarifs et dans les nouveaux devis ?', ['name' => $feeName])">
                                            <input type="hidden" name="is_published" value="{{ $fee->is_published ? '0' : '1' }}">
                                        </x-admin.list-action>
                                        <x-admin.list-action :action="route('admin.service-fees.destroy', $actionParams)" :label="__('Supprimer')"
                                            :confirmation="__('Supprimer définitivement « :name » ? Les conditions associées à ce tarif dans les formules seront aussi supprimées.', ['name' => $feeName])" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="card-body text-muted mb-0">{{ __('Aucun tarif enregistré.') }}</p>
        @endif
        @if ($fees->hasPages())
            <div class="card-footer">{{ $fees->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
