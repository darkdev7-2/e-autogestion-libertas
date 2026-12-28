<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentController extends BaseController
{
    /**
     * Initiate a payment.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function initiate(Request $request, PaymentService $payments): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'service_request_id' => ['nullable', 'integer', 'required_without_all:vehicle_id,type'],
            'vehicle_id' => ['nullable', 'integer', 'required_without:service_request_id'],
            'type' => ['nullable', 'string', 'required_without:service_request_id'],
            'payment_method' => ['nullable', Rule::in(['card', 'mtn_open', 'moov'])],
        ]);
        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        $data = $validator->validated();
        $quotes = $request->user()->serviceRequests();
        if (isset($data['service_request_id'])) {
            $quote = $quotes->findOrFail($data['service_request_id']);
        } else {
            $matches = $quotes->where('vehicle_id', $data['vehicle_id'])->where('type_prestation', $data['type'])
                ->where('status', ServiceRequest::STATUS_QUOTED)->where('amount', '>', 0)->limit(2)->get();
            if ($matches->count() !== 1) {
                return $this->sendError(__('Sélectionnez le devis à régler.'), [], 422);
            }

            $quote = $matches->first();
        }
        $this->authorize('pay', $quote);

        try {
            $result = $payments->initiate(
                user: $request->user(),
                amount: (float) $quote->amount,
                description: __('Paiement du devis :reference', ['reference' => $quote->referenceNumber()]),
                gatewayName: 'fedapay',
                callbackUrl: route('client.payments.success'),
                cancelUrl: route('client.payments.cancelled'),
                serviceRequestId: $quote->id,
                metadata: ['fedapay_payment_method' => $data['payment_method'] ?? 'card'],
            );
        } catch (\RuntimeException) {
            return $this->sendError(__('Unable to start payment right now. Please try again later.'), [], 503);
        }

        return $this->sendResponse(['payment_url' => $result['redirect_url']], 'Payment initiated successfully.');
    }

    /**
     * Get payment history.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Payment::query();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $payments = $query->latest()->paginate(20);

        return $this->sendResponse($payments, 'Payment history retrieved successfully.');
    }
}
