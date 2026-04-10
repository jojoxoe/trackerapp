<?php

namespace Tests\Feature\PaymentMethods;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultPaymentMethodsProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_philippine_default_payment_methods_for_the_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated();

        $userId = $response->json('user.id');

        $this->assertNotNull($userId);

        $expectedMethods = PaymentMethod::defaultDefinitions();

        $this->assertDatabaseCount('payment_methods', count($expectedMethods));

        foreach ($expectedMethods as $method) {
            $this->assertDatabaseHas('payment_methods', [
                'user_id' => $userId,
                'name' => $method['name'],
                'type' => $method['type'],
                'details' => null,
                'is_default' => $method['is_default'],
                'sort_order' => $method['sort_order'],
            ]);
        }

        $this->assertSame(1, PaymentMethod::query()->where('user_id', $userId)->where('is_default', true)->count());
    }

    public function test_fetching_payment_methods_provisions_defaults_for_existing_user_without_methods(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $expectedMethodCount = count(PaymentMethod::defaultDefinitions());

        $this->assertDatabaseCount('payment_methods', 0);

        $response = $this->getJson('/api/payment-methods');

        $response
            ->assertOk()
            ->assertJsonCount($expectedMethodCount, 'data');

        $this->assertDatabaseCount('payment_methods', $expectedMethodCount);
        $this->assertSame($expectedMethodCount, PaymentMethod::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, PaymentMethod::query()->where('user_id', $user->id)->where('is_default', true)->count());

        $this->getJson('/api/payment-methods')->assertOk()->assertJsonCount($expectedMethodCount, 'data');

        $this->assertDatabaseCount('payment_methods', $expectedMethodCount);
    }
}
