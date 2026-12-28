<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RequestService;
use App\Support\PartnerRequestQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function __construct(private readonly RequestService $requestService) {}

    public function index(Request $request, PartnerRequestQueue $queue): View
    {
        $this->authorize('viewPartnerDashboard', User::class);

        $filters = $request->validate([
            'stage' => ['nullable', Rule::in(PartnerRequestQueue::FILTERS)],
            'search' => ['nullable', 'string', 'max:120'],
            'type_vehicule' => ['nullable', 'string', Rule::in(array_keys(Vehicle::TYPES))],
        ]);
        $partner = $request->user();
        $stage = $filters['stage'] ?? 'all';
        $search = trim($filters['search'] ?? '');
        $vehicleType = $filters['type_vehicule'] ?? null;

        return view('partner.requests.index', [
            'requests' => $queue->requests($partner, $stage, $search, $vehicleType)
                ->paginate(config('libertas.admin_list_per_page'))->withQueryString(),
            'counts' => $queue->counts($partner, $search, $vehicleType),
            'stage' => $stage,
            'search' => $search,
            'vehicleType' => $vehicleType,
            'activeFilters' => array_filter(['search' => $search, 'type_vehicule' => $vehicleType], fn ($value) => filled($value)),
        ]);
    }

    public function show(ServiceRequest $serviceRequest): View
    {
        $this->authorize('view', $serviceRequest);

        $serviceRequest->loadMissing(['client', 'vehicle', 'publicServiceRequest']);

        return view('partner.requests.show', compact('serviceRequest'));
    }

    public function start(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->requestService->startPartnerWork($serviceRequest, $request->user());

        return redirect()->route('partner.requests.show', $serviceRequest)
            ->with('success', __('partner_requests.started_notice'));
    }

    public function complete(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->requestService->completeRequest($serviceRequest, $request->user());

        return redirect()->route('partner.requests.show', $serviceRequest)
            ->with('success', __('Prestation marquée comme terminée.'));
    }
}
