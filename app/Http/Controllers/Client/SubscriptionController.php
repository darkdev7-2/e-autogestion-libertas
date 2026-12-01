<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientSubscriptionCheckoutRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly PaymentService $paymentService,
    ) {}

    public function show(Request $request): View
    {
        $this->authorize('viewClientDashboard', User::class);

        return view('client.subscription.show', [
            'subscriptionCard' => $this->subscriptionService->buildVirtualCard($request->user()),
            'planOffers' => $this->subscriptionService->checkoutOffersForUser($request->user()),
            'paymentMethods' => $this->paymentService->availableFedapayMethods(),
            'paymentReturnState' => $request->string('payment')->toString(),
        ]);
    }

    public function checkout(StoreClientSubscriptionCheckoutRequest $request): RedirectResponse
    {
        $this->authorize('viewClientDashboard', User::class);
        $this->authorize('create', Payment::class);

        $validated = $request->validated();

        try {
            $result = $this->subscriptionService->beginClientCheckout(
                $request->user(),
                $validated['plan'],
                $validated['payment_method'] ?? null,
                $this->paymentService,
            );
        } catch (\Throwable $exception) {
            Log::error('Client subscription checkout failed.', [
                'user_id' => $request->user()->id,
                'plan' => $validated['plan'] ?? null,
                'payment_method' => $validated['payment_method'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['subscription' => __('Impossible de lancer ce changement de formule pour le moment.')]);
        }

        if (($result['mode'] ?? null) === 'redirect' && ! empty($result['redirect_url'])) {
            return redirect()->away((string) $result['redirect_url']);
        }

        return redirect()
            ->route('client.subscription.show')
            ->with(($result['mode'] ?? null) === 'noop' ? 'info' : 'success', $result['message'] ?? __('Votre formule a été mise à jour.'));
    }
}
