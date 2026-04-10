<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginWithoutSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_user_payload_even_without_session_store_on_request(): void
    {
        $user = User::factory()->create([
            'email' => 'mobile@example.com',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'mobile@example.com',
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email);
    }
}
