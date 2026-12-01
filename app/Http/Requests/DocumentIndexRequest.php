<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'print' => $this->has('print') ? $this->boolean('print') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'print' => ['nullable', 'boolean'],
        ];
    }
}
