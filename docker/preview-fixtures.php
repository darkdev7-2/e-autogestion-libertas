<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require '/app/vendor/autoload.php';
$application = require '/app/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

if (! $application->environment('local') || config('database.connections.mysql.database') !== 'libertas_preview') {
    throw new RuntimeException('Cette fixture est réservée à la base de démonstration.');
}

DB::transaction(function (): void {
    $accounts = [
        'client@libertas.test' => ['Client démo', 'client'],
        'admin@libertas.test' => ['Admin démo', 'admin'],
        'partenaire@libertas.test' => ['Partenaire démo', 'partner'],
    ];

    foreach ($accounts as $email => [$name, $role]) {
        if (User::withTrashed()->where('email', $email)->exists()) {
            continue;
        }
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => 'active',
            'password' => Hash::make('LibertasDemo!2026'),
            'email_verified_at' => now(),
        ])->save();

        if ($role === 'client') {
            $user->vehicles()->create([
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2020,
                'immatriculation' => 'DEMO-LIB-001',
            ]);
        }
    }
});
