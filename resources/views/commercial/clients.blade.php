@extends('layouts.admin')

@section('header', __($overview ? 'commercial.overview' : 'commercial.dashboard'))

@section('page-actions')
    @can('registerReferredClient', \App\Models\User::class)
        <a href="{{ route('commercial.clients.import.create') }}" class="btn btn-outline-secondary">
            <i class="bi bi-upload" aria-hidden="true"></i> {{ __('client_import.title') }}
        </a>
        <a href="{{ route('commercial.clients.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('commercial.register_client') }}
        </a>
    @endcan
    @if ($overview && $pendingSubmissions > 0)
        <a href="{{ route('commercial.submissions.index', ['status' => 'pending']) }}" class="btn btn-outline-secondary">
            <i class="bi bi-clock" aria-hidden="true"></i> {{ trans_choice('commercial.pending_submissions', $pendingSubmissions) }}
        </a>
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/commercial-workspace.css') }}?v={{ filemtime(public_path('assets/css/commercial-workspace.css')) }}">
@endpush

@section('content')
    @if ($overview)
        <section class="admin-card commercial-invitation" aria-labelledby="commercial-share-title">
            <div>
                <h2 id="commercial-share-title">
                    <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('commercial.share') }}
                </h2>
                <p id="commercial-share-help">{{ __('commercial.share_description') }}</p>
                <div class="commercial-invitation-code">
                    <span>{{ __('commercial.code') }}</span>
                    <code>{{ $commercial->commercial_code }}</code>
                </div>
            </div>
            <div class="commercial-invitation-share">
                <label for="commercial-link" class="form-label fw-medium">{{ __('commercial.registration_link') }}</label>
                <div class="commercial-invitation-control">
                    <input id="commercial-link" type="url" class="form-control" readonly
                           aria-describedby="commercial-share-help"
                           value="{{ route('client.register', ['commercial' => $commercial->commercial_code]) }}">
                    <button type="button" id="copy-commercial-link" class="btn btn-primary" hidden>
                        <i class="bi bi-copy" aria-hidden="true"></i> {{ __('commercial.copy') }}
                    </button>
                </div>
                <div id="commercial-copy-feedback" class="commercial-copy-feedback" role="status"></div>
            </div>
        </section>
        @push('scripts')
            <script>
                const copyButton = document.getElementById('copy-commercial-link');
                copyButton.hidden = false;
                copyButton.addEventListener('click', async () => {
                    const link = document.getElementById('commercial-link');
                    const feedback = document.getElementById('commercial-copy-feedback');

                    try {
                        await navigator.clipboard.writeText(link.value);
                        feedback.textContent = @js(__('commercial.copied'));
                    } catch {
                        link.focus();
                        link.select();
                        feedback.textContent = @js(__('commercial.select_link'));
                    }
                });
            </script>
        @endpush
    @endif

    <section class="commercial-results" aria-labelledby="commercial-results-title">
        @unless ($overview)
            <h2 id="commercial-results-title">{{ __('commercial.signup_tracking') }}</h2>
            @include('commercial.filters')
        @endunless

        <x-admin.metric-grid class="commercial-metrics mb-0" :items="[
            [__('commercial.metrics.registered'), $totals->registered_count, 'person-plus'],
            [__('commercial.metrics.activated'), $totals->activated_count, 'car-front'],
            [__('commercial.metrics.paying'), $totals->paying_count, 'credit-card'],
        ]" />

        @if ($overview)
            <div class="commercial-results-heading">
                <h2 id="commercial-results-title">{{ __('commercial.recent_signups') }}</h2>
                <a href="{{ route('commercial.clients.index') }}" class="btn btn-outline-secondary btn-sm">
                    {{ __('commercial.all_referred_clients') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        @endif

        <x-admin.table-panel :label="__('commercial.referred_clients')" :paginator="$overview ? null : $clients">
            @if ($clients->isEmpty())
                <x-ui.empty-state class="py-4" :title="__($overview ? 'commercial.no_signups' : 'commercial.empty_clients')" icon="bi-people" />
            @else
                <table class="table admin-table table-hover align-middle mb-0" aria-labelledby="commercial-results-title">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('commercial.client') }}</th>
                            <th scope="col">{{ __('commercial.progress') }}</th>
                            <th scope="col">{{ __('commercial.registered_at') }}</th>
                            <th scope="col">{{ __('commercial.source') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clients as $client)
                            @php($registeredAt = $client->registered_at->tz(config('libertas.timezone_display')))
                            <tr>
                                <th scope="row">
                                    <a class="fw-semibold" href="{{ route('commercial.clients.show', $client->client_id) }}"
                                       aria-label="{{ __('commercial.view_client', ['name' => $client->client_name]) }}">{{ $client->client_name }}</a>
                                </th>
                                <td>@include('commercial.client-progress', ['attribution' => $client])</td>
                                <td><time datetime="{{ $registeredAt->toDateString() }}">{{ $registeredAt->format('d/m/Y') }}</time></td>
                                <td>{{ __('commercial.sources.'.$client->source) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.table-panel>
        <p class="admin-record-meta mb-0">{{ __('commercial.activation_help') }}</p>
    </section>
@endsection
