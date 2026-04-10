<?php

namespace Tests\Feature\Transactions;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SplitTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_split_transaction_with_multiple_categories(): void
    {
        $user = User::factory()->create();
        $foodCategory = Category::factory()->expense()->create(['user_id' => $user->id, 'name' => 'Food']);
        $householdCategory = Category::factory()->expense()->create(['user_id' => $user->id, 'name' => 'Household']);

        $this->actingAs($user);

        $response = $this->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 200,
            'description' => 'Supermarket receipt',
            'transaction_date' => now()->toDateString(),
            'splits' => [
                ['category_id' => $foodCategory->id, 'amount' => 120],
                ['category_id' => $householdCategory->id, 'amount' => 80],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('transaction.is_split', true)
            ->assertJsonCount(2, 'transaction.splits');

        $transactionId = $response->json('transaction.id');

        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 200.00,
        ]);

        $this->assertDatabaseHas('transaction_splits', [
            'transaction_id' => $transactionId,
            'category_id' => $foodCategory->id,
            'amount' => 120.00,
        ]);

        $this->assertDatabaseHas('transaction_splits', [
            'transaction_id' => $transactionId,
            'category_id' => $householdCategory->id,
            'amount' => 80.00,
        ]);
    }

    public function test_split_transaction_requires_split_amounts_to_match_total_amount(): void
    {
        $user = User::factory()->create();
        $foodCategory = Category::factory()->expense()->create(['user_id' => $user->id]);
        $householdCategory = Category::factory()->expense()->create(['user_id' => $user->id]);

        $this->actingAs($user);

        $response = $this->postJson('/api/transactions', [
            'type' => 'expense',
            'amount' => 200,
            'description' => 'Receipt with mismatch',
            'transaction_date' => now()->toDateString(),
            'splits' => [
                ['category_id' => $foodCategory->id, 'amount' => 100],
                ['category_id' => $householdCategory->id, 'amount' => 50],
            ],
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('splits');
    }
}
