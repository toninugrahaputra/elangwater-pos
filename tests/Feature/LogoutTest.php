<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    public function test_authenticated_user_can_logout_and_session_ends(): void
    {
        $user = $this->userWithRole('kasir');

        $this->actingAs($user)->get('/')->assertOk();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->get('/')->assertRedirect('/login');
    }

    public function test_logout_without_login_redirects_to_login(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_navbar_has_logout_form_with_csrf(): void
    {
        $user = $this->userWithRole('superadmin');

        $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('action="'.route('logout').'"', $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    public function test_login_and_logout_are_recorded_in_activity_logs(): void
    {
        $user = $this->userWithRole('kasir', ['password' => Hash::make('dummy-pass-123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'dummy-pass-123'])
            ->assertRedirect('/');
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'login']);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'logout']);
        $this->assertSame(2, ActivityLog::where('user_id', $user->id)->count());
    }

    public function test_api_logout_revokes_the_current_token_only(): void
    {
        $user = $this->userWithRole('kasir');
        $current = $user->createToken('perangkat-a')->plainTextToken;
        $other = $user->createToken('perangkat-b')->plainTextToken;

        $this->withToken($current)->getJson('/api/user')->assertOk();

        $this->withToken($current)->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['success' => true, 'data' => null]);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // Guard di-cache per proses tes, jadi reset sebelum request berikutnya.
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/user')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/user')->assertOk();

        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'logout']);
    }

    public function test_api_logout_requires_authentication(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
