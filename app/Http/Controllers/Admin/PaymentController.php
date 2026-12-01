<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RefundPaymentRequest;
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
        $this->authorize('viewAny', Payment::class);

        return view('admin.payments.index', [
            'payments' => $this->paymentService->paginateForUser($request->user()),
        ]);
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorize('view', $payment);

        return view('admin.payments.show', [
            'payment' => $this->paymentService->show($payment, $request->user()),
            'canRefund' => $this->paymentService->supportsRefund($payment),
        ]);
    }

    public function refund(RefundPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        if (!$this->paymentService->supportsRefund($payment)) {
            return redirect()
                ->route('admin.payments.show', $payment)
                ->with('error', __('Refunds are currently unavailable for FedaPay payments.'));
        }

        try {
            $refundedPayment = $this->paymentService->refund($payment);
        } catch (\Throwable $exception) {
            Log::error('Admin payment refund failed.', [
                'payment_id' => $payment->id,
                'gateway' => $payment->gateway,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('admin.payments.show', $payment)
                ->with('error', __('Unable to refund this payment right now. Please try again later.'));
        }

        return redirect()
            ->route('admin.payments.show', $refundedPayment)
            ->with('success', __('Payment refunded successfully.'));
    }
}
