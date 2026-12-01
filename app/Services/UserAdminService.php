<?php

namespace App\Services;

use App\Models\Echeance;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    public function paginateForAdminIndex(?string $search, ?string $role, int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->when($role !== null && $role !== '', function (Builder $query) use ($role): void {
                $query->where('role', $role);
            })
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->latest()
            ->paginate($perPage);
    }

    public function create(
        string $name,
        string $email,
        string $password,
        string $role,
        ?string $phone
    ): User {
        return DB::transaction(function () use ($name, $email, $password, $role, $phone): User {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'phone' => $phone,
                'status' => 'active',
            ]);

            $user->syncAppRole($role);

            return $user;
        });
    }

    public function update(
        User $user,
        string $name,
        string $email,
        string $role,
        ?string $phone,
        ?string $password
    ): User {
        return DB::transaction(function () use ($user, $name, $email, $role, $phone, $password): User {
            $user->fill([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'phone' => $phone,
            ]);

            if ($password !== null && $password !== '') {
                $user->password = $password;
            }

            $user->save();

            $user->syncAppRole($role);

            return $user;
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->delete();
        });
    }

    public function toggleStatus(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            $user->status = $user->status === 'active' ? 'inactive' : 'active';
            $user->save();

            if ($user->status === 'inactive') {
                Echeance::query()
                    ->where('client_id', $user->id)
                    ->update(['statut' => 'annulé']);
            }

            return $user;
        });
    }
}
