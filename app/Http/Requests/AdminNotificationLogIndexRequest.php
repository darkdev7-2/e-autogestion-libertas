<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminNotificationLogIndexRequest extends FormRequest
{
    public const CHANNELS = ['email', 'sms', 'whatsapp', 'none'];

    public const STATUSES = ['failed', 'skipped', 'sent', 'pending', 'queued'];

    protected function prepareForValidation(): void
    {
        $search = $this->query('search');

        if (is_string($search)) {
            $this->merge(['search' => Str::squish($search)]);
        }
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'channel' => ['nullable', 'string', Rule::in(self::CHANNELS)],
            'status' => ['nullable', 'string', Rule::in(self::STATUSES)],
        ];
    }
}
