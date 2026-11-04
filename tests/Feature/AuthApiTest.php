<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_register_verifies_the_email_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Георги',
            'email' => 'georgi@example.com',
            'password' => 'parola123',
            'password_confirmation' => 'parola123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Георги')
            ->assertJsonPath('user.email', 'georgi@example.com')
            ->assertJsonPath('user.email_verified', true);

        $user = User::query()->where('email', 'georgi@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->email_verified_at->isToday());
        $this->assertSame(1, UserToken::query()->where('user_id', $user->id)->count());

        $this->withToken($response->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'georgi@example.com');
    }

    public function test_register_rejects_a_duplicate_email_a_short_password_and_a_mismatch(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Георги',
            'email' => 'demo@obyavi.test',
            'password' => 'parola123',
            'password_confirmation' => 'parola123',
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Този имейл вече е регистриран.');

        $this->postJson('/api/auth/register', [
            'name' => 'Георги',
            'email' => 'new@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'Паролата трябва да е поне 8 символа.');

        $this->postJson('/api/auth/register', [
            'name' => 'Георги',
            'email' => 'new@example.com',
            'password' => 'parola123',
            'password_confirmation' => 'другa123',
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'Паролите не съвпадат.');

        $this->assertNull(User::query()->where('email', 'new@example.com')->first());
    }

    public function test_the_demo_user_can_log_in_and_log_out(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'demo@obyavi.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.name', 'Демо')
            ->assertJsonPath('user.email_verified', true);

        $token = $response->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/ads')->assertUnauthorized();
    }

    public function test_a_wrong_password_does_not_log_the_user_in(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'demo@obyavi.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Грешен имейл или парола.');

        $this->assertSame(0, UserToken::query()->count());
    }
}
