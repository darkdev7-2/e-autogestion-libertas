<?php

namespace App\Http\Requests;

use App\Services\PublicSeoSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSettingsIndexRequest extends FormRequest
{
    public const SECTION_OPTIONS = ['overview', 'payments', 'subscriptions', 'notifications', 'application', 'seo', 'storage', 'execution', 'maintenance', 'warnings'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'section' => ['nullable', 'string', Rule::in(self::SECTION_OPTIONS)],
            'seo_page' => ['nullable', 'string', Rule::in(array_keys(PublicSeoSettings::PAGES))],
        ];
    }
}
