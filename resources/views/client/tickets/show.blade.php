@extends('layouts.client')

@section('header', '#' . $ticket->id . ' — ' . \Illuminate\Support\Str::limit($ticket->subject, 40))

@section('content')
    @php
        $statusLabel = ['open' => __('Ouvert'), 'closed' => __('Fermé')];
        $prioLabel  = ['high' => __('Haute'), 'medium' => __('Moyenne'), 'low' => __('Basse')];
        $status = $ticket->status ?? 'open';
        $prio   = $ticket->priority ?? 'low';
    @endphp

    <div class="row justify-content-center">
        <div class="col-lg-8">

            {{-- Info ticket --}}
            <div class="card content-card mb-4">
                <div class="card-body d-flex flex-column flex-sm-row align-items-sm-start justify-content-sm-between gap-3">
                    <div>
                        <h5 class="fw-bold mb-1">{{ $ticket->subject }}</h5>
                        <p class="small text-muted mb-0">
                            {{ __('Créé') }} {{ $ticket->created_at->diffForHumans() }}
                            — {{ $ticket->messages->count() }} {{ __('message(s)') }}
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                        <x-ui.badge :status="$status" :label="$statusLabel[$status] ?? ucfirst($status)" />
                        <x-ui.badge :status="$prio" :label="__('Priorité') . ' ' . ($prioLabel[$prio] ?? ucfirst($prio))" />
                    </div>
                </div>
            </div>

            {{-- Fil de discussion --}}
            <div class="d-flex flex-column gap-3 mb-4">
                @foreach($ticket->messages as $message)
                    @php $isMe = $message->user_id === auth()->id(); @endphp
                    <div class="d-flex {{ $isMe ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="card {{ $isMe ? 'bg-primary text-white border-0' : 'content-card' }}" style="max-width:85%;">
                            <div class="card-body py-3 px-4">
                                <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                                    <span class="small fw-bold {{ $isMe ? 'text-white text-opacity-75' : 'text-muted' }}">{{ $message->user->name }}</span>
                                    <span class="small {{ $isMe ? 'text-white text-opacity-50' : 'text-muted' }}">{{ $message->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <p class="mb-0" style="white-space:pre-line;">{{ $message->message }}</p>
                                @if($message->attachment_path)
                                    <div class="pt-2 mt-2 border-top {{ $isMe ? 'border-white border-opacity-25' : '' }}">
                                        <a href="{{ route('tickets.messages.download', $message) }}" target="_blank"
                                           class="small fw-semibold {{ $isMe ? 'text-white' : 'text-primary' }}">
                                            <i class="bi bi-paperclip me-1"></i>{{ __('Pièce jointe') }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Réponse / Fermé --}}
            @if($ticket->status === 'open')
                <div class="card content-card">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="bi bi-reply-fill text-primary small"></i>
                        <h6 class="card-title mb-0 fw-bold">{{ __('Répondre') }}</h6>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <textarea name="message" rows="3" required
                                          class="form-control @error('message') is-invalid @enderror"
                                          placeholder="{{ __('Votre message…') }}"></textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                <label for="reply-attachment" class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
                                    <span class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-paperclip me-1"></i>{{ __('Joindre un fichier') }}
                                    </span>
                                    <span id="reply-attachment-name" class="small text-primary fw-semibold"></span>
                                    <input id="reply-attachment" type="file" name="attachment" class="d-none"
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           onchange="document.getElementById('reply-attachment-name').textContent = this.files[0]?.name ?? ''">
                                </label>
                                @error('attachment')<div class="text-danger small">{{ $message }}</div>@enderror
                                <button type="submit" class="btn btn-primary fw-bold ms-auto">{{ __('Envoyer') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="alert alert-secondary d-flex align-items-center gap-2">
                    <i class="bi bi-lock-fill flex-shrink-0"></i>
                    {{ __('Ce ticket est fermé — vous ne pouvez plus y répondre.') }}
                </div>
            @endif

            <div class="text-center mt-4">
                <a href="{{ route('tickets.index') }}" class="text-muted small fw-semibold">← {{ __('Retour à mes demandes') }}</a>
            </div>
        </div>
    </div>
@endsection
