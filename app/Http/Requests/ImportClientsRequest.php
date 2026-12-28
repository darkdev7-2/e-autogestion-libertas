<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ImportClientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createClient', User::class);
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv,txt',
                'extensions:xlsx,xls,csv',
                'max:10240', // 10MB max
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => __('Veuillez sélectionner un fichier à importer.'),
            'file.mimes'    => __('Le fichier doit être au format Excel (.xlsx, .xls) ou CSV.'),
            'file.extensions' => __('Le fichier doit être au format Excel (.xlsx, .xls) ou CSV.'),
            'file.max'      => __('Le fichier ne doit pas dépasser 10 Mo.'),
        ];
    }
}
