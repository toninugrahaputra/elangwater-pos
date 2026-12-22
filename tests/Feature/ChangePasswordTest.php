<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    private const OLD = 'dummy-pass-123';
    private const NEW = 'Lebih-Aman-2026';

    private function user(string $role = 'kasir', array $attrs = []): User
    {
        return $this->userWithRole($role, $attrs + ['password' => self::OLD]);
    }

    private function change(User $user, array $override = [])
    {
        return $this->actingAs($user)->putJson('/api/user/password', array_merge([
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ], $override));
    }

    public function test_user_can_change_own_password_and_only_the_new_one_works_afterwards(): void
    {
        $user = $this->user();

        $this->change($user)->assertOk()->assertJsonPath('success', true);

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check(self::NEW, $fresh->password));
        $this->assertFalse(Hash::check(self::OLD, $fresh->password));
        $this->assertNotSame(self::NEW, $fresh->password, 'harus tersimpan sebagai hash');

        $this->app['auth']->forgetGuards();
        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertSessionHasErrors();
        $this->post('/login', ['email' => $user->email, 'password' => self::NEW])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('everyRole')]
    public function test_every_role_can_change_its_own_password_without_a_special_permission(string $role): void
    {
        $user = $this->user($role);

        $this->change($user)->assertOk();
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
    }

    public static function everyRole(): array
    {
        return ['superadmin' => ['superadmin'], 'admin-toko' => ['admin-toko'], 'kasir' => ['kasir'], 'gudang' => ['gudang']];
    }

    public function test_wrong_current_password_is_rejected_and_nothing_changes(): void
    {
        $user = $this->user();
        $before = $user->password;

        $this->change($user, ['current_password' => 'salah-total'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password')
            ->assertJsonPath('errors.current_password.0', 'Kata sandi saat ini salah.');

        $this->assertSame($before, $user->fresh()->password);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'password_changed']);
    }

    public function test_confirmation_must_match(): void
    {
        $user = $this->user();

        $this->change($user, ['password_confirmation' => 'beda-sama-sekali'])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi baru tidak cocok.');
        $this->change($user, ['password_confirmation' => null])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $user = $this->user();

        $this->change($user, ['password' => self::OLD, 'password_confirmation' => self::OLD])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Kata sandi baru harus berbeda dari kata sandi saat ini.');
    }

    public function test_short_weak_and_overlong_passwords_are_rejected(): void
    {
        $user = $this->user();

        $short = 'Abc1234'; // 7 karakter
        $this->change($user, ['password' => $short, 'password_confirmation' => $short])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Kata sandi baru minimal 8 karakter.');

        foreach (['password123', '12345678', 'PassWord1', 'QWERTYUIOP'] as $weak) {
            $this->change($user, ['password' => $weak, 'password_confirmation' => $weak])
                ->assertStatus(422)->assertJsonPath('errors.password.0', 'Kata sandi baru terlalu mudah ditebak. Gunakan kombinasi yang lebih unik.');
        }

        $long = str_repeat('a', 73).'1';
        $this->change($user, ['password' => $long, 'password_confirmation' => $long])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Kata sandi baru paling banyak 72 karakter.');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_required_fields(): void
    {
        $this->actingAs($this->user())->putJson('/api/user/password', [])
            ->assertStatus(422)->assertJsonValidationErrors(['current_password', 'password']);
    }

    public function test_guests_and_inactive_users_are_refused(): void
    {
        $this->putJson('/api/user/password', ['current_password' => self::OLD, 'password' => self::NEW, 'password_confirmation' => self::NEW])
            ->assertUnauthorized();

        $inactive = $this->user('kasir', ['is_active' => false]);
        $this->change($inactive)->assertForbidden();
        $this->assertTrue(Hash::check(self::OLD, $inactive->fresh()->password));
    }

    public function test_only_the_logged_in_users_own_password_can_change(): void
    {
        $me = $this->user('kasir');
        $other = $this->user('kasir');

        // Klien tidak bisa menunjuk akun lain lewat id, email, atau kolom lain.
        $this->change($me, ['id' => $other->id, 'user_id' => $other->id, 'email' => $other->email])->assertOk();

        $this->assertTrue(Hash::check(self::NEW, $me->fresh()->password));
        $this->assertTrue(Hash::check(self::OLD, $other->fresh()->password));
        $this->assertNotSame($other->email, $me->fresh()->email);
    }

    public function test_other_api_tokens_are_revoked_but_the_current_one_keeps_working(): void
    {
        $user = $this->user();
        $current = $user->createToken('perangkat-ini');
        $user->createToken('perangkat-lain-1');
        $user->createToken('perangkat-lain-2');
        $this->assertSame(3, $user->tokens()->count());

        $this->withToken($current->plainTextToken)->putJson('/api/user/password', [
            'current_password' => self::OLD, 'password' => self::NEW, 'password_confirmation' => self::NEW,
        ])->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame($current->accessToken->id, $user->tokens()->first()->id);

        $this->app['auth']->forgetGuards();
        $this->withToken($current->plainTextToken)->getJson('/api/user')->assertOk();
    }

    public function test_remember_token_is_rotated(): void
    {
        $user = $this->user('kasir', ['remember_token' => 'token-lama-perangkat-lain']);

        $this->change($user)->assertOk();

        $this->assertNotSame('token-lama-perangkat-lain', $user->fresh()->remember_token);
        $this->assertSame(60, strlen($user->fresh()->remember_token));
    }

    public function test_the_change_is_written_to_the_activity_log_without_leaking_the_password(): void
    {
        $user = $this->user();

        $this->change($user)->assertOk();

        $log = ActivityLog::where('action', 'password_changed')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->getMorphClass(), $log->subject_type);
        $this->assertSame($user->id, (int) $log->subject_id);
        $this->assertStringNotContainsString(self::NEW, json_encode($log->toArray()));
        $this->assertStringNotContainsString(self::OLD, json_encode($log->toArray()));
    }

    public function test_wrong_current_password_attempts_are_rate_limited(): void
    {
        $user = $this->user();

        for ($i = 1; $i <= 5; $i++) {
            $this->change($user, ['current_password' => "tebakan-{$i}"])->assertStatus(422);
        }

        // Percobaan ke-6 ditolak walau kata sandi saat ini sudah benar.
        $response = $this->change($user)->assertStatus(429);
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->json('message'));
        $this->assertNotNull($response->headers->get('Retry-After'));
        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));

        // Pembatasan per user: akun lain tidak ikut terkunci.
        $this->change($this->user())->assertOk();
    }

    public function test_validation_mistakes_do_not_count_towards_the_limit_and_success_resets_it(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 8; $i++) {
            $this->change($user, ['password' => 'terlalu', 'password_confirmation' => 'terlalu'])->assertStatus(422);
        }
        $this->assertSame(0, RateLimiter::attempts('change-password:'.$user->id));

        $this->change($user, ['current_password' => 'salah'])->assertStatus(422);
        $this->assertSame(1, RateLimiter::attempts('change-password:'.$user->id));

        $this->change($user)->assertOk();
        $this->assertSame(0, RateLimiter::attempts('change-password:'.$user->id), 'berhasil menghapus hitungan');
    }

    public function test_session_started_before_the_change_is_logged_out_on_the_next_page_request(): void
    {
        $user = $this->user();

        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertRedirect();
        $this->get('/akun/password')->assertOk();

        // Kata sandi diganti dari perangkat lain: hash di database berubah, hash di sesi ini tidak.
        $user->forceFill(['password' => self::NEW])->save();

        // Permintaan berikutnya berjalan di proses baru: guard memuat ulang user dari database.
        $this->app['auth']->forgetGuards();
        $this->get('/akun/password')->assertRedirect('/login');
    }

    public function test_the_session_that_made_the_change_stays_logged_in(): void
    {
        $user = $this->user();
        $origin = rtrim(config('app.url'), '/');

        $this->post('/login', ['email' => $user->email, 'password' => self::OLD])->assertRedirect();
        $this->get('/akun/password')->assertOk();

        // Permintaan stateful dari SPA yang sama (cookie sesi + Origin yang dikenal Sanctum).
        $this->withHeaders(['Origin' => $origin, 'Referer' => $origin.'/akun/password'])->putJson('/api/user/password', [
            'current_password' => self::OLD, 'password' => self::NEW, 'password_confirmation' => self::NEW,
        ])->assertOk();

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));

        // Permintaan berikutnya berjalan di proses baru (guard bawaan kembali ke web).
        $this->app['auth']->shouldUse('web');
        $this->app['auth']->forgetGuards();
        $this->get('/akun/password')->assertOk();
    }

    public function test_page_is_available_to_every_logged_in_role_and_hidden_from_guests(): void
    {
        $this->get('/akun/password')->assertRedirect('/login');

        foreach (['superadmin', 'admin-toko', 'kasir', 'gudang'] as $role) {
            $this->flushSession();
            $this->app['auth']->forgetGuards();
            $html = $this->actingAs($this->user($role))->get('/akun/password')->assertOk()->getContent();
            $this->assertStringContainsString('id="change-password-form"', $html, $role);
            $this->assertStringContainsString('name="current_password"', $html);
            $this->assertStringContainsString('name="password_confirmation"', $html);
        }
    }

    public function test_navbar_links_to_the_page_for_kasir_too(): void
    {
        $html = $this->actingAs($this->user('kasir'))->get('/akun/password')->getContent();

        $this->assertStringContainsString('href="'.route('akun.password').'"', $html);
    }

    public function test_password_policy_is_case_insensitive(): void
    {
        $this->assertTrue(PasswordPolicy::isWeak('PassWord123'));
        $this->assertTrue(PasswordPolicy::isWeak('12345678'));
        $this->assertFalse(PasswordPolicy::isWeak('Lebih-Aman-2026'));
    }
}
