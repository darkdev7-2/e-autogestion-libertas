@extends('layouts.admin')

@php
    $open = $ticket->status === 'open';
    $client = $ticket->user;
    $lastMessage = $ticket->messages->last();
    $lastActivity = $lastMessage && $lastMessage->created_at->gt($ticket->updated_at)
        ? $lastMessage->created_at
        : $ticket->updated_at;
    $zone = config('libertas.timezone_display');
    $priority = in_array($ticket->priority, ['high', 'medium', 'low'], true) ? $ticket->priority : 'low';
@endphp

@section('title', $ticket->subject)
@section('header', $ticket->subject)
@section('inline-feedback', 'yes')

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => __('Tickets Support'), 'url' => route('admin.tickets.index')],
        ['label' => __('Ticket #:id', ['id' => $ticket->id])],
    ]" />
@endsection

@section('page-actions')
    @can('update', $ticket)
        <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $open ? 'closed' : 'open' }}">
            <button type="submit" class="btn {{ $open ? 'btn-outline-secondary' : 'btn-primary' }}">
                <i class="bi bi-{{ $open ? 'lock' : 'unlock' }}" aria-hidden="true"></i>
                {{ __($open ? 'Fermer le ticket' : 'Rouvrir le ticket') }}
            </button>
        </form>
    @endcan
    @if ($open)
        @can('reply', $ticket)
            <a class="btn btn-primary" href="#ticket-reply">
                <i class="bi bi-reply" aria-hidden="true"></i> {{ __('Répondre') }}
            </a>
        @endcan
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-ticket-record.css') }}?v={{ filemtime(public_path('assets/css/admin-ticket-record.css')) }}">
@endpush

@section('content')
    <div class="ticket-record">
        @if (session('success'))
            <x-ui.flash class="mb-0" type="success" :message="session('success')" />
        @endif
        @if (session('error'))
            <x-ui.flash class="mb-0" type="error" :message="session('error')" />
        @endif

        <section class="admin-card ticket-summary" aria-label="{{ __('Informations du ticket') }}">
            <div class="ticket-client">
                <span class="admin-record-icon"><i class="bi bi-person" aria-hidden="true"></i></span>
                <div>
                    <div class="admin-record-meta">{{ __('Client') }}</div>
                    @if ($client && auth()->user()->can('viewClient', $client))
                        <a class="fw-semibold" href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a>
                    @else
                        <strong>{{ $client?->name ?? __('admin_tickets.unavailable_account') }}</strong>
                    @endif
                    @if ($client?->email)
                        <div class="admin-record-meta">{{ $client->email }}</div>
                    @endif
                </div>
            </div>
            <div class="ticket-badges">
                <x-ui.badge :status="$open ? 'active' : 'closed'" :label="__($open ? 'Ouvert' : 'Fermé')" />
                <x-ui.badge :status="$priority" :label="__('admin_tickets.priority.'.$priority)" />
            </div>
            <dl class="ticket-dates">
                <div>
                    <dt>{{ __('Ouvert le') }}</dt>
                    <dd><time datetime="{{ $ticket->created_at->toIso8601String() }}">{{ $ticket->created_at->timezone($zone)->format('d/m/Y · H:i') }}</time></dd>
                </div>
                @if ($lastActivity->ne($ticket->created_at))
                    <div>
                        <dt>{{ __('Dernière activité') }}</dt>
                        <dd><time datetime="{{ $lastActivity->toIso8601String() }}">{{ $lastActivity->timezone($zone)->format('d/m/Y · H:i') }}</time></dd>
                    </div>
                @endif
            </dl>
        </section>

        <div class="ticket-layout">
            <section class="admin-card" aria-labelledby="ticket-conversation-title">
                <div class="ticket-panel-heading">
                    <h2 id="ticket-conversation-title">
                        <span class="admin-record-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span>
                        {{ __('admin_tickets.conversation') }}
                    </h2>
                    @if ($ticket->messages->count() > 1)
                        <a class="btn btn-sm btn-outline-secondary" href="#message-{{ $lastMessage->id }}">
                            {{ __('admin_tickets.last_message') }} <i class="bi bi-arrow-down" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
                @if ($ticket->messages->isEmpty())
                    <p class="admin-record-meta ticket-panel mb-0">{{ __('admin_tickets.no_messages') }}</p>
                @else
                    <ol class="ticket-thread">
                        @foreach ($ticket->messages as $message)
                            @php
                                $author = $message->user;
                                $staff = $author?->isBackofficeUser();
                            @endphp
                            <li id="message-{{ $message->id }}" tabindex="-1" @class(['ticket-message', 'ticket-message-staff' => $staff])>
                                <div class="ticket-message-meta">
                                    <strong>{{ $author?->name ?? __('admin_tickets.unavailable_account') }}</strong>
                                    @if ($author)
                                        <span class="ticket-author-role">{{ __($staff ? 'Back-office' : 'Client') }}</span>
                                    @endif
                                    <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->timezone($zone)->format('d/m/Y · H:i') }}</time>
                                </div>
                                <p class="ticket-message-text">{{ $message->message }}</p>
                                @if ($message->attachment_path)
                                    <a class="ticket-attachment" href="{{ route('admin.tickets.messages.download', $message) }}">
                                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                                        {{ __('admin_tickets.download_attachment') }}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            @if ($open)
                @can('reply', $ticket)
                    <section class="admin-card ticket-compose" id="ticket-reply" tabindex="-1" aria-labelledby="ticket-reply-title">
                        <div class="ticket-panel-heading">
                            <h2 id="ticket-reply-title">
                                <span class="admin-record-icon"><i class="bi bi-reply" aria-hidden="true"></i></span>
                                {{ __('Ajouter une réponse') }}
                            </h2>
                        </div>
                        <form action="{{ route('admin.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data" class="ticket-panel ticket-reply-form">
                            @csrf
                            <div>
                                <label for="ticket-reply-message" class="form-label">
                                    {{ __('Message') }} <span class="required-indicator text-danger" aria-hidden="true">*</span>
                                </label>
                                <textarea id="ticket-reply-message" name="message" rows="4" maxlength="5000" required
                                          @error('message') autofocus aria-invalid="true" aria-describedby="ticket-reply-error" @enderror
                                          class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                                <x-input-error id="ticket-reply-error" :messages="$errors->get('message')" />
                            </div>
                            <div>
                                <label for="ticket-attachment" class="form-label">{{ __('admin_tickets.attachment') }}</label>
                                <input type="file" id="ticket-attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png"
                                       aria-describedby="ticket-attachment-help{{ $errors->has('attachment') ? ' ticket-attachment-error' : '' }}"
                                       @error('attachment') @unless ($errors->has('message')) autofocus @endunless aria-invalid="true" @enderror
                                       class="form-control @error('attachment') is-invalid @enderror">
                                <div class="form-text" id="ticket-attachment-help">{{ __('admin_tickets.attachment_help') }}</div>
                                <x-input-error id="ticket-attachment-error" :messages="$errors->get('attachment')" />
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send" aria-hidden="true"></i> {{ __('admin_tickets.send_reply') }}
                            </button>
                        </form>
                    </section>
                @endcan
            @else
                <section class="admin-card ticket-panel" aria-labelledby="closed-ticket-title">
                    <h2 id="closed-ticket-title" class="h6 mb-0">
                        <i class="bi bi-lock me-1" aria-hidden="true"></i> {{ __('Ticket fermé') }}
                    </h2>
                    @can('update', $ticket)
                        <p class="admin-record-meta mt-2 mb-0">{{ __('Rouvrez le ticket pour pouvoir répondre.') }}</p>
                    @endcan
                </section>
            @endif
        </div>
    </div>
@endsection
