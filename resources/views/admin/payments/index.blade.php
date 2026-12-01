@extends('layouts.admin')

@section('header', __('Paiements'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Paiements')]]" />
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
    @endphp

    {{-- En-tête --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('Paiements') }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ __('Suivez les tentatives de paiement, les approbations, les échecs et les remboursements clients.') }}
            </p>
        </div>
    </div>

    {{-- Tableau --}}
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Client') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Référence') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Passerelle') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Montant') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Créé le') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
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
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- Client --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                                         style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                                        {{ strtoupper(substr($payment->user?->name ?? 'NA', 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate leading-tight">
                                            {{ $payment->user?->name ?? '—' }}
                                        </p>
                                        <p class="text-xs text-gray-400 truncate leading-tight">
                                            {{ $payment->user?->email ?? '' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Référence --}}
                            <td class="px-5 py-4">
                                <p class="text-sm font-bold text-gray-800 font-mono">
                                    {{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}
                                </p>
                                @if($payment->description)
                                    <p class="text-xs text-gray-400 mt-0.5 truncate max-w-[160px]">{{ $payment->description }}</p>
                                @endif
                            </td>

                            {{-- Passerelle --}}
                            <td class="px-5 py-4">
                                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase {{ $gatewayCls }}">
                                    {{ $payment->gateway ?? '—' }}
                                </span>
                                @if($paymentMethodLabel($payment->payment_method) !== null)
                                    <p class="text-xs text-gray-400 mt-1">{{ $paymentMethodLabel($payment->payment_method) }}</p>
                                @endif
                            </td>

                            {{-- Montant --}}
                            <td class="px-5 py-4 text-right">
                                <p class="text-sm font-bold text-gray-900">
                                    {{ number_format((float) $payment->amount, 0, ',', ' ') }}
                                    <span class="text-xs font-semibold text-gray-400">{{ $payment->currency }}</span>
                                </p>
                            </td>

                            {{-- Statut --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full {{ $statusCls }}">
                                    <span class="w-1.5 h-1.5 rounded-full inline-block {{ $dotCls }}"></span>
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-4">
                                <p class="text-sm text-gray-600 font-medium">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('H:i') }}</p>
                            </td>

                            {{-- Action --}}
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.payments.show', $payment) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition-colors border border-blue-100">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    {{ __('Détails') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <x-ui.empty-state
                                    class="py-2"
                                    :title="__('Aucun paiement enregistré.')"
                                    :description="__('Les transactions apparaîtront ici dès leur création ou mise à jour.')"
                                    icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $payments->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection
