@extends('layouts.admin')

@section('header', __('Véhicule :registration', ['registration' => strtoupper($vehicle->immatriculation)]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Véhicules'), 'url' => route('admin.vehicles.index')],
        ['label' => strtoupper($vehicle->immatriculation)],
    ]" />
@endsection

@section('content')
    @php
        $isActive = $vehicle->statut === 'actif';

        $docTypeIcon = [
            'assurance'          => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            'carte_grise'        => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
            'visite_technique'   => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            'tvm'                => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
            'permis'             => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        ];
        $docTypeColor = [
            'assurance'        => 'bg-blue-50 text-blue-600',
            'carte_grise'      => 'bg-purple-50 text-purple-600',
            'visite_technique' => 'bg-emerald-50 text-emerald-600',
            'tvm'              => 'bg-amber-50 text-amber-600',
            'permis'           => 'bg-rose-50 text-rose-600',
        ];
        $docStatusCls = [
            'valid'          => ['bg-emerald-100 text-emerald-700', __('Valide')],
            'expiring_soon'  => ['bg-amber-100 text-amber-700',   __('Bientôt expiré')],
            'expired'        => ['bg-red-100 text-red-700',       __('Expiré')],
        ];
        $reminderTypeLbl = [
            'expiry_warning_30d' => 'J−30',
            'expiry_warning_7d'  => 'J−7',
            'expiry_warning_1d'  => 'J−1',
            'expiry_today'       => __('Jour J'),
            'expiry_overdue_3d'  => 'J+3',
        ];
        $reminderStatusCls = [
            'pending'   => 'bg-amber-100 text-amber-700',
            'queued'    => 'bg-blue-100 text-blue-700',
            'sent'      => 'bg-emerald-100 text-emerald-700',
            'failed'    => 'bg-red-100 text-red-700',
            'cancelled' => 'bg-gray-100 text-gray-500',
        ];
    @endphp

    {{-- Flash --}}
    @if(session('success'))
        <div class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 mb-5 text-sm font-medium">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Hero banner --}}
    <div class="rounded-2xl mb-5 overflow-hidden"
         style="background: linear-gradient(135deg, #0f1623 0%, #1e3a5f 100%); box-shadow: 0 4px 20px rgba(0,0,0,0.15);">
        <div class="px-6 py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white font-bold text-lg flex-shrink-0"
                     style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l1 1h1m8-1h4l1-1 1-1v-3l-2-3H13v8z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-blue-300 text-xs font-bold uppercase tracking-widest mb-0.5">Immatriculation</p>
                    <p class="text-white text-2xl font-extrabold font-mono tracking-wide">
                        {{ strtoupper($vehicle->immatriculation) }}
                    </p>
                    <p class="text-blue-200/70 text-sm mt-0.5">
                        {{ $vehicle->make }} {{ $vehicle->model }}
                        @if($vehicle->year) · {{ $vehicle->year }}@endif
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                @if($isActive)
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        {{ __('Actif') }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-gray-500/20 text-gray-400 border border-gray-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                        {{ __('Archivé') }}
                    </span>
                @endif
                <a href="{{ route('admin.vehicles.edit', $vehicle) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl text-white transition-colors"
                   style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    {{ __('Modifier') }}
                </a>
            </div>
        </div>

        {{-- KPI strip --}}
        <div class="grid grid-cols-3 border-t border-white/10">
            <div class="px-6 py-4 text-center">
                <p class="text-2xl font-extrabold text-white">{{ $vehicle->documents->count() }}</p>
                <p class="text-xs text-blue-300/70 font-semibold uppercase tracking-wide mt-0.5">{{ __('Documents') }}</p>
            </div>
            <div class="px-6 py-4 text-center border-x border-white/10">
                <p class="text-2xl font-extrabold text-white">{{ $vehicle->reminders->count() }}</p>
                <p class="text-xs text-blue-300/70 font-semibold uppercase tracking-wide mt-0.5">{{ __('Rappels') }}</p>
            </div>
            <div class="px-6 py-4 text-center">
                <p class="text-2xl font-extrabold text-white">{{ $vehicle->partners->count() }}</p>
                <p class="text-xs text-blue-300/70 font-semibold uppercase tracking-wide mt-0.5">{{ __('Partenaires') }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">

        {{-- Colonne gauche : Infos + Actions --}}
        <div class="space-y-5">

            {{-- Informations --}}
            <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="flex items-center gap-2 px-5 py-4 border-b border-gray-100">
                    <div class="w-6 h-6 rounded-md bg-blue-50 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-gray-900">{{ __('Informations') }}</h3>
                </div>
                <dl class="divide-y divide-gray-50">
                    @foreach([
                        [__('Propriétaire'),    $vehicle->user?->name ?? __('Orphelin')],
                        [__('Marque'),          $vehicle->make ?? __('—')],
                        [__('Modèle'),          $vehicle->model ?? __('—')],
                        [__('Type'),            $vehicle->type_vehicule ? __($vehicle->type_vehicule) : __('—')],
                        [__('Année'),           $vehicle->year ?? __('—')],
                        [__('Chassis (VIN)'),   $vehicle->numero_chassis ?? __('Non renseigné')],
                    ] as [$label, $value])
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide">{{ $label }}</dt>
                            <dd class="text-sm font-semibold text-gray-800 text-right font-mono max-w-[60%] break-all">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Actions --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <h3 class="text-sm font-bold text-gray-900 mb-4">{{ __('Actions') }}</h3>
                <div class="space-y-2.5">
                    <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}"
                       class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors"
                       style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.25);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Ajouter un document
                    </a>

                    @if($isActive)
                        <form action="{{ route('admin.vehicles.destroy', $vehicle) }}" method="POST"
                              onsubmit="return confirm('{{ __('Archiver ce véhicule arrêtera les rappels. Confirmer ?') }}')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8l1 12a2 2 0 002 2h8a2 2 0 002-2L19 8"/>
                                </svg>
                                {{ __('Archiver le véhicule') }}
                            </button>
                        </form>
                    @else
                        <button disabled
                                class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-semibold text-gray-400 bg-gray-50 border border-gray-200 rounded-xl cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                            </svg>
                            {{ __('Véhicule archivé') }}
                        </button>
                    @endif
                </div>
            </div>

            {{-- Partenaires assignés --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-6 h-6 rounded-md bg-indigo-50 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-gray-900">{{ __('Partenaires') }}</h3>
                </div>

                @forelse($vehicle->partners as $partner)
                    <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                        <span class="text-sm font-semibold text-gray-800">{{ $partner->name }}</span>
                        <form action="{{ route('admin.vehicles.partners.destroy', [$vehicle, $partner]) }}" method="POST">
                            @csrf @method('DELETE')
                            <button class="text-xs font-semibold text-red-500 hover:text-red-700 transition-colors">
                                {{ __('Révoquer') }}
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 mb-3">{{ __('Aucun partenaire assigné.') }}</p>
                @endforelse

                @if($availablePartners->isNotEmpty())
                    <form action="{{ route('admin.vehicles.partners.store', $vehicle) }}" method="POST"
                          class="flex gap-2 mt-3">
                        @csrf
                        <select name="partner_id"
                                class="flex-1 text-xs border border-gray-200 rounded-lg px-2.5 py-1.5 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">{{ __('Assigner un partenaire…') }}</option>
                            @foreach($availablePartners as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="px-3 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                            +
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Colonne droite : Documents + Rappels --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Documents --}}
            <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-md bg-emerald-50 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-gray-900">{{ __('Documents') }}</h3>
                    </div>
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-full">
                        {{ __('Documents valides : :count', ['count' => $vehicle->documents->where('computed_status', 'valid')->count()]) }}
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Type') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Titre') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Expiration') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vehicle->documents as $doc)
                                @php
                                    $typeKey  = $doc->type ?? 'autre';
                                    $iconPath = $docTypeIcon[$typeKey] ?? 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
                                    $iconCls  = $docTypeColor[$typeKey] ?? 'bg-gray-50 text-gray-500';
                                    [$sCls, $sLabel] = match ($doc->computed_status) {
                                        'archived' => ['bg-gray-100 text-gray-500', __('Archivé')],
                                        'expired' => ['bg-red-100 text-red-700', __('Expiré')],
                                        'expiring_soon' => ['bg-amber-100 text-amber-700', __('Bientôt expiré')],
                                        default => ['bg-emerald-100 text-emerald-700', __('Valide')],
                                    };
                                @endphp
                                <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-lg flex items-center justify-center {{ $iconCls }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/>
                                                </svg>
                                            </div>
                                            <span class="text-xs font-semibold text-gray-700 capitalize">
                                                {{ __($typeKey) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-sm font-semibold text-gray-800">{{ $doc->title ?? __('—') }}</td>
                                    <td class="px-5 py-4">
                                        @if($doc->expiry_date)
                                            <span class="text-sm font-semibold text-gray-700">
                                                {{ \Carbon\Carbon::parse($doc->expiry_date)->format('d/m/Y') }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400 font-medium">{{ __('Permanent') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-1 rounded-full {{ $sCls }}">
                                            {{ $sLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('admin.documents.show', $doc) }}"
                                           class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                                            {{ __('Voir') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-14 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="w-12 h-12 rounded-2xl bg-gray-100 flex items-center justify-center">
                                                <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-gray-600">{{ __('Aucun document') }}</p>
                                                <p class="text-xs text-gray-400 mt-0.5">{{ __('Ajoutez un document pour activer les rappels.') }}</p>
                                            </div>
                                            <a href="{{ route('documents.create', ['vehicle_id' => $vehicle->id]) }}"
                                               class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                                                {{ __('Ajouter un document') }} →
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Rappels --}}
            <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                <div class="flex items-center gap-2 px-5 py-4 border-b border-gray-100">
                    <div class="w-6 h-6 rounded-md bg-amber-50 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-gray-900">{{ __('Rappels programmés') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Date prévue') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Type') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Document') }}</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vehicle->reminders as $reminder)
                                @php
                                    $rStatus = $reminder->status ?? 'pending';
                                    $rStatusCls = $reminderStatusCls[$rStatus] ?? 'bg-gray-100 text-gray-500';
                                @endphp
                                <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors">
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-semibold text-gray-700">{{ $reminder->due_date->format('d/m/Y') }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $reminder->due_date->format('H:i') }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                                            {{ $reminderTypeLbl[$reminder->type] ?? ucfirst(str_replace('_', ' ', $reminder->type)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm font-semibold text-gray-700">
                                        {{ $reminder->document?->title ?? __('—') }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full {{ $rStatusCls }}">
                                            {{ __($rStatus) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-sm text-gray-400 font-medium">
                                        {{ __('Aucun rappel programmé. (Calcul automatique actif)') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
