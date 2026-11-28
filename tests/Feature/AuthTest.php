<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'a@b.test']);

        $this->post('/login', ['email' => 'a@b.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'a@b.test']);

        $this->from('/login')->post('/login', ['email' => 'a@b.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_registration_always_creates_a_customer(): void
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@test.dev', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
            'role' => 'admin', // must be ignored (mass-assignment protection)
        ])->assertRedirect('/dashboard');

        $this->assertSame('customer', User::where('email', 'eve@test.dev')->first()->role->value);
    }

    public function test_api_login_returns_token_and_user_endpoint_works(): void
    {
        User::factory()->create(['email' => 'api@test.dev']);

        $token = $this->postJson('/api/login', ['email' => 'api@test.dev', 'password' => 'password'])
            ->assertOk()->assertJsonStructure(['user' => ['id', 'email', 'role'], 'token'])->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/user')->assertOk()->assertJsonPath('user.email', 'api@test.dev');
    }

    public function test_api_login_with_invalid_credentials_returns_422(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody@test.dev', 'password' => 'nope'])
            ->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['email']]);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401)->assertExactJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_api_register_creates_customer_and_returns_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Api User', 'email' => 'new@test.dev', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonStructure(['token']);
    }
}
