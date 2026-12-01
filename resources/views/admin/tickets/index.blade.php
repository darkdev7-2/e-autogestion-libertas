@extends('layouts.admin')

@section('header', __('Support Client'))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Tickets Support')]]" />
@endsection

@section('content')

    {{-- En-tête --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('Tickets Support') }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ __('Total tickets: :count', ['count' => $tickets->total()]) }}
            </p>
        </div>
    </div>

    {{-- Onglets statut --}}
    <div class="flex items-center gap-2 mb-5">
        @php
            $currentStatus = request('status', 'open');
        @endphp

        <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold border transition-all
                  {{ $currentStatus !== 'closed' && $currentStatus !== 'all'
                      ? 'bg-green-600 text-white border-green-600 shadow-sm shadow-green-200'
                      : 'bg-white text-gray-500 border-gray-200 hover:border-green-300 hover:text-green-700' }}">
            <span class="w-2 h-2 rounded-full {{ $currentStatus !== 'closed' && $currentStatus !== 'all' ? 'bg-white' : 'bg-green-500' }} inline-block"></span>
            {{ __('Open') }}
        </a>

        <a href="{{ route('admin.tickets.index', ['status' => 'closed']) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold border transition-all
                  {{ $currentStatus === 'closed'
                      ? 'bg-gray-700 text-white border-gray-700 shadow-sm'
                      : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400 hover:text-gray-700' }}">
            <span class="w-2 h-2 rounded-full {{ $currentStatus === 'closed' ? 'bg-gray-300' : 'bg-gray-400' }} inline-block"></span>
            {{ __('Closed') }}
        </a>

        <a href="{{ route('admin.tickets.index', ['status' => 'all']) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold border transition-all
                  {{ $currentStatus === 'all'
                      ? 'bg-blue-600 text-white border-blue-600 shadow-sm shadow-blue-200'
                      : 'bg-white text-gray-500 border-gray-200 hover:border-blue-300 hover:text-blue-700' }}">
            {{ __('Tous') }}
        </a>
    </div>

    {{-- Tableau --}}
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
         style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 w-16">#</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Client') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Sujet') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Priorité') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Statut') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Ouvert le') }}</th>
                        <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider text-gray-400 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr class="border-b border-gray-50 hover:bg-blue-50/30 transition-colors duration-100">

                            {{-- ID --}}
                            <td class="px-5 py-4">
                                <span class="text-xs font-bold text-gray-400 font-mono">#{{ $ticket->id }}</span>
                            </td>

                            {{-- Client --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                                         style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                                        {{ strtoupper(substr($ticket->user->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate leading-tight">{{ $ticket->user->name }}</p>
                                        <p class="text-xs text-gray-400 truncate leading-tight">{{ $ticket->user->email }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- Sujet --}}
                            <td class="px-5 py-4">
                                <p class="text-sm text-gray-800 font-medium truncate max-w-[260px]">{{ $ticket->subject }}</p>
                            </td>

                            {{-- Priorité --}}
                            <td class="px-5 py-4">
                                @if($ticket->priority === 'high')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-red-100 text-red-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>{{ __('Haute') }}
                                    </span>
                                @elseif($ticket->priority === 'medium')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span>{{ __('Moyenne') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-blue-100 text-blue-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>{{ __('Basse') }}
                                    </span>
                                @endif
                            </td>

                            {{-- Statut --}}
                            <td class="px-5 py-4">
                                @if($ticket->status === 'open')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>{{ __('Ouvert') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-gray-100 text-gray-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>{{ __('Fermé') }}
                                    </span>
                                @endif
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-4">
                                <p class="text-sm text-gray-600 font-medium">{{ $ticket->created_at->format('d/m/Y') }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $ticket->created_at->format('H:i') }}</p>
                            </td>

                            {{-- Action --}}
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.tickets.show', $ticket) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition-colors border border-blue-100">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    {{ __('Gérer') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <x-ui.empty-state
                                    class="py-2"
                                    :title="__('Aucun ticket trouvé')"
                                    :description="__(\"Il n'y a aucun ticket correspondant au filtre sélectionné.\")"
                                    icon="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $tickets->withQueryString()->links() }}
            </div>
        @endif
    </div>

@endsection
