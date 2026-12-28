<dl class="admin-metrics mb-0">
    @foreach ([
        'registered_count' => ['registered', 'people'],
        'activated_count' => ['activated', 'person-check'],
        'paying_count' => ['paying', 'credit-card'],
        'receipts' => ['receipts', 'cash-stack'],
    ] as $field => [$metric, $icon])
        <div class="admin-card admin-metric">
            <dt class="d-flex align-items-center flex-wrap gap-2">
                <span class="admin-record-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                {{ __($metric === 'registered' ? 'commercial.referred_clients' : 'commercial.metrics.'.$metric) }}
            </dt>
            <dd class="text-break">{{ number_format($totals->$field, 0, ',', ' ') }}@if ($field === 'receipts') <span class="small">FCFA</span>@endif</dd>
        </div>
    @endforeach
</dl>

<details class="admin-record-meta mt-2">
    <summary class="link-primary">{{ __('commercial.metric_definitions') }}</summary>
    <p class="mt-2 mb-0">{{ __('commercial.activation_help') }} {{ __('commercial.receipts_help') }}</p>
</details>
