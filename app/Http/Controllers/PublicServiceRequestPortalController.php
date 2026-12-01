<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicServiceRequestPaymentRequest;
use App\Services\PaymentService;
use App\Services\PublicServiceRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PublicServiceRequestPortalController extends Controller
{
    public function __construct(
        private readonly PublicServiceRequestService $publicServiceRequestService,
        private readonly PaymentService $paymentService,
    ) {}

    public function show(string $token): View
    {
        $serviceRequest = $this->publicServiceRequestService->loadGuestServiceRequestByToken($token);

        return view('public.technical-visit-dossier', [
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function payment(string $token): View
    {
        $serviceRequest = $this->publicServiceRequestService->loadGuestServiceRequestByToken($token);

        abort_unless($serviceRequest->status === \App\Models\ServiceRequest::STATUS_QUOTED && $serviceRequest->amount !== null, 404);

        return view('public.technical-visit-payment', [
            'serviceRequest' => $serviceRequest,
            'paymentMethods' => $this->paymentService->availableFedapayMethods(),
        ]);
    }

    public function storePayment(StorePublicServiceRequestPaymentRequest $request, string $token): RedirectResponse
    {
        $serviceRequest = $this->publicServiceRequestService->loadGuestServiceRequestByToken($token);

        if ($serviceRequest->status !== \App\Models\ServiceRequest::STATUS_QUOTED || $serviceRequest->amount === null) {
            abort(404);
        }

        try {
            $result = $this->paymentService->initiate(
                user: null,
                amount: (float) $serviceRequest->amount,
                description: __('Paiement visite technique AutoSûr #:id', ['id' => $serviceRequest->id]),
                gatewayName: 'fedapay',
                callbackUrl: route('public.technical-visit.dossier.success', $token),
                cancelUrl: route('public.technical-visit.dossier.cancelled', $token),
                serviceRequestId: $serviceRequest->id,
                currency: 'XOF',
                metadata: [
                    'purpose' => 'public_service_request_payment',
                    'fedapay_payment_method' => $request->validated('payment_method'),
                    'public_service_request_id' => $serviceRequest->public_service_request_id,
                ],
            );
        } catch (\Throwable $exception) {
            Log::error('Public technical visit payment initiation failed.', [
                'service_request_id' => $serviceRequest->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['payment' => __('Impossible de démarrer le paiement pour le moment. Réessayez dans un instant.')]);
        }

        return redirect()->away($result['redirect_url']);
    }

    public function success(string $token): RedirectResponse
    {
        $this->publicServiceRequestService->loadGuestServiceRequestByToken($token);

        return redirect()
            ->route('public.technical-visit.dossier.show', $token)
            ->with('success', __('Le paiement a été lancé. Si votre règlement est validé, le dossier passera automatiquement en traitement.'));
    }

    public function cancelled(string $token): RedirectResponse
    {
        $this->publicServiceRequestService->loadGuestServiceRequestByToken($token);

        return redirect()
            ->route('public.technical-visit.dossier.show', $token)
            ->with('error', __('Le paiement a été annulé. Vous pourrez reprendre quand vous voudrez.'));
    }
}
