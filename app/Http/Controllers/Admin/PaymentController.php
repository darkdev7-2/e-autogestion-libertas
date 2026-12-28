<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecordPaymentRefundReconciliationRequest;
use App\Http\Requests\RefundPaymentRequest;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        return view('admin.payments.index', [
            'payments' => $this->paymentService->paginateForUser($request->user(), config('libertas.admin_list_per_page')),
        ]);
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorize('view', $payment);
        $payment = $this->paymentService->show($payment, $request->user());

        return view('admin.payments.show', [
            'payment' => $payment,
            'serviceRequest' => $payment->payable_type === ServiceRequest::class ? $payment->payable : null,
            'canRefund' => $this->paymentService->supportsRefund($payment),
            'refundHistory' => $request->user()->can('reconcileRefund', $payment)
                ? $payment->refundReconciliations()->with('recorder')->latest('id')->get()
                : collect(),
        ]);
    }

    public function recordRefundReconciliation(RecordPaymentRefundReconciliationRequest $request, Payment $payment): RedirectResponse
    {
        $data = $request->validated();
        $this->paymentService->recordRefundReconciliation(
            $payment, $request->user(), (int) $data['refunded_amount'], $data['refund_evidence'], (int) $data['refund_revision'],
        );

        return redirect()->route('admin.payments.show', $payment)->with('success', __('payment_refunds.saved'));
    }

    public function refreshRefundStatus(Payment $payment): RedirectResponse
    {
        $this->authorize('reconcileRefund', $payment);
        $redirect = redirect()->route('admin.payments.show', $payment);

        try {
            $this->paymentService->refreshRefundStatus($payment);
        } catch (RuntimeException) {
            return $redirect->with('error', __('payment_refunds.check_failed'));
        }

        return $redirect->with('success', __('payment_refunds.checked'));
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
