@php
    $granted = $sponsorship->reward_awarded;
    $snapshot = $granted ? $sponsorship->reward_snapshot : $preview;
    $bonuses = collect(data_get($snapshot, 'rewards', []))
        ->filter(fn ($bonus) => is_array($bonus) && filled($bonus['label'] ?? null));
    $plan = data_get($snapshot, 'plan_label');
@endphp

@if ($granted || $bonuses->isNotEmpty())
    <span class="fw-semibold">{{ __($granted ? 'admin_referrals.bonus_granted' : 'admin_referrals.bonus_preview') }}</span>
    @if ($plan)
        <div class="admin-record-meta">{{ __($plan) }}</div>
    @endif
    @if ($bonuses->isNotEmpty())
        <ul class="referral-bonuses">
            @foreach ($bonuses as $bonus)
                <li>{{ $bonus['label'] }}</li>
            @endforeach
        </ul>
    @endif
    @if ($granted && $sponsorship->reward_granted_at)
        <div class="admin-record-meta mt-1">
            {{ __('admin_referrals.after_validation', ['date' => $sponsorship->reward_granted_at->timezone($timezone)->format('d/m/Y')]) }}
        </div>
    @endif
@elseif ($sponsorship->statut === 'pending' && !$preview)
    <span class="admin-record-meta">{{ __('admin_referrals.sponsor_unavailable') }}</span>
@else
    <span class="admin-record-meta">{{ __('admin_referrals.no_bonus') }}</span>
@endif
