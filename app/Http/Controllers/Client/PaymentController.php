<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Models\ServiceRequest;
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

        $statuses = ['pending', 'approved', 'failed', 'cancelled', 'refunded'];
        $status = $request->query('status');
        $status = in_array($status, $statuses, true) ? $status : null;
        $payments = $this->paymentService->paginateForUser($request->user(), 8, $status);
        if ($status !== null) {
            $payments->appends(['status' => $status]);
        }

        return view('client.payments.index', [
            'payments' => $payments,
            'statuses' => $statuses,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        $serviceRequest = $this->selectedPayableRequest($request);

        return view('client.payments.create', [
            'fedapayAvailable' => $this->paymentService->fedapayCheckoutAvailable(),
            'reminders' => $serviceRequest ? collect() : $this->paymentService->pendingRemindersForUser($request->user()),
            'selectedReminderId' => $serviceRequest ? null : ($request->integer('reminder_id') ?: null),
            'serviceRequest' => $serviceRequest,
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->authorize('viewClientPortal', Payment::class);
        $this->authorize('create', Payment::class);

        $validated = $request->validated();
        $serviceRequest = $this->selectedPayableRequest($request);

        try {
            $result = $this->paymentService->initiate(
                user: $request->user(),
                amount: (float) ($serviceRequest ? $serviceRequest->amount : $validated['amount']),
                description: $serviceRequest
                    ? __('Paiement du devis :reference', ['reference' => $serviceRequest->referenceNumber()])
                    : $validated['description'],
                gatewayName: 'fedapay',
                callbackUrl: route('client.payments.success'),
                cancelUrl: route('client.payments.cancelled'),
                reminderId: $serviceRequest ? null : ($validated['reminder_id'] ?? null),
                serviceRequestId: $serviceRequest?->id,
                currency: $serviceRequest ? 'XOF' : ($validated['currency'] ?? 'XOF'),
                metadata: ['purpose' => 'client_payment'],
            );
        } catch (\Throwable $exception) {
            Log::error('Client payment initiation failed.', [
                'user_id' => $request->user()->id,
                'gateway' => $validated['gateway'] ?? null,
                'exception' => $exception::class,
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['payment' => __('Unable to start payment right now. Please try again later.')]);
        }

        return redirect()->away($result['redirect_url']);
    }

    private function selectedPayableRequest(Request $request): ?ServiceRequest
    {
        $id = $request->integer('service_request_id');
        if ($id === 0) {
            return null;
        }

        $serviceRequest = $request->user()->serviceRequests()->findOrFail($id);
        $this->authorize('pay', $serviceRequest);

        return $serviceRequest;
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorize('viewClientPortal', Payment::class);
        $this->authorize('view', $payment);

        $client = $request->user();
        $payment = $this->paymentService->show($payment, $client);
        $linkedQuote = $payment->payable_type === ServiceRequest::class
            ? $client->serviceRequests()->find($payment->payable_id)
            : null;
        $reminder = $payment->reminder;

        return view('client.payments.show', [
            'payment' => $payment,
            'linkedQuote' => $linkedQuote,
            'linkedReminder' => (int) $reminder?->vehicle?->user_id === $client->id ? $reminder : null,
        ]);
    }

    public function success(Request $request): View|RedirectResponse
    {
        $this->authorize('viewClientPortal', Payment::class);

        $payment = $this->paymentService->reconcileReturn(
            $request->user(), null, $request->query('payment_reference'), $request->query('id'),
        );
        if ($payment?->status === 'cancelled') {
            return redirect()->route('client.payments.cancelled');
        }
        if ($payment !== null && ! $payment->isPending()) {
            return redirect()->route('client.payments.show', $payment);
        }

        return view('client.payments.success');
    }

    public function cancelled(): View
    {
        $this->authorize('viewClientPortal', Payment::class);

        return view('client.payments.cancelled');
    }
}
