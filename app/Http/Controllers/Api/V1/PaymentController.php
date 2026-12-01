<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Payment;
use Illuminate\Support\Facades\Validator;

class PaymentController extends BaseController
{
    /**
     * Initiate a payment.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function initiate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:100',
            'type' => 'required|string',
            'vehicle_id' => 'required|exists:vehicles,id',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        // Mock Payment Link Generation
        // In real app, call PaymentGateway Service (FedaPay)
        $paymentUrl = "https://checkout.fedapay.com/mock-transaction/" . uniqid();

        return $this->sendResponse(['payment_url' => $paymentUrl], 'Payment initiated successfully.');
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
