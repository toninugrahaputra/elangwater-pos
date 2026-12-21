<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    private function admin(): User
    {
        return $this->userWithRole('superadmin');
    }

    public function test_superadmin_can_list_and_filter_users(): void
    {
        $admin = $this->admin();
        $this->userWithRole('kasir', ['name' => 'Siti Kasir']);
        $this->userWithRole('gudang', ['name' => 'Budi Gudang']);

        $this->actingAs($admin)->getJson('/api/users')
            ->assertOk()->assertJsonPath('meta.total', 3);

        $this->actingAs($admin)->getJson('/api/users?role=kasir')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Siti Kasir');

        $this->actingAs($admin)->getJson('/api/users?search=Gudang')
            ->assertOk()->assertJsonPath('meta.total', 1);

        $this->actingAs($admin)->getJson('/api/users?is_active=0')
            ->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_superadmin_can_create_user_with_role_and_password_is_hashed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'Petugas Baru',
            'email' => 'baru@example.test',
            'password' => 'dummy-pass-123',
            'role' => 'gudang',
        ])->assertCreated()
            ->assertJsonPath('data.roles.0', 'gudang')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password');

        $user = User::where('email', 'baru@example.test')->first();
        $this->assertTrue(Hash::check('dummy-pass-123', $user->password));
        $this->assertTrue($user->hasRole('gudang'));
    }

    public function test_create_user_validation_errors_are_422(): void
    {
        $admin = $this->admin();
        $this->userWithRole('kasir', ['email' => 'dipakai@example.test']);

        $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'X', 'email' => 'dipakai@example.test', 'password' => 'pendek', 'role' => 'tidak-ada',
        ])->assertStatus(422)->assertJsonValidationErrors(['email', 'password', 'role']);
    }

    public function test_superadmin_can_update_user_and_change_role(): void
    {
        $admin = $this->admin();
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($admin)->putJson("/api/users/{$kasir->id}", ['name' => 'Nama Baru'])
            ->assertOk()->assertJsonPath('data.name', 'Nama Baru');

        $this->actingAs($admin)->putJson("/api/users/{$kasir->id}/role", ['role' => 'admin-toko'])
            ->assertOk()->assertJsonPath('data.roles.0', 'admin-toko');

        $this->assertTrue($kasir->fresh()->hasRole('admin-toko'));
        $this->assertFalse($kasir->fresh()->hasRole('kasir'));
    }

    public function test_update_cannot_change_role_or_active_flag(): void
    {
        $admin = $this->admin();
        $kasir = $this->userWithRole('kasir');

        $this->actingAs($admin)->putJson("/api/users/{$kasir->id}", ['role' => 'superadmin', 'is_active' => false])->assertOk();

        $kasir->refresh();
        $this->assertTrue($kasir->hasRole('kasir'));
        $this->assertTrue($kasir->is_active);
    }

    public function test_deactivated_user_cannot_login_and_tokens_are_revoked(): void
    {
        $admin = $this->admin();
        $kasir = $this->userWithRole('kasir', ['password' => Hash::make('dummy-pass-123')]);
        $token = $kasir->createToken('hp')->plainTextToken;

        $this->actingAs($admin)->postJson("/api/users/{$kasir->id}/deactivate")
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->post('/login', ['email' => $kasir->email, 'password' => 'dummy-pass-123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);
        $this->assertGuest();
    }

    public function test_wrong_password_for_inactive_user_does_not_reveal_status(): void
    {
        $kasir = $this->userWithRole('kasir', ['is_active' => false, 'password' => Hash::make('dummy-pass-123')]);

        $this->post('/login', ['email' => $kasir->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_existing_session_of_deactivated_user_is_rejected(): void
    {
        $kasir = $this->userWithRole('kasir');
        $this->actingAs($kasir)->get('/pos')->assertOk();

        $kasir->update(['is_active' => false]);

        $this->actingAs($kasir->fresh())->get('/pos')->assertRedirect('/login');
        $this->actingAs($kasir->fresh())->getJson('/api/products')->assertForbidden();
    }

    public function test_reactivated_user_can_login_again(): void
    {
        $admin = $this->admin();
        $kasir = $this->userWithRole('kasir', ['is_active' => false, 'password' => Hash::make('dummy-pass-123')]);

        $this->actingAs($admin)->postJson("/api/users/{$kasir->id}/activate")
            ->assertOk()->assertJsonPath('data.is_active', true);

        $this->post('/logout');
        $this->post('/login', ['email' => $kasir->email, 'password' => 'dummy-pass-123'])->assertRedirect('/');
    }

    public function test_last_superadmin_cannot_be_deactivated_or_demoted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/api/users/{$admin->id}/deactivate")
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Superadmin terakhir tidak boleh dinonaktifkan.']);

        $this->actingAs($admin)->putJson("/api/users/{$admin->id}/role", ['role' => 'kasir'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Superadmin terakhir tidak boleh diturunkan rolenya.']);

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasRole('superadmin'));
    }

    public function test_superadmin_can_be_demoted_when_another_active_superadmin_exists(): void
    {
        $first = $this->admin();
        $second = $this->admin();

        $this->actingAs($first)->putJson("/api/users/{$second->id}/role", ['role' => 'kasir'])->assertOk();
        $this->assertTrue($second->fresh()->hasRole('kasir'));

        // Sekarang $first tinggal satu-satunya.
        $this->actingAs($first)->postJson("/api/users/{$first->id}/deactivate")->assertStatus(422);
    }

    public function test_inactive_superadmin_does_not_count_as_a_spare(): void
    {
        $first = $this->admin();
        $this->userWithRole('superadmin', ['is_active' => false]);

        $this->actingAs($first)->postJson("/api/users/{$first->id}/deactivate")->assertStatus(422);
    }

    public function test_non_superadmin_cannot_manage_users(): void
    {
        $kasir = $this->userWithRole('kasir');
        $other = $this->userWithRole('gudang');

        $this->actingAs($kasir)->postJson("/api/users/{$other->id}/deactivate")->assertForbidden();
        $this->actingAs($kasir)->putJson("/api/users/{$other->id}/role", ['role' => 'superadmin'])->assertForbidden();
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->actingAs($this->admin())->getJson('/api/users/9999')->assertNotFound();
    }
}
