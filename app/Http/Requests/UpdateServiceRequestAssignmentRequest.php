<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequestAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assign', $this->route('serviceRequest')) === true;
    }

    public function rules(): array
    {
        return [
            'partner_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'partner')->where('status', 'active')->withoutTrashed(),
            ],
        ];
    }
}
