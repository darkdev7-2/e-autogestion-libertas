<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminSubscriptionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'formule' => ['nullable', 'string', 'in:starter,pro,enterprise,unassigned'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
