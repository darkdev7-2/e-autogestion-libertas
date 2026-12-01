<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        return view('client.payments.index', [
            'payments' => $this->paymentService->paginateForUser($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        $serviceRequestId = $request->integer('service_request_id') ?: null;
        $serviceRequest = $serviceRequestId
            ? $request->user()->serviceRequests()->findOrFail($serviceRequestId)
            : null;
        $amountOverride = $serviceRequest ? $serviceRequest->amount : null;

        return view('client.payments.create', [
            'paymentMethods' => $this->paymentService->availableFedapayMethods(),
            'reminders' => $this->paymentService->pendingRemindersForUser($request->user()),
            'selectedReminderId' => $request->integer('reminder_id') ?: null,
            'selectedServiceRequestId' => $serviceRequestId,
            'serviceRequest' => $serviceRequest,
            'amountOverride' => $amountOverride,
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->authorize('viewClientPortal', Payment::class);
        $this->authorize('create', Payment::class);

        $validated = $request->validated();

        try {
            $result = $this->paymentService->initiate(
                user: $request->user(),
                amount: (float) $validated['amount'],
                description: $validated['description'],
                gatewayName: 'fedapay',
                callbackUrl: route('client.payments.success'),
                cancelUrl: route('client.payments.cancelled'),
                reminderId: $validated['reminder_id'] ?? null,
                serviceRequestId: $validated['service_request_id'] ?? null,
                currency: $validated['currency'] ?? 'XOF',
                metadata: [
                    'purpose' => 'client_payment',
                    'fedapay_payment_method' => $validated['payment_method'],
                ],
            );
        } catch (\Throwable $exception) {
            Log::error('Client payment initiation failed.', [
                'user_id' => $request->user()->id,
                'gateway' => $validated['gateway'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['payment' => __('Unable to start payment right now. Please try again later.')]);
        }

        return redirect()->away($result['redirect_url']);
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorize('viewClientPortal', Payment::class);
        $this->authorize('view', $payment);

        return view('client.payments.show', [
            'payment' => $this->paymentService->show($payment, $request->user()),
        ]);
    }

    public function success(): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        return view('client.payments.success');
    }

    public function cancelled(): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        return view('client.payments.cancelled');
    }
}
