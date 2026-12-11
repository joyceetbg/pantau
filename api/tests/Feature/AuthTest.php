<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Agnes',
            'username' => 'agnes',
            'email' => 'agnes@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'username', 'email'], 'token']);

        $this->assertDatabaseHas('users', ['username' => 'agnes']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_protected_route_requires_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_rate_limit_is_per_client_ip_behind_proxy(): void
    {
        $user = User::factory()->create();
        $attempt = fn (string $ip) => $this->withHeaders(['X-Forwarded-For' => $ip])
            ->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']) // IP proxy yang sama
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'salah']);

        foreach (range(1, 10) as $i) {
            $attempt('203.0.113.1');
        }

        $attempt('203.0.113.1')->assertTooManyRequests();
        $attempt('198.51.100.7')->assertUnprocessable(); // pengunjung lain tidak ikut terblokir
    }
}
