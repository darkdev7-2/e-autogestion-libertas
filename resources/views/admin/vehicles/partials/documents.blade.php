@if ($vehicle->documents->isEmpty())
    <x-ui.empty-state class="admin-record-empty" :title="__('Aucun document')" icon="bi-file-earmark" />
@else
    <p class="vehicle-panel-meta">
        {{ __('Documents valides : :count', ['count' => $vehicle->documents->where('computed_status', 'valid')->count()]) }}
    </p>
    <div class="admin-table-region">
        <table class="table admin-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Document') }}</th>
                    <th scope="col">{{ __('Expiration') }}</th>
                    <th scope="col">{{ __('Statut') }}</th>
                    <th scope="col" class="text-end">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vehicle->documents as $document)
                    @php
                        $type = $document->vehicleDocumentLabel();
                        $title = $document->title ?: $type;
                        [$tone, $status] = match ($document->computed_status) {
                            'archived' => ['secondary', __('Archivé')],
                            'expired' => ['danger', __('Expiré')],
                            'expiring_soon' => ['warning', __('Bientôt expiré')],
                            default => ['success', __('Valide')],
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="vehicle-document">
                                <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                                <div>
                                    <div class="fw-semibold">{{ $title }}</div>
                                    @if ($title !== $type)
                                        <div class="small text-muted">{{ $type }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($document->expiry_date)
                                <time class="vehicle-record-date" datetime="{{ $document->expiry_date->toDateString() }}">
                                    {{ $document->expiry_date->format('d/m/Y') }}
                                </time>
                            @else
                                <span class="text-muted">{{ __('Permanent') }}</span>
                            @endif
                        </td>
                        <td><x-ui.badge :status="$tone" :label="$status" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.documents.show', $document) }}" class="btn btn-sm btn-outline-secondary"
                               aria-label="{{ __('Ouvrir le document :name', ['name' => $title]) }}">
                                {{ __('Ouvrir') }} <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
