<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSubscriptionIndexRequest;
use App\Http\Requests\UpdateClientSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionCatalogRequest;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function index(AdminSubscriptionIndexRequest $request): View
    {
        $this->authorize('viewSettings', User::class);

        $validated = $request->validated();

        return view('admin.subscriptions.index', [
            'catalog' => $this->subscriptionService->catalogForAdmin(),
            'planOptions' => $this->subscriptionService->planOptions(),
            'clients' => $this->subscriptionService->paginateClientsForAdmin($validated['search'] ?? null, $validated['formule'] ?? null),
            'filters' => $validated,
        ]);
    }

    public function editPlan(AdminSubscriptionIndexRequest $request, string $plan): View
    {
        $this->authorize('viewSettings', User::class);

        $definition = collect($this->subscriptionService->catalogForAdmin())->firstWhere('code', $plan);
        abort_if($definition === null, 404);

        return view('admin.subscriptions.edit-plan', [
            'plan' => $definition,
            'planOptions' => $this->subscriptionService->planOptions(),
            'filters' => $request->validated(),
        ]);
    }

    public function updatePlan(UpdateSubscriptionCatalogRequest $request, string $plan): RedirectResponse|Response
    {
        $this->authorize('viewSettings', User::class);

        $this->subscriptionService->updatePlanDefinition($plan, $request->validated());

        $redirect = $this->redirectFromAdminList($request, 'admin.subscriptions.index', ['search', 'formule'])
            ?? redirect()->route('admin.subscriptions.index');

        return $this->respondToAdminEdit($request, $redirect->with('success', __('Le catalogue de la formule a été mis à jour.')));
    }

    public function editClient(AdminSubscriptionIndexRequest $request, User $client): View
    {
        $this->authorize('viewSettings', User::class);
        $this->authorize('updateClient', $client);

        return view('admin.subscriptions.edit-client', [
            'client' => $client->load('activeSubscription'),
            'planOptions' => $this->subscriptionService->planOptions(),
            'filters' => $request->validated(),
        ]);
    }

    public function updateClient(UpdateClientSubscriptionRequest $request, User $client): RedirectResponse|Response
    {
        $this->authorize('viewSettings', User::class);
        $this->authorize('updateClient', $client);

        $validated = $request->validated();

        $this->subscriptionService->assignPlanToClient(
            $client,
            $validated['plan'],
            (bool) ($validated['apply_trial_rules'] ?? false),
        );

        $redirect = $this->redirectFromAdminList($request, 'admin.subscriptions.index', ['search', 'formule'])
            ?? redirect()->route('admin.subscriptions.index');

        return $this->respondToAdminEdit($request, $redirect->with('success', __('La formule du client a été mise à jour.')));
    }
}
