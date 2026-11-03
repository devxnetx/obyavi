<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_a_visitor_can_register_and_the_email_is_confirmed(): void
    {
        $this->post('/registratsiya', [
            'name' => 'Георги',
            'email' => 'georgi@example.com',
            'password' => 'parola123',
            'password_confirmation' => 'parola123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();

        $user = User::query()->where('email', 'georgi@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->email_verified_at->isToday());

        $this->get('/')->assertOk()->assertSee('Георги');
    }

    public function test_registration_rejects_a_duplicate_email_and_a_short_password(): void
    {
        $this->from('/registratsiya')->post('/registratsiya', [
            'name' => 'Георги',
            'email' => 'demo@obyavi.test',
            'password' => 'parola123',
            'password_confirmation' => 'parola123',
        ])->assertRedirect('/registratsiya')->assertSessionHasErrors('email');

        $this->from('/registratsiya')->post('/registratsiya', [
            'name' => 'Георги',
            'email' => 'new@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertRedirect('/registratsiya')->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_the_demo_user_can_log_in_with_email(): void
    {
        $this->post('/login', [
            'email' => 'demo@obyavi.test',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs(User::query()->where('email', 'demo@obyavi.test')->firstOrFail());
        $this->get('/')->assertSee('Демо');
    }

    public function test_a_wrong_password_does_not_log_the_user_in(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'demo@obyavi.test',
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
