@extends('layouts.admin')

@section('header', __('Tickets Support'))
@section('page-summary', __('Total tickets: :count', ['count' => $tickets->total()]))

@section('breadcrumb')
    <x-breadcrumb :items="[['label' => __('Tickets Support')]]" />
@endsection

@section('content')

    <x-admin.table-panel :label="__('Tickets Support')" :paginator="$tickets->withQueryString()">
        <x-slot:filters>
            @php
                $currentStatus = request('status', 'all');
                $statusTabs = ['open' => __('Open'), 'closed' => __('Closed'), 'all' => __('Tous')];
                $currentTab = in_array($currentStatus, array_keys($statusTabs), true) ? $currentStatus : 'all';
            @endphp
            <nav class="admin-status-links" aria-label="{{ __('Statut') }}">
                @foreach($statusTabs as $state => $text)
                    <a href="{{ route('admin.tickets.index', ['status' => $state]) }}"
                       @class(['btn', 'btn-primary' => $state === $currentTab, 'btn-outline-secondary' => $state !== $currentTab])
                       @if($state === $currentTab) aria-current="page" @endif>{{ $text }}</a>
                @endforeach
            </nav>
        </x-slot:filters>

        <table @class(['table admin-table table-hover align-middle mb-0', 'admin-table-no-results' => $tickets->isEmpty()])>
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('Client') }}</th>
                    <th scope="col">{{ __('Sujet') }}</th>
                    <th scope="col">{{ __('Priorité') }}</th>
                    <th scope="col">{{ __('Statut') }}</th>
                    <th scope="col">{{ __('Ouvert le') }}</th>
                    <th scope="col" class="text-end">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>

                        {{-- ID --}}
                        <td>
                            <span class="text-xs font-bold text-gray-400 font-mono">#{{ $ticket->id }}</span>
                        </td>

                        {{-- Client --}}
                        <td>
                            <div class="flex items-center gap-2.5">
                                <div class="admin-record-icon" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($ticket->user->name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate leading-tight">{{ $ticket->user->name }}</p>
                                    <p class="text-xs text-gray-400 truncate leading-tight">{{ $ticket->user->email }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Sujet --}}
                        <td>
                            <p class="text-sm text-gray-800 font-medium truncate max-w-[260px]">{{ $ticket->subject }}</p>
                        </td>

                        {{-- Priorité --}}
                        <td>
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
                        <td>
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
                        <td>
                            <p class="text-sm text-gray-600 font-medium">{{ $ticket->created_at->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $ticket->created_at->format('H:i') }}</p>
                        </td>

                        {{-- Action --}}
                        <td class="text-end">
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
                        <td colspan="7" class="admin-table-empty">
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
    </x-admin.table-panel>
@endsection
