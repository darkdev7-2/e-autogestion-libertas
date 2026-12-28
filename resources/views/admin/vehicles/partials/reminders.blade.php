@if ($vehicle->reminders->isEmpty())
    <x-ui.empty-state class="admin-record-empty" :title="__('Aucun rappel programmé.')" icon="bi-clock" />
@else
    @php
        $reminderTypes = [
            'expiry_warning_30d' => 'J−30',
            'expiry_warning_7d' => 'J−7',
            'expiry_warning_1d' => 'J−1',
            'expiry_today' => __('Jour J'),
            'expiry_overdue_3d' => 'J+3',
        ];
    @endphp
    <div class="admin-table-region">
        <table class="table admin-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Date prévue') }}</th>
                    <th scope="col">{{ __('Type') }}</th>
                    <th scope="col">{{ __('Document') }}</th>
                    <th scope="col">{{ __('Statut') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vehicle->reminders as $reminder)
                    <tr>
                        <td>
                            <time class="vehicle-record-date" datetime="{{ $reminder->due_date->toDateString() }}">
                                {{ $reminder->due_date->format('d/m/Y') }}
                            </time>
                            @if ($reminder->due_date->format('H:i') !== '00:00')
                                <div class="small text-muted">{{ $reminder->due_date->format('H:i') }}</div>
                            @endif
                        </td>
                        <td>{{ $reminderTypes[$reminder->type] ?? __(\Illuminate\Support\Str::headline($reminder->type)) }}</td>
                        <td>{{ $reminder->document?->title ?: ($reminder->document?->vehicleDocumentLabel() ?? '—') }}</td>
                        <td><x-ui.badge :status="$reminder->status ?? 'pending'" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
