@extends('layouts.admin')

@section('header', __('Détails du paiement'))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Paiements'), 'url' => route('admin.payments.index')],
        ['label' => $payment->transaction_ref ?? 'PAY-' . $payment->id],
    ]" />
@endsection

@section('content')
    @php
        $humanizeKey = static fn (?string $value): ?string => $value
            ? \Illuminate\Support\Str::of($value)->replace('_', ' ')->title()->toString()
            : null;
        $paymentMethodLabel = static fn (?string $value): ?string => match ($value) {
            'mtn_open' => __('MTN Mobile Money'),
            'moov' => __('Moov Money'),
            'card' => __('Carte de crédit'),
            default => $humanizeKey($value),
        };

        [$statusCls, $statusLabel, $dotCls] = match ($payment->status) {
            'approved', 'completed' => ['bg-green-100 text-green-700',  __('Approuvé'),     'bg-green-500'],
            'failed'                => ['bg-red-100 text-red-700',      __('Échoué'),       'bg-red-500'],
            'refunded'              => ['bg-amber-100 text-amber-700',  __('Remboursé'),    'bg-amber-500'],
            'pending'               => ['bg-blue-100 text-blue-700',    __('En attente'),   'bg-blue-500'],
            default                 => ['bg-gray-100 text-gray-500',    __($humanizeKey($payment->status) ?? 'Inconnu'), 'bg-gray-400'],
        };

        $gatewayColors = [
            'fedapay'  => 'bg-orange-100 text-orange-700',
        ];
        $gatewayCls = $gatewayColors[strtolower($payment->gateway ?? '')] ?? 'bg-gray-100 text-gray-600';
    @endphp

    {{-- Flash --}}
    @if(session('success'))
        <x-ui.flash class="mb-5" type="success" :message="session('success')" />
    @endif
    @if(session('error'))
        <x-ui.flash class="mb-5" type="error" :message="session('error')" />
    @endif

    {{-- En-tête transaction --}}
    <div class="bg-white rounded-2xl border border-gray-100 px-6 py-5 mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        <div>
            <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide mb-1">{{ __('Référence de transaction') }}</p>
            <p class="text-xl font-extrabold text-gray-900 font-mono tracking-wide">
                {{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}
            </p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <span class="inline-flex items-center gap-1.5 text-sm font-bold px-3 py-1.5 rounded-full {{ $statusCls }}">
                <span class="w-2 h-2 rounded-full inline-block {{ $dotCls }}"></span>
                {{ $statusLabel }}
            </span>
            <span class="text-sm font-bold px-3 py-1.5 rounded-full uppercase {{ $gatewayCls }}">
                {{ $payment->gateway ?? '—' }}
            </span>
            @can('update', $payment)
                @if($payment->isPaid() && !$payment->isRefunded() && $canRefund)
                    <form method="POST" action="{{ route('admin.payments.refund', $payment) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-xl transition-colors"
                                style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%); box-shadow: 0 4px 12px rgba(217,119,6,0.3);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                            </svg>
                            {{ __('Rembourser') }}
                        </button>
                    </form>
                @elseif($payment->isPaid() && !$payment->isRefunded())
                    <span class="inline-flex items-center px-3 py-2 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-xl">
                        {{ __('Refunds are currently unavailable for FedaPay payments.') }}
                    </span>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">

        {{-- Résumé transaction (2/3) --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 overflow-hidden"
             style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <div class="flex items-center gap-2 px-5 py-4 border-b border-gray-100">
                <div class="w-6 h-6 rounded-md bg-violet-50 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">{{ __('Résumé de la transaction') }}</h3>
            </div>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-0">
                @foreach([
                    ['label' => __('Client'),               'value' => $payment->user?->name ?? __('Indisponible')],
                    ['label' => __('Email client'),          'value' => $payment->user?->email ?? __('Indisponible')],
                    ['label' => __('Passerelle'),            'value' => $payment->gateway ? __($humanizeKey($payment->gateway)) : __('Indisponible')],
                    ['label' => __('Moyen de paiement'),     'value' => $paymentMethodLabel($payment->payment_method) ?? __('Indisponible')],
                    ['label' => __('ID transaction passerelle'), 'value' => $payment->gateway_transaction_id ?? __('En attente de confirmation')],
                    ['label' => __('Montant'),               'value' => number_format((float) $payment->amount, 0, ',', ' ') . ' ' . $payment->currency],
                    ['label' => __('Créé le'),               'value' => $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i')],
                ] as $i => $row)
                    <div class="px-5 py-4 border-b border-gray-50 {{ $i % 2 === 0 ? 'md:border-r' : '' }}">
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ $row['label'] }}</dt>
                        <dd class="text-sm font-semibold text-gray-800 break-all">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
                @if($payment->description)
                    <div class="px-5 py-4 md:col-span-2 border-b border-gray-50">
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Description') }}</dt>
                        <dd class="text-sm text-gray-700">{{ $payment->description }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Contexte rappel (1/3) --}}
        <div class="bg-white rounded-2xl border border-gray-100 p-5"
             style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <div class="flex items-center gap-2 mb-4">
                <div class="w-6 h-6 rounded-md bg-amber-50 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">{{ __('Rappel associé') }}</h3>
            </div>

            @if($payment->reminder)
                <dl class="space-y-4">
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Type') }}</dt>
                        <dd class="text-sm font-semibold text-gray-800">
                            {{ __($humanizeKey($payment->reminder->type)) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Échéance') }}</dt>
                        <dd class="text-sm font-semibold text-gray-800">{{ $payment->reminder->due_date->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Véhicule') }}</dt>
                        <dd class="text-sm font-bold text-gray-800 font-mono">
                            {{ $payment->reminder->vehicle?->immatriculation ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Document') }}</dt>
                        <dd class="text-sm font-semibold text-gray-800">
                            {{ $payment->reminder->document?->title ?? $humanizeKey($payment->reminder->document?->type ?? $payment->reminder->type) }}
                        </dd>
                    </div>
                </dl>
            @else
                    <x-ui.empty-state
                        class="py-8"
                        :title="__('Aucun rappel associé')"
                        :description="__('Ce paiement n\'est lié à aucun rappel.')"
                        icon="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"
                    />
            @endif

            <div class="mt-6 pt-4 border-t border-gray-100">
                <a href="{{ route('admin.payments.index') }}"
                   class="flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    {{ __('Retour aux paiements') }}
                </a>
            </div>
        </div>
    </div>

@endsection
