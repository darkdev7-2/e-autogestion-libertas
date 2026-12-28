<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSeoSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewSettings', User::class);
    }

    public function rules(): array
    {
        return [
            'metadata' => ['required', 'array:fr,en'],
            'metadata.fr' => ['required', 'array:title,description'],
            'metadata.en' => ['required', 'array:title,description'],
            'metadata.*.title' => ['present', 'nullable', 'string', 'max:180'],
            'metadata.*.description' => ['present', 'nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'metadata.*.title' => __('admin_settings.seo.title'),
            'metadata.*.description' => __('admin_settings.seo.description'),
        ];
    }
}
