<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserService
{
    public const SUPERADMIN = 'superadmin';

    public function __construct(protected UserRepositoryInterface $users)
    {
    }

    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->users->query($filters)->paginate($perPage);
    }

    public function find(int|string $id): ?User
    {
        return $this->users->find($id);
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $role = $data['role'];
            unset($data['role']);

            $user = $this->users->create($data + ['is_active' => true]);
            $user->syncRoles([$role]);

            return $user->load('roles');
        });
    }

    public function update(User $user, array $data): User
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $this->users->update($user, $data)->load('roles');
    }

    public function changeRole(User $user, string $role): User
    {
        return DB::transaction(function () use ($user, $role) {
            if ($user->hasRole(self::SUPERADMIN) && $role !== self::SUPERADMIN) {
                $this->assertNotLastSuperadmin($user, 'diturunkan rolenya');
            }

            $user->syncRoles([$role]);

            return $user->load('roles');
        });
    }

    /**
     * Nonaktifkan user: tandai tidak aktif dan cabut seluruh token Sanctum.
     * Sesi web yang masih hidup ditolak oleh middleware `active`.
     */
    public function deactivate(User $user): User
    {
        return DB::transaction(function () use ($user) {
            if ($user->hasRole(self::SUPERADMIN)) {
                $this->assertNotLastSuperadmin($user, 'dinonaktifkan');
            }

            $this->users->update($user, ['is_active' => false]);
            $user->tokens()->delete();

            return $user->load('roles');
        });
    }

    public function activate(User $user): User
    {
        return $this->users->update($user, ['is_active' => true])->load('roles');
    }

    private function assertNotLastSuperadmin(User $user, string $action): void
    {
        // User yang sudah nonaktif tidak dihitung sebagai superadmin aktif,
        // jadi menurunkan role-nya tidak mengurangi jumlah superadmin aktif.
        if (! $user->is_active) {
            return;
        }

        if ($this->users->countActiveSuperadminsExcept($user->id) === 0) {
            throw new BusinessRuleException("Superadmin terakhir tidak boleh {$action}.");
        }
    }
}
