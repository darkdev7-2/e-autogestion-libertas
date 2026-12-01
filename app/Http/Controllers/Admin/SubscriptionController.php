<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSubscriptionIndexRequest;
use App\Http\Requests\UpdateClientSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionCatalogRequest;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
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
            'clients' => $this->subscriptionService->paginateClientsForAdmin($validated['search'] ?? null),
        ]);
    }

    public function updatePlan(UpdateSubscriptionCatalogRequest $request, string $plan): RedirectResponse
    {
        $this->authorize('viewSettings', User::class);

        $this->subscriptionService->updatePlanDefinition($plan, $request->validated());

        return redirect()
            ->route('admin.subscriptions.index')
            ->with('success', __('Le catalogue de la formule a été mis à jour.'));
    }

    public function updateClient(UpdateClientSubscriptionRequest $request, User $client): RedirectResponse
    {
        $this->authorize('viewSettings', User::class);
        $this->authorize('updateClient', $client);

        $validated = $request->validated();

        $this->subscriptionService->assignPlanToClient(
            $client,
            $validated['plan'],
            (bool) ($validated['apply_trial_rules'] ?? false),
        );

        return redirect()
            ->route('admin.subscriptions.index')
            ->with('success', __('La formule du client a été mise à jour.'));
    }
}
