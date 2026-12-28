@extends('layouts.admin')

@section('header', __('client_import.title'))

@section('breadcrumb')
    <x-breadcrumb :home-url="route('commercial.dashboard')" :items="[
        ['label' => __('commercial.referred_clients'), 'url' => route('commercial.clients.index')],
        ['label' => __('client_import.title')],
    ]" />
@endsection

@section('page-actions')
    <a class="btn btn-outline-secondary" href="{{ route('commercial.clients.import.template') }}">
        <i class="bi bi-download" aria-hidden="true"></i> {{ __('client_import.template') }}
    </a>
@endsection

@section('content')
    @foreach ($errors->all() as $error)
        <x-ui.flash class="mb-3" type="error" :message="$error" />
    @endforeach

    @if (! isset($rows))
        <section class="card admin-form-card mb-4">
            <form action="{{ route('commercial.clients.import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <p>{{ __('client_import.instructions') }}</p>
                    <label class="form-label" for="commercial-import-file">{{ __('client_import.file') }}</label>
                    <input class="form-control @error('file') is-invalid @enderror" type="file" id="commercial-import-file"
                           name="file" accept=".xlsx,.xls" aria-describedby="commercial-import-formats" required>
                    <div class="form-text" id="commercial-import-formats">{{ __('client_import.formats') }}</div>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary" type="submit">{{ __('client_import.preview') }}</button>
                </div>
            </form>
        </section>
    @else
        @php($pages = array_chunk($rows, config('libertas.admin_list_per_page')))
        <section class="admin-card mb-4" aria-labelledby="commercial-import-preview">
            <div class="px-3 py-3 border-bottom">
                <h2 id="commercial-import-preview" class="h6">{{ __('client_import.preview_title') }}</h2>
                <p class="small mb-0">
                    <span class="fw-semibold">{{ trans_choice('client_import.valid_count', $validCount) }}</span>
                    <span class="ms-2">{{ trans_choice('client_import.invalid_count', count($rows) - $validCount) }}</span>
                </p>
            </div>

            @foreach ($pages as $page)
                <ul class="list-group list-group-flush" data-import-page>
                    @foreach ($page as $row)
                        @php($details = $row['details'])
                        @php($types = \App\Models\CommercialClientSubmission::VEHICLE_TYPES)
                        @php($vehicleType = $details['type_vehicule'])
                        <li class="list-group-item px-3 py-3">
                            <div class="row g-2">
                                <div class="col-md-5">
                                    <span class="small text-muted">{{ __('client_import.line', ['line' => $row['number']]) }}</span>
                                    <div class="fw-semibold text-break">{{ \Illuminate\Support\Str::limit(trim($details['last_name'].' '.$details['first_names']), 110) ?: '—' }}</div>
                                    <div class="small text-muted text-break">{{ \Illuminate\Support\Str::limit($details['email'] ?? '', 100) }}</div>
                                    <div class="small text-muted text-break">{{ \Illuminate\Support\Str::limit($details['phone'] ?? '', 30) }}</div>
                                </div>
                                <div class="col-md-3 small text-break">
                                    <div>{{ isset($types[$vehicleType]) ? __($types[$vehicleType]) : \Illuminate\Support\Str::limit($vehicleType ?? '', 48) }}</div>
                                    <div>{{ \Illuminate\Support\Str::limit(trim($details['make'].' '.$details['model']), 110) }}</div>
                                    <div class="fw-medium">{{ \Illuminate\Support\Str::limit($details['immatriculation'] ?? '', 25) }}</div>
                                </div>
                                <div class="col-md-4">
                                    @if ($row['errors'] === [])
                                        <span class="badge text-bg-success">{{ __('client_import.ready') }}</span>
                                    @else
                                        <ul class="small text-danger mb-0 ps-3 text-break">
                                            @foreach (collect($row['errors'])->flatten() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endforeach

            @if (count($pages) > 1)
                <nav class="d-none flex-wrap gap-2 align-items-center border-top px-3 py-2"
                     data-import-pagination aria-label="{{ __('client_import.pagination_label') }}">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-import-prev>{{ __('client_import.previous') }}</button>
                    <span class="small text-muted" role="status" data-import-position></span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-import-next>{{ __('client_import.next') }}</button>
                </nav>
            @endif

            <div class="border-top px-3 py-3">
                <p class="small mb-2">{{ __('client_import.confirm_help') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    @if ($token !== null)
                        <form action="{{ route('commercial.clients.import.confirm') }}" method="POST">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <button class="btn btn-primary" type="submit">{{ trans_choice('client_import.submit', $validCount) }}</button>
                        </form>
                    @endif
                    <a class="btn btn-outline-secondary" href="{{ route('commercial.clients.import.create') }}">{{ __('client_import.change_file') }}</a>
                </div>
            </div>
        </section>
    @endif
@endsection

@if (isset($pages) && count($pages) > 1)
    @push('scripts')
        <script>
            (() => {
                const pages = [...document.querySelectorAll('[data-import-page]')];
                const navigation = document.querySelector('[data-import-pagination]');
                const previous = navigation.querySelector('[data-import-prev]');
                const next = navigation.querySelector('[data-import-next]');
                const status = navigation.querySelector('[data-import-position]');
                const position = @js(__('client_import.page'));
                let current = 0;

                function showPage() {
                    pages.forEach((page, index) => { page.classList.toggle('d-none', index !== current); });
                    previous.disabled = current === 0;
                    next.disabled = current === pages.length - 1;
                    status.textContent = position.replace(':current', current + 1).replace(':total', pages.length);
                }

                previous.addEventListener('click', () => { current--; showPage(); });
                next.addEventListener('click', () => { current++; showPage(); });
                navigation.classList.replace('d-none', 'd-flex');
                showPage();
            })();
        </script>
    @endpush
@endif
