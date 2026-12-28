@if ($serviceRequest->status === \App\Models\ServiceRequest::STATUS_IN_PROGRESS)
    <x-ui.badge :status="$serviceRequest->partner_started_at ? 'info' : 'primary'"
                :label="__($serviceRequest->partner_started_at ? 'partner_requests.started' : 'partner_requests.ready')" />
@else
    <x-request.status-badge :status="$serviceRequest->status" :no-charge="$serviceRequest->hasNoChargeQuote()" />
@endif
