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
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly PaymentService $paymentService,
    ) {}

    public function show(Request $request): View
    {
        $this->authorize('viewClientDashboard', User::class);

        $paymentReturnState = $request->string('payment')->toString();
        if ($paymentReturnState === 'success' || $request->has('id')) {
            $payment = $this->paymentService->reconcileReturn(
                $request->user(), null, $request->query('payment_reference'), $request->query('id'), 'subscription_plan_change',
            );
            if (in_array($payment?->status, ['failed', 'cancelled'], true)) {
                $paymentReturnState = 'cancelled';
            }
        }

        return view('client.subscription.show', [
            'subscriptionCard' => $this->subscriptionService->buildVirtualCard($request->user()),
            'planOffers' => $this->subscriptionService->checkoutOffersForUser($request->user()),
            'fedapayAvailable' => $this->paymentService->fedapayCheckoutAvailable(),
            'paymentReturnState' => $paymentReturnState,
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
                $this->paymentService,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Client subscription checkout failed.', [
                'user_id' => $request->user()->id,
                'plan' => $validated['plan'] ?? null,
                'exception' => $exception::class,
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
