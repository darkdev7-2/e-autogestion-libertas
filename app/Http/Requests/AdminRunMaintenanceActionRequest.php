<?php

namespace App\Http\Requests;

use App\Services\AdminMaintenanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRunMaintenanceActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'action' => $this->route('action'),
        ]);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(AdminMaintenanceService::actionKeys())],
        ];
    }
}
