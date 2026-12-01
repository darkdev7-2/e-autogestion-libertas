<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminClientIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $search = Str::squish((string) $this->input('search', ''));
        $status = Str::lower(trim((string) $this->input('status', '')));
        $sort = Str::lower(trim((string) $this->input('sort', '')));

        $this->merge([
            'search' => $search !== '' ? $search : null,
            'status' => $status !== '' ? $status : null,
            'sort' => $sort !== '' ? $sort : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'sort' => ['nullable', 'string', Rule::in(['created_at', 'name', 'updated_at'])],
        ];
    }
}
