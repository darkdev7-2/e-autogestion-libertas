@extends('layouts.admin')

@section('header', __('Ticket #:id', ['id' => $ticket->id]))

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tickets Support'), 'url' => route('admin.tickets.index')],
        ['label' => '#' . $ticket->id . ' — ' . \Illuminate\Support\Str::limit($ticket->subject, 40)],
    ]" />
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ================================================================
             COLONNE PRINCIPALE : fil de conversation
             ================================================================ --}}
        <div class="lg:col-span-2 flex flex-col gap-4">

            {{-- Fil de messages --}}
            <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-100">
                    <div class="w-7 h-7 rounded-lg bg-violet-50 flex items-center justify-center">
                        <svg class="w-4 h-4 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">{{ $ticket->subject }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">{{ __('Messages: :count', ['count' => $ticket->messages->count()]) }}</p>
                    </div>
                </div>

                <div class="p-5 space-y-5">
                    @foreach($ticket->messages as $message)
                        @php
                            $author             = $message->user;
                            $authorIsBackoffice = $author->isBackofficeUser();
                            $isMine             = $message->user_id === auth()->id();
                        @endphp

                        <div class="flex gap-3 {{ $isMine ? 'flex-row-reverse' : '' }}">

                            {{-- Avatar --}}
                            <div class="flex-shrink-0 w-8 h-8 rounded-xl flex items-center justify-center text-white text-[11px] font-bold shadow-sm"
                                 style="{{ $authorIsBackoffice
                                     ? 'background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);'
                                     : 'background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);' }}">
                                {{ strtoupper(substr($author->name, 0, 2)) }}
                            </div>

                            {{-- Bulle --}}
                            <div class="flex-1 max-w-lg {{ $isMine ? 'items-end' : 'items-start' }} flex flex-col gap-1">
                                <div class="flex items-center gap-2 {{ $isMine ? 'flex-row-reverse' : '' }}">
                                    <span class="text-xs font-bold text-gray-800">{{ $author->name }}</span>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full
                                                 {{ $authorIsBackoffice ? 'bg-blue-100 text-blue-700' : 'bg-indigo-100 text-indigo-700' }}">
                                        {{ $authorIsBackoffice ? __('Back-office') : __('Client') }}
                                    </span>
                                    <span class="text-[10px] text-gray-400">{{ $message->created_at->diffForHumans() }}</span>
                                </div>

                                <div class="px-4 py-3 rounded-2xl text-sm leading-relaxed
                                            {{ $isMine
                                                ? 'bg-blue-600 text-white rounded-tr-sm'
                                                : 'bg-gray-100 text-gray-800 rounded-tl-sm' }}">
                                    {{ $message->message }}
                                </div>

                                @if($message->attachment_path)
                                    <a href="{{ route('admin.tickets.messages.download', $message) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl border transition-colors
                                              {{ $isMine
                                                  ? 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100'
                                                  : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                        </svg>
                                        {{ __('Pièce jointe') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Zone de réponse --}}
            @if($ticket->status === 'open')
                <div class="bg-white rounded-2xl border border-gray-100 p-5"
                     style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
                    <h3 class="text-sm font-bold text-gray-900 mb-4">{{ __('Ajouter une réponse') }}</h3>
                    <form action="{{ route('admin.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <textarea name="message" rows="4"
                                      class="w-full text-sm rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition resize-none"
                                      placeholder="{{ __('Votre réponse...') }}" required></textarea>
                            <x-input-error :messages="$errors->get('message')" class="mt-1" />
                        </div>
                        <div class="mb-4">
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">
                                {{ __('Pièce jointe (PDF, image — max 5 Mo)') }}
                            </label>
                            <input type="file" name="attachment"
                                   class="block w-full text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-200 rounded-xl cursor-pointer bg-gray-50 transition"
                                   accept=".pdf,.jpg,.jpeg,.png">
                            <x-input-error :messages="$errors->get('attachment')" class="mt-1" />
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors"
                                    style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.25);">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                                {{ __('Envoyer') }}
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="bg-gray-50 border border-gray-200 rounded-2xl px-5 py-6 text-center">
                    <div class="w-10 h-10 rounded-xl bg-gray-200 flex items-center justify-center mx-auto mb-2">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-600">{{ __('Ticket fermé') }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ __('Rouvrez le ticket pour pouvoir répondre.') }}</p>
                </div>
            @endif
        </div>

        {{-- ================================================================
             COLONNE DROITE : informations + actions
             ================================================================ --}}
        <div class="flex flex-col gap-4">

            {{-- Statut + Priorité --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">{{ __('Informations') }}</h3>

                <dl class="space-y-4">
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Sujet') }}</dt>
                        <dd class="text-sm font-semibold text-gray-900">{{ $ticket->subject }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1.5">{{ __('Client') }}</dt>
                        <dd class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                                 style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);">
                                {{ strtoupper(substr($ticket->user->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $ticket->user->name }}</p>
                                <p class="text-xs text-gray-400 truncate">{{ $ticket->user->email }}</p>
                            </div>
                        </dd>
                    </div>

                    <div class="flex gap-4">
                        <div class="flex-1">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1.5">{{ __('Priorité') }}</dt>
                            <dd>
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
                            </dd>
                        </div>
                        <div class="flex-1">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1.5">{{ __('Statut') }}</dt>
                            <dd>
                                @if($ticket->status === 'open')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-green-100 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>{{ __('Ouvert') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-gray-100 text-gray-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>{{ __('Fermé') }}
                                    </span>
                                @endif
                            </dd>
                        </div>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Ouvert le') }}</dt>
                        <dd class="text-sm text-gray-700 font-medium">{{ $ticket->created_at->format('d/m/Y · H:i') }}</dd>
                    </div>

                    @if($ticket->updated_at->ne($ticket->created_at))
                    <div>
                        <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ __('Dernière activité') }}</dt>
                        <dd class="text-sm text-gray-700">{{ $ticket->updated_at->diffForHumans() }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            {{-- Actions --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5"
                 style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">

                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">{{ __('Actions') }}</h3>

                <form action="{{ route('admin.tickets.status', $ticket) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    @if($ticket->status === 'open')
                        <input type="hidden" name="status" value="closed">
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 py-2.5 px-4 text-sm font-semibold rounded-xl border border-gray-200 text-gray-700 bg-gray-50 hover:bg-gray-100 transition-colors">
                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            {{ __('Fermer le ticket') }}
                        </button>
                    @else
                        <input type="hidden" name="status" value="open">
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 py-2.5 px-4 text-sm font-semibold rounded-xl text-white transition-colors"
                                style="background: linear-gradient(135deg, #059669 0%, #047857 100%); box-shadow: 0 4px 12px rgba(5,150,105,0.25);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                            </svg>
                            {{ __('Rouvrir le ticket') }}
                        </button>
                    @endif
                </form>

                <a href="{{ route('admin.tickets.index') }}"
                   class="mt-2 w-full flex items-center justify-center gap-2 py-2.5 px-4 text-sm font-semibold rounded-xl text-gray-500 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    {{ __('Retour à la liste') }}
                </a>
            </div>
        </div>
    </div>
@endsection
