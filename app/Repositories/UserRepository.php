<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(protected User $model)
    {
    }

    public function query(array $filters = []): Builder
    {
        return $this->model->newQuery()
            ->with('roles')
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($filters['role'] ?? null, fn (Builder $q, string $role) => $q->role($role))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null,
                fn (Builder $q) => $q->where('is_active', (bool) $filters['is_active']))
            ->orderBy('name');
    }

    public function find(int|string $id): ?User
    {
        return $this->model->newQuery()->with('roles')->find($id);
    }

    public function create(array $data): User
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function countActiveSuperadminsExcept(int $userId): int
    {
        return $this->model->newQuery()
            ->role('superadmin')
            ->where('is_active', true)
            ->where('id', '!=', $userId)
            ->count();
    }
}
