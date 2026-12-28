<?php

namespace App\Http\Controllers;

use App\Http\Requests\HandlePaymentWebhookRequest;
use App\Http\Requests\RefundPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        return response()->json(
            $this->paymentService->paginateForUser($request->user())
        );
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $this->authorize('create', Payment::class);

        $validated = $request->validated();
        $quote = null;
        if (isset($validated['service_request_id'])) {
            $quote = $request->user()->serviceRequests()->findOrFail($validated['service_request_id']);
            $this->authorize('pay', $quote);
        }
        try {
            $result = $this->paymentService->initiate(
                user: $request->user(),
                amount: (float) ($quote?->amount ?? $validated['amount']),
                description: $quote instanceof ServiceRequest
                    ? __('Paiement du devis :reference', ['reference' => $quote->referenceNumber()])
                    : $validated['description'],
                gatewayName: $validated['gateway'],
                callbackUrl: $validated['callback_url'],
                cancelUrl: $validated['cancel_url'],
                reminderId: $quote === null ? ($validated['reminder_id'] ?? null) : null,
                serviceRequestId: $quote?->id,
                currency: $quote !== null ? 'XOF' : ($validated['currency'] ?? 'XOF'),
                metadata: ['fedapay_payment_method' => $validated['payment_method']],
            );
        } catch (\RuntimeException) {
            return response()->json(['message' => __('Unable to start payment right now. Please try again later.')], 503);
        }

        return response()->json([
            'payment' => $result['payment'],
            'redirect_url' => $result['redirect_url'],
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);

        return response()->json(
            $this->paymentService->show($payment, $request->user())
        );
    }

    public function refund(RefundPaymentRequest $request, Payment $payment): JsonResponse
    {
        $this->authorize('update', $payment);

        if (!$this->paymentService->supportsRefund($payment)) {
            return response()->json([
                'message' => __('Refunds are currently unavailable for FedaPay payments.'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $refunded = $this->paymentService->refund($payment);

        return response()->json([
            'payment' => $refunded,
        ]);
    }

    public function webhook(HandlePaymentWebhookRequest $request, string $gateway, ?string $environment = null): JsonResponse
    {
        try {
            $this->paymentService->handleWebhook(
                (string) $request->getContent(), (string) $request->header('X-FEDAPAY-SIGNATURE', ''), $environment,
            );
        } catch (\InvalidArgumentException) {
            return response()->json(['message' => 'Notification FedaPay invalide.'], 400);
        } catch (\RuntimeException) {
            return response()->json(['message' => 'Vérification FedaPay indisponible.'], 503);
        }

        return response()->json(['status' => 'ok']);
    }

}
