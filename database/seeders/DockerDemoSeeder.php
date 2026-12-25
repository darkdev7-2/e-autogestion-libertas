<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DockerDemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'AutosurDemo!2026';

    public function run(): void
    {
        if (config('app.env') !== 'local') {
            throw new RuntimeException('Les données de démonstration Docker exigent un environnement local.');
        }

        DB::transaction(function (): void {
            $marker = Setting::query()->createOrFirst(
                ['key' => 'docker_demo_seeded'],
                ['value_json' => true, 'description' => 'Initialisation des données de démonstration Docker'],
            );

            if (! $marker->wasRecentlyCreated) {
                return;
            }

            $client = $this->createAccount('Aïcha Démo', 'client@autosur.test', 'client')->client()->create();
            $this->createAccount('Nouveau client Démo', 'nouveau@autosur.test', 'client');
            $this->createAccount('Administration Démo', 'admin@autosur.test', 'admin');
            $this->createAccount('Entreprise Courtier Démo', 'courtier@autosur.test', 'broker');

            $today = CarbonImmutable::today('Africa/Porto-Novo');

            $client->vehicles()->createMany([
                [
                    'brand' => 'Toyota',
                    'model' => 'Corolla',
                    'registration_number' => 'DEMO-001-BJ',
                    'insurance_expiry' => $today->subDays(7),
                    'tvm_due_at' => $today->addMonth(),
                    'inspection_due_at' => $today->addMonths(2),
                ],
                [
                    'brand' => 'Renault',
                    'model' => 'Clio',
                    'registration_number' => 'DEMO-002-BJ',
                    'insurance_expiry' => $today->addDays(45),
                ],
            ]);
        });
    }

    private function createAccount(string $name, string $email, string $role): User
    {
        return User::query()->forceCreate([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => self::DEMO_PASSWORD,
            'role' => $role,
            'locale' => 'fr',
            'status' => 'active',
        ]);
    }
}
