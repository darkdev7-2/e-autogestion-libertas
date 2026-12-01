<?php

namespace App\Imports;

use App\Models\User;
use App\Services\ClientService;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Facades\Log;

class ClientsImport implements OnEachRow, WithHeadingRow, WithValidation
{
    public function __construct(private readonly ClientService $clientService)
    {
    }

    public function onRow(Row $row): void
    {
        $data = $row->toArray();

        // On utilise le service pour bénéficier de la logique complète (création profil + email invitation)
        try {
            $this->clientService->create(
                name: (string) ($data['nom'] ?? $data['name'] ?? ''),
                email: (string) ($data['email'] ?? ''),
                phone: (string) ($data['telephone'] ?? $data['phone'] ?? ''),
                address: (string) ($data['adresse'] ?? $data['address'] ?? null),
                city: (string) ($data['ville'] ?? $data['city'] ?? null)
            );
        } catch (\Exception $e) {
            Log::error("[Import] Erreur lors de l'import d'une ligne : " . $e->getMessage(), [
                'row' => $data
            ]);
            throw $e;
        }
    }

    public function rules(): array
    {
        return [
            '*.email' => ['required', 'email', 'unique:users,email'],
            '*.nom'   => ['required_without:*.name', 'string', 'max:255'],
            '*.name'  => ['required_without:*.nom', 'string', 'max:255'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            '*.email.required' => __('L\'email est obligatoire.'),
            '*.email.email'    => __('L\'email doit être valide.'),
            '*.email.unique'   => __('L\'email :input est déjà utilisé.'),
            '*.nom.required_without' => __('Le nom est obligatoire.'),
            '*.name.required_without' => __('Le nom est obligatoire.'),
        ];
    }
}
