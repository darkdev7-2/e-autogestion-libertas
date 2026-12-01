<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminReportIndexRequest extends FormRequest
{
    public const PERIOD_OPTIONS = ['7d', '30d', '90d'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'period' => Str::lower(trim((string) $this->input('period', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', Rule::in(self::PERIOD_OPTIONS)],
        ];
    }
}
