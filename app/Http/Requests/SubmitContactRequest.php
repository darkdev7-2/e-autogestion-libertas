<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitContactRequest extends FormRequest
{
    public const SUBJECTS = [
        'demo' => 'Demander une démo',
        'tarifs' => 'Questions tarifaires',
        'flotte' => 'Gestion de flotte entreprise',
        'support' => 'Support technique',
        'partenariat' => 'Partenariat',
        'autre' => 'Autre',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', Rule::in(array_keys(self::SUBJECTS))],
            'message' => ['required', 'string', 'max:2000'],
            'website_url' => ['nullable', 'string', 'max:255'],
        ];
    }
}
