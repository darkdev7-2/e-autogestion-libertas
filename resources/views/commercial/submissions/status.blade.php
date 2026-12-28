@if ($submission->approved_at)
    <x-ui.badge status="success" :label="__('commercial.status_approved')" />
@else
    <x-ui.badge status="pending" :label="__('commercial.status_pending')" />
    @if (! $submission->email)
        <span class="admin-record-meta d-block mt-1">{{ __('commercial.email_missing') }}</span>
    @endif
@endif
