<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\InitialAdminSeeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Jalur produksi tidak boleh menghasilkan akun berkata sandi bawaan.
 */
class SeederTest extends TestCase
{
    private function setInitialAdmin(?string $name, ?string $email, ?string $password): void
    {
        config(['app.initial_admin' => ['name' => $name, 'email' => $email, 'password' => $password]]);
    }

    private function asProduction(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertTrue($this->app->environment('production'));
    }

    /** Memanggil seeder langsung; db:seed menanyakan konfirmasi interaktif di production. */
    private function runSeeder(string $class): void
    {
        (new $class)->setContainer($this->app)->run();
    }

    public function test_initial_admin_creates_active_superadmin_with_hashed_password(): void
    {
        $this->setInitialAdmin('Pemilik', 'pemilik@example.test', 'kata-sandi-uji-123');

        $this->runSeeder(InitialAdminSeeder::class);

        $user = User::where('email', 'pemilik@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('superadmin'));
        $this->assertTrue($user->is_active);
        $this->assertSame('Pemilik', $user->name);
        $this->assertTrue(Hash::check('kata-sandi-uji-123', $user->password));
        $this->assertNotSame('kata-sandi-uji-123', $user->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_initial_admin_stops_with_clear_error_when_any_variable_is_empty(): void
    {
        foreach ([
            [null, 'a@example.test', 'kata-sandi-uji-123', 'INITIAL_ADMIN_NAME'],
            ['Pemilik', null, 'kata-sandi-uji-123', 'INITIAL_ADMIN_EMAIL'],
            ['Pemilik', 'a@example.test', null, 'INITIAL_ADMIN_PASSWORD'],
            ['Pemilik', '', '', 'INITIAL_ADMIN_PASSWORD'],
        ] as [$name, $email, $password, $expected]) {
            $this->setInitialAdmin($name, $email, $password);

            try {
                $this->runSeeder(InitialAdminSeeder::class);
                $this->fail("Seeder seharusnya berhenti saat {$expected} kosong.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
                $this->assertStringContainsString('berhenti', $e->getMessage());
            }
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_initial_admin_rejects_weak_short_or_invalid_values(): void
    {
        foreach ([
            ['Pemilik', 'a@example.test', 'password', 'terlalu'],
            ['Pemilik', 'a@example.test', 'pendek1', 'terlalu pendek'],
            ['Pemilik', 'bukan-email', 'kata-sandi-uji-123', 'bukan alamat email'],
        ] as [$name, $email, $password, $needle]) {
            $this->setInitialAdmin($name, $email, $password);

            try {
                $this->runSeeder(InitialAdminSeeder::class);
                $this->fail('Seeder seharusnya menolak nilai ini.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($needle, $e->getMessage());
            }
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_initial_admin_requires_roles_to_exist(): void
    {
        $this->setInitialAdmin('Pemilik', 'a@example.test', 'kata-sandi-uji-123');
        Role::query()->delete();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PermissionSeeder');

        $this->runSeeder(InitialAdminSeeder::class);
    }

    public function test_initial_admin_is_idempotent_and_never_resets_an_existing_password(): void
    {
        $this->setInitialAdmin('Pemilik', 'pemilik@example.test', 'kata-sandi-uji-123');
        $this->runSeeder(InitialAdminSeeder::class);

        $this->setInitialAdmin('Pemilik', 'pemilik@example.test', 'kata-sandi-baru-456');
        $this->runSeeder(InitialAdminSeeder::class);

        $user = User::where('email', 'pemilik@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('kata-sandi-uji-123', $user->password));
        $this->assertFalse(Hash::check('kata-sandi-baru-456', $user->password));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_demo_users_seeder_refuses_to_run_in_production(): void
    {
        $this->asProduction();

        try {
            $this->runSeeder(DemoUserSeeder::class);
            $this->fail('DemoUserSeeder harus menolak berjalan di production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_users_seeder_creates_four_accounts_outside_production(): void
    {
        $this->runSeeder(DemoUserSeeder::class);

        $this->assertSame(
            ['admin-toko', 'gudang', 'kasir', 'superadmin'],
            User::with('roles')->get()->flatMap->roles->pluck('name')->sort()->values()->all()
        );
    }

    public function test_database_seeder_in_production_creates_only_the_env_admin(): void
    {
        $this->asProduction();
        $this->setInitialAdmin('Pemilik', 'pemilik@example.test', 'kata-sandi-uji-123');

        $this->runSeeder(DatabaseSeeder::class);

        $this->assertSame(['pemilik@example.test'], User::pluck('email')->all());
        $this->assertDatabaseMissing('users', ['email' => 'superadmin@elangwater.com']);
        $this->assertSame(0, Brand::count(), 'data contoh tidak boleh masuk produksi');
    }

    public function test_database_seeder_in_production_stops_when_env_admin_is_missing(): void
    {
        $this->asProduction();
        $this->setInitialAdmin(null, null, null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('INITIAL_ADMIN_EMAIL');

        $this->runSeeder(DatabaseSeeder::class);
    }

    public function test_database_seeder_outside_production_loads_demo_accounts_and_sample_data(): void
    {
        $this->runSeeder(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'superadmin@elangwater.com']);
        $this->assertGreaterThan(0, Brand::count());
    }
}
