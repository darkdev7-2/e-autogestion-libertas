@if ($attribution->first_paid_at)
    <x-ui.badge status="paid" :label="__('commercial.paid')" />
    <span class="admin-record-meta d-block">{{ __('commercial.first_payment', ['date' => $attribution->first_paid_at->tz(config('libertas.timezone_display'))->format('d/m/Y')]) }}</span>
@elseif ($attribution->activated)
    <x-ui.badge status="primary" :label="__('commercial.activated')" />
@else
    <x-ui.badge status="secondary" :label="__('commercial.registered')" />
@endif
