<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = [
            'description' => Str::squish((string) $this->input('description', '')),
            'gateway' => Str::lower(trim((string) $this->input('gateway', 'fedapay'))),
            'payment_method' => Str::lower(trim((string) $this->input('payment_method', 'card'))),
            'callback_url' => trim((string) $this->input('callback_url', '')),
            'cancel_url' => trim((string) $this->input('cancel_url', '')),
            'currency' => strtoupper(trim((string) $this->input('currency', 'XOF'))),
        ];

        if ($this->routeIs('client.payments.store')) {
            $payload = array_merge($payload, [
                'callback_url' => route('client.payments.success'),
                'cancel_url' => route('client.payments.cancelled'),
                'currency' => strtoupper(trim((string) $this->input('currency', 'XOF'))),
            ]);
        }

        $this->merge($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'gateway' => ['required', 'string', Rule::in(['fedapay'])],
            'payment_method' => ['required', 'string', Rule::in(['mtn_open', 'moov', 'card'])],
            'callback_url' => ['required', 'url', 'max:2048'],
            'cancel_url' => ['required', 'url', 'max:2048'],
            'currency' => ['nullable', 'string', 'size:3'],
            'reminder_id' => ['nullable', 'integer', 'exists:reminders,id'],
            'service_request_id' => ['nullable', 'integer', Rule::exists('service_requests', 'id')->where('user_id', $this->user()?->id)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['callback_url', 'cancel_url'] as $field) {
                $value = (string) $this->input($field, '');

                if ($value === '' || ! $this->isAllowedReturnUrl($value)) {
                    $validator->errors()->add($field, __('The selected :attribute is invalid.', [
                        'attribute' => str_replace('_', ' ', $field),
                    ]));
                }
            }
        });
    }

    private function isAllowedReturnUrl(string $url): bool
    {
        $configuredHost = parse_url((string) config('app.url', url('/')), PHP_URL_HOST);
        $candidateHost = parse_url($url, PHP_URL_HOST);

        if (! is_string($configuredHost) || $configuredHost === '') {
            return false;
        }

        return is_string($candidateHost) && $candidateHost !== '' && strcasecmp($configuredHost, $candidateHost) === 0;
    }
}
