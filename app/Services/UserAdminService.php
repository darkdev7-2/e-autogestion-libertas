<?php

namespace App\Services;

use App\Models\Echeance;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    public function paginateForAdminIndex(?string $search, ?string $role, ?int $perPage = null, ?string $status = null): LengthAwarePaginator
    {
        $query = $this->adminQuery($search, $role);
        if ($status === 'active') {
            $query->where('status', 'active');
        } elseif ($status === 'inactive') {
            $query->where(fn (Builder $query) => $query->where('status', '!=', 'active')->orWhereNull('status'));
        }

        return $query
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage ?? config('libertas.admin_list_per_page'));
    }

    public function adminStatusCounts(?string $search, ?string $role): array
    {
        $counts = $this->adminQuery($search, $role)->toBase()
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN status = ? THEN 1 END) AS active', ['active'])
            ->first();
        $total = (int) $counts->total;
        $active = (int) $counts->active;

        return ['total' => $total, 'active' => $active, 'inactive' => $total - $active];
    }

    private function adminQuery(?string $search, ?string $role): Builder
    {
        $query = User::query();

        if (filled($role)) {
            $query->where('role', $role);
        }
        if (filled($search)) {
            $query->where(function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query->where('name', 'like', $pattern)->orWhere('email', 'like', $pattern);

                if (preg_match('/^[+0-9 ().-]+$/D', $search)) {
                    $digits = preg_replace('/\D/', '', $search);
                    if ($digits !== '') {
                        $query->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                }
            });
        }

        return $query;
    }

    public function create(
        string $name,
        ?string $email,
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
        ?string $email,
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

    public function toggleStatus(User $user, ?string $targetStatus = null): User
    {
        return DB::transaction(function () use ($user, $targetStatus): User {
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $user->status = $targetStatus ?? ($user->status === 'active' ? 'inactive' : 'active');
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
