@extends('layouts.admin')

@section('header', __('Journaux de notifications'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Journaux de notifications')]]" />
@endsection

@section('content')

    @php
        $channelIcon = [
            'email'     => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
            'sms'       => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
            'whatsapp'  => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        ];
        $channelCls = [
            'email'    => 'bg-blue-50 text-blue-600',
            'sms'      => 'bg-purple-50 text-purple-600',
            'whatsapp' => 'bg-emerald-50 text-emerald-600',
        ];
        $channelLabels = [
            'email'    => __('Email'),
            'sms'      => __('SMS'),
            'whatsapp' => __('WhatsApp'),
        ];
        $statusCls = [
            'sent'    => ['bg-emerald-100 text-emerald-700', 'bg-emerald-500', __('Envoyé')],
            'failed'  => ['bg-red-100 text-red-700',         'bg-red-500',     __('Échoué')],
            'pending' => ['bg-amber-100 text-amber-700',     'bg-amber-500',   __('En attente')],
            'queued'  => ['bg-blue-100 text-blue-700',       'bg-blue-500',    __('En file')],
        ];
    @endphp

    {{-- Filtres --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-5"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        <form method="GET" action="{{ route('admin.notifications.index') }}"
              class="flex flex-wrap gap-3 items-end">

            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Recherche') }}</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="search" name="search" type="text" value="{{ request('search') }}"
                           placeholder="{{ __('Destinataire, sujet...') }}"
                           class="w-full pl-9 pr-4 py-2 text-sm rounded-xl border border-gray-200 bg-gray-50 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>
            </div>

            <div class="w-40">
                <label for="channel" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Canal') }}</label>
                <select id="channel" name="channel"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <option value="">{{ __('Tous') }}</option>
                    <option value="email"    @selected(request('channel') === 'email')>{{ __('Email') }}</option>
                    <option value="sms"      @selected(request('channel') === 'sms')>{{ __('SMS') }}</option>
                    <option value="whatsapp" @selected(request('channel') === 'whatsapp')>{{ __('WhatsApp') }}</option>
                </select>
            </div>

            <div class="w-40">
                <label for="status" class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">{{ __('Statut') }}</label>
                <select id="status" name="status"
                        class="w-full py-2 px-3 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                    <option value="">{{ __('Tous les statuts') }}</option>
                    <option value="sent"    @selected(request('status') === 'sent')>{{ __('Envoyé') }}</option>
                    <option value="failed"  @selected(request('status') === 'failed')>{{ __('Échoué') }}</option>
                    <option value="pending" @selected(request('status') === 'pending')>{{ __('En attente') }}</option>
                    <option value="queued"  @selected(request('status') === 'queued')>{{ __('En file') }}</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-xl transition-colors">
                    {{ __('Appliquer') }}
                </button>
                @if(request()->hasAny(['search', 'channel', 'status']))
                    <a href="{{ route('admin.notifications.index') }}"
                       class="px-4 py-2 text-sm font-semibold text-gray-500 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                        {{ __('Réinitialiser') }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau --}}
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Date') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Canal') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Destinataire') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Sujet') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Détails') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $channel = strtolower((string) ($log->canal ?? 'email'));
                            $iconPath = $channelIcon[$channel] ?? $channelIcon['email'];
                            $iconCls  = $channelCls[$channel] ?? 'bg-gray-50 text-gray-500';
                            $status   = strtolower((string) ($log->statut_envoi ?? $log->status ?? 'sent'));
                            [$sCls, $sDot, $sLabel] = $statusCls[$status] ?? ['bg-gray-100 text-gray-500', 'bg-gray-400', \Illuminate\Support\Str::of($status)->replace('_', ' ')->title()->toString()];
                        @endphp
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- Date --}}
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-gray-700">{{ $log->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y') }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $log->created_at->timezone('Africa/Porto-Novo')->format('H:i') }}</p>
                            </td>

                            {{-- Canal --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center {{ $iconCls }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">{{ $channelLabels[$channel] ?? strtoupper($channel) }}</span>
                                </div>
                            </td>

                            {{-- Destinataire --}}
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-gray-900 leading-tight">
                                    {{ $log->user?->name ?? $log->recipient_email ?? __('—') }}
                                </p>
                                @if($log->recipient_email)
                                    <p class="text-xs text-gray-400 truncate max-w-[180px] mt-0.5">{{ $log->recipient_email }}</p>
                                @endif
                            </td>

                            {{-- Sujet --}}
                            <td class="px-5 py-4 text-sm font-semibold text-gray-800 max-w-[200px]">
                                <span class="line-clamp-2">{{ $log->subject ?? __('—') }}</span>
                            </td>

                            {{-- Statut --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full {{ $sCls }}">
                                    <span class="w-1.5 h-1.5 rounded-full inline-block {{ $sDot }}"></span>
                                    {{ $sLabel }}
                                </span>
                            </td>

                            {{-- Détails --}}
                            <td class="px-5 py-4">
                                @if($log->data)
                                    <span class="text-xs font-mono text-gray-500 max-w-[120px] inline-block truncate"
                                          title="{{ json_encode($log->data) }}">
                                        {{ Str::limit(json_encode($log->data), 30) }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">{{ __('—') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center">
                                        <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-600">{{ __('Aucune notification enregistrée pour l\'instant.') }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ __('Les notifications envoyées et les tentatives de livraison apparaîtront ici.') }}</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $logs->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection
