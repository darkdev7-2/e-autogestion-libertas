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
    @endphp

    <x-admin.table-panel :label="__('Paiements')" :paginator="$payments->withQueryString()">
        <table @class(['table admin-table table-hover align-middle mb-0', 'admin-table-no-results' => $payments->isEmpty()])>
            <thead>
                <tr>
                    <th scope="col">{{ __('Client') }}</th>
                    <th scope="col">{{ __('Référence') }}</th>
                    <th scope="col">{{ __('Passerelle') }}</th>
                    <th scope="col" class="text-end">{{ __('Montant') }}</th>
                    <th scope="col">{{ __('Statut') }}</th>
                    <th scope="col">{{ __('Créé le') }}</th>
                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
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
                        $paymentMethod = $payment->paymentMethodLabel();
                    @endphp
                    <tr>

                        {{-- Client --}}
                        <td>
                            <div class="flex items-center gap-2.5">
                                <div class="admin-record-icon" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($payment->user?->name ?? 'NA', 0, 2)) }}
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
                        <td>
                            <p class="text-sm font-bold text-gray-800 font-mono">
                                {{ $payment->transaction_ref ?? 'PAY-' . $payment->id }}
                            </p>
                            @if($payment->description)
                                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-[160px]">{{ $payment->description }}</p>
                            @endif
                        </td>

                        {{-- Passerelle --}}
                        <td>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase {{ $gatewayCls }}">
                                {{ $payment->gateway ?? '—' }}
                            </span>
                            @if($paymentMethod !== null)
                                <p class="text-xs text-gray-400 mt-1">{{ $paymentMethod }}</p>
                            @endif
                        </td>

                        {{-- Montant --}}
                        <td class="text-end">
                            <p class="text-sm font-bold text-gray-900">
                                {{ number_format((float) $payment->amount, 0, ',', ' ') }}
                                <span class="text-xs font-semibold text-gray-400">{{ $payment->currency }}</span>
                            </p>
                        </td>

                        {{-- Statut --}}
                        <td>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full {{ $statusCls }}">
                                <span class="w-1.5 h-1.5 rounded-full inline-block {{ $dotCls }}"></span>
                                {{ $statusLabel }}
                            </span>
                        </td>

                        {{-- Date --}}
                        <td>
                            <p class="text-sm text-gray-600 font-medium">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $payment->created_at->timezone('Africa/Porto-Novo')->format('H:i') }}</p>
                        </td>

                        {{-- Action --}}
                        <td class="text-end">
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
                        <td colspan="7" class="admin-table-empty">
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
    </x-admin.table-panel>
@endsection
