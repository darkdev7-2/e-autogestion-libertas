<?php

namespace App\Http\Controllers;

use App\Http\Requests\HandlePaymentWebhookRequest;
use App\Http\Requests\RefundPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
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
        $result = $this->paymentService->initiate(
            user: $request->user(),
            amount: (float) $validated['amount'],
            description: $validated['description'],
            gatewayName: $validated['gateway'],
            callbackUrl: $validated['callback_url'],
            cancelUrl: $validated['cancel_url'],
            reminderId: $validated['reminder_id'] ?? null,
            currency: $validated['currency'] ?? 'XOF',
        );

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

    public function webhook(HandlePaymentWebhookRequest $request, string $gateway): JsonResponse
    {
        $rawPayload = (string) $request->getContent();
        $signature = $this->resolveSignature($request, $gateway);

        $this->paymentService->handleWebhook(
            gatewayName: $gateway,
            payload: $request->all(),
            rawPayload: $rawPayload,
            signature: $signature
        );

        return response()->json(['status' => 'ok']);
    }

    private function resolveSignature(Request $request, string $gateway): string
    {
        return $gateway === 'fedapay'
            ? (string) $request->header('X-FEDAPAY-SIGNATURE', '')
            : '';
    }
}
