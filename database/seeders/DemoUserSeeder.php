<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Akun demo untuk pengembangan lokal. Kata sandinya "password", jadi seeder
 * ini menolak berjalan saat APP_ENV=production. Untuk produksi pakai
 * InitialAdminSeeder.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'DemoUserSeeder menolak berjalan di production: akun demo memakai kata sandi bawaan. '.
                'Gunakan InitialAdminSeeder (variabel INITIAL_ADMIN_*).'
            );
        }

        $accounts = [
            ['superadmin@elangwater.com', 'Super Admin', 'superadmin'],
            ['admin@elangwater.com', 'Admin Toko', 'admin-toko'],
            ['kasir@elangwater.com', 'Kasir', 'kasir'],
            ['gudang@elangwater.com', 'Petugas Gudang', 'gudang'],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'is_active' => true]
            );
            $user->syncRoles([$role]);
        }
    }
}
