<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class UserService
{
    public const SUPERADMIN = 'superadmin';

    private const PASSWORD_ATTEMPTS = 5;

    public function __construct(
        protected UserRepositoryInterface $users,
        protected ActivityLogService $activityLog,
    ) {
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

    /**
     * User mengganti kata sandinya sendiri.
     *
     * Perangkat lain dikeluarkan: token API lain dicabut di sini, token "ingat saya" diganti, dan
     * sesi browser lain tidak sah lagi karena middleware auth.session membandingkan hash kata sandi
     * di sesi dengan hash terbaru. Token atau sesi yang dipakai untuk permintaan ini tetap hidup.
     */
    public function changePassword(User $user, string $current, string $new, ?string $ip): void
    {
        // Hanya tebakan salah untuk kata sandi saat ini yang dihitung: 5 kali per menit per user.
        // Kesalahan validasi bentuk (terlalu pendek, tidak cocok) tidak membocorkan apa pun dan tidak dihitung.
        $key = 'change-password:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::PASSWORD_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw new ThrottleRequestsException(
                "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.", null, ['Retry-After' => $seconds]
            );
        }

        if (! Hash::check($current, $user->getAuthPassword())) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini salah.']);
        }
        RateLimiter::clear($key);

        DB::transaction(function () use ($user, $new, $ip) {
            $this->users->update($user, [
                'password' => $new, // di-hash oleh cast `hashed` pada model
                'remember_token' => Str::random(60),
            ]);

            $keep = $user->currentAccessToken();
            $user->tokens()
                ->when($keep instanceof PersonalAccessToken, fn ($q) => $q->where('id', '!=', $keep->id))
                ->delete();

            $this->activityLog->record('password_changed', $user->id, $ip, $user);
        });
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
