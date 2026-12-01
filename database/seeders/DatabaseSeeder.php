<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $admin = User::updateOrCreate(
            ['email' => 'admin@libertas.com'],
            [
                'name'     => 'Admin Libertas',
                'password' => Hash::make('password'),
                'role'     => 'admin',
                'status'   => 'active',
            ]
        );
        $admin->assignRole('admin');

        $client = User::updateOrCreate(
            ['email' => 'client@libertas.com'],
            [
                'name'     => 'Client Test',
                'password' => Hash::make('password'),
                'role'     => 'client',
                'status'   => 'active',
            ]
        );
        $client->assignRole('client');
    }
}
