<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_exchange_credentials_for_a_token(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas(AuditLog::class, ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_wrong_passwords_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'phpunit',
        ])->assertJsonValidationErrors('email');
    }

    public function test_deactivated_users_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ])->assertJsonValidationErrors('email');
    }
}
