<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * Membuat superadmin pertama dari variabel lingkungan:
 * INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL, INITIAL_ADMIN_PASSWORD.
 *
 * Berhenti dengan galat bila ada yang kosong atau lemah, supaya produksi tidak
 * pernah punya akun dengan kata sandi bawaan. Aman dijalankan ulang: bila user
 * dengan email itu sudah ada, kata sandinya TIDAK diubah.
 */
class InitialAdminSeeder extends Seeder
{
    private const MIN_PASSWORD_LENGTH = 10;

    private const WEAK_PASSWORDS = ['password', 'password123', 'admin123', 'admin12345', '1234567890', 'qwertyuiop'];

    public function run(): void
    {
        $config = config('app.initial_admin');
        $name = trim((string) ($config['name'] ?? ''));
        $email = trim((string) ($config['email'] ?? ''));
        $password = (string) ($config['password'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors[] = 'INITIAL_ADMIN_NAME kosong.';
        }
        if ($email === '') {
            $errors[] = 'INITIAL_ADMIN_EMAIL kosong.';
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'INITIAL_ADMIN_EMAIL bukan alamat email yang valid.';
        }
        if ($password === '') {
            $errors[] = 'INITIAL_ADMIN_PASSWORD kosong.';
        } elseif (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'INITIAL_ADMIN_PASSWORD terlalu pendek (minimal '.self::MIN_PASSWORD_LENGTH.' karakter).';
        } elseif (in_array(mb_strtolower($password), self::WEAK_PASSWORDS, true)) {
            $errors[] = 'INITIAL_ADMIN_PASSWORD terlalu mudah ditebak.';
        }

        if ($errors) {
            throw new RuntimeException(
                "InitialAdminSeeder berhenti, superadmin awal tidak dibuat:\n - ".implode("\n - ", $errors).
                "\nIsi variabel itu di .env lalu jalankan ulang: php artisan db:seed --class=InitialAdminSeeder --force"
            );
        }

        if (! Role::where('name', 'superadmin')->where('guard_name', 'web')->exists()) {
            throw new RuntimeException(
                'Role superadmin belum ada. Jalankan dulu: php artisan db:seed --class=PermissionSeeder --force'
            );
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->forceFill(['is_active' => true])->save();
            $user->syncRoles(['superadmin']);
            $this->command?->warn("User {$email} sudah ada: dijadikan superadmin aktif, kata sandi tidak diubah.");

            return;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);
        $user->assignRole('superadmin');

        $this->command?->info("Superadmin awal dibuat: {$email}. Hapus INITIAL_ADMIN_PASSWORD dari .env sekarang.");
    }
}
