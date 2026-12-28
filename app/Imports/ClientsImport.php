<?php

namespace App\Imports;

use App\Support\ClientPhone;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Row;

class ClientsImport implements OnEachRow, SkipsEmptyRows, WithCustomCsvSettings, WithHeadingRow, WithValidation
{
    /** @var array<string, array{name: string, email: ?string, phone: string, address: ?string, city: ?string}> */
    public array $clients = [];

    public function getCsvSettings(): array
    {
        return ['delimiter' => null];
    }

    public function prepareForValidation(array $data): array
    {
        $email = $data['email'] ?? null;
        if (is_string($email)) {
            $data['email'] = Str::lower(trim($email)) ?: null;
        }

        return $data;
    }

    public function onRow(Row $row): void
    {
        $data = $row->toArray();
        $email = $data['email'] ?? null;
        $phone = ClientPhone::normalize((string) ($data['telephone'] ?? $data['phone'] ?? ''));
        $key = ClientPhone::key($phone);
        if (! preg_match('/^\+?[0-9]{8,19}$/D', $phone) || isset($this->clients[$key]) || ClientPhone::clients($phone)->withTrashed()->exists()) {
            throw ValidationException::withMessages(['file' => __('client_import.line_error', [
                'line' => $row->getIndex(), 'message' => __('client_phone.invalid_or_duplicate'),
            ])]);
        }
        if ($email !== null && in_array($email, array_column($this->clients, 'email'), true)) {
            throw ValidationException::withMessages([
                'file' => __('client_import.line_error', [
                    'line' => $row->getIndex(), 'message' => __('client_import.duplicate_email'),
                ]),
            ]);
        }

        $this->clients[$key] = [
            'name' => trim($data['nom'] ?? $data['name']),
            'email' => $email,
            'phone' => $phone,
            'address' => $data['adresse'] ?? $data['address'] ?? null,
            'city' => $data['ville'] ?? $data['city'] ?? null,
        ];
    }

    public function rules(): array
    {
        return [
            '*.email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            '*.nom'   => ['required_without:*.name', 'string', 'max:255'],
            '*.name'  => ['required_without:*.nom', 'string', 'max:255'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            '*.email.email'    => __('L\'email doit être valide.'),
            '*.email.unique'   => __('L\'email :input est déjà utilisé.'),
            '*.nom.required_without' => __('Le nom est obligatoire.'),
            '*.name.required_without' => __('Le nom est obligatoire.'),
        ];
    }
}
