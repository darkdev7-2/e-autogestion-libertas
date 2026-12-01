<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminReminderIndexRequest extends FormRequest
{
    public const STATUS_OPTIONS = ['pending', 'queued', 'sent', 'failed', 'cancelled'];
    public const TYPE_OPTIONS = [
        'expiry_warning_30d',
        'expiry_warning_7d',
        'expiry_warning_1d',
        'expiry_today',
        'expiry_overdue_3d',
    ];
    public const WINDOW_OPTIONS = ['overdue', 'today', 'upcoming'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => Str::squish((string) $this->input('search', '')),
            'status' => Str::lower(trim((string) $this->input('status', ''))),
            'type' => Str::lower(trim((string) $this->input('type', ''))),
            'window' => Str::lower(trim((string) $this->input('window', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(self::STATUS_OPTIONS)],
            'type' => ['nullable', 'string', Rule::in(self::TYPE_OPTIONS)],
            'window' => ['nullable', 'string', Rule::in(self::WINDOW_OPTIONS)],
        ];
    }
}
