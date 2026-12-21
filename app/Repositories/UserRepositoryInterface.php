<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

interface UserRepositoryInterface
{
    public function query(array $filters = []): Builder;

    public function find(int|string $id): ?User;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    /** Jumlah superadmin aktif, tidak termasuk user tertentu. */
    public function countActiveSuperadminsExcept(int $userId): int;
}
