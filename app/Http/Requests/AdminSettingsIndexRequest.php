<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSettingsIndexRequest extends FormRequest
{
    public const SECTION_OPTIONS = ['application', 'storage', 'execution', 'notifications', 'payments', 'maintenance', 'warnings'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'section' => ['nullable', 'string', Rule::in(self::SECTION_OPTIONS)],
        ];
    }
}
