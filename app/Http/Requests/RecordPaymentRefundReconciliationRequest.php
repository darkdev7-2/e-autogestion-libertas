<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordPaymentRefundReconciliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reconcileRefund', $this->route('payment'));
    }

    public function rules(): array
    {
        return [
            'refunded_amount' => ['required', 'integer', 'min:0'],
            'refund_evidence' => ['required', 'string', 'max:160'],
            'refund_revision' => ['required', 'integer', 'min:0'],
        ];
    }
}
