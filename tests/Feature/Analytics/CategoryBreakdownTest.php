<?php

namespace Tests\Feature\Analytics;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryBreakdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_breakdown_loads_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $foodCategory = Category::factory()->expense()->create([
            'user_id' => $user->id,
            'name' => 'Food',
            'color' => '#334155',
            'icon' => 'utensils',
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $foodCategory->id,
            'payment_method_id' => null,
            'transaction_date' => now()->startOfMonth()->addDay(),
            'amount' => 120,
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $foodCategory->id,
            'payment_method_id' => null,
            'transaction_date' => now()->startOfMonth()->addDays(2),
            'amount' => 80,
        ]);

        $householdCategory = Category::factory()->expense()->create([
            'user_id' => $user->id,
            'name' => 'Household',
            'color' => '#475569',
            'icon' => 'home-cat',
        ]);

        $splitTransaction = Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => null,
            'payment_method_id' => null,
            'transaction_date' => now()->startOfMonth()->addDays(4),
            'amount' => 100,
        ]);

        $splitTransaction->splits()->createMany([
            ['category_id' => $foodCategory->id, 'amount' => 30],
            ['category_id' => $householdCategory->id, 'amount' => 70],
        ]);

        $otherCategory = Category::factory()->expense()->create([
            'user_id' => $otherUser->id,
            'name' => 'Other User Category',
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'payment_method_id' => null,
            'transaction_date' => now()->startOfMonth()->addDay(),
            'amount' => 500,
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/api/analytics/category-breakdown?type=expense&month='.now()->format('Y-m'));

        $response->assertOk();

        $breakdown = $response->json('breakdown');
        $breakdownByName = collect($breakdown)->keyBy('name');

        $this->assertCount(2, $breakdown);
        $this->assertSame('#334155', $breakdownByName['Food']['color']);
        $this->assertSame('utensils', $breakdownByName['Food']['icon']);
        $this->assertSame(230.0, (float) $breakdownByName['Food']['total']);
        $this->assertSame('#475569', $breakdownByName['Household']['color']);
        $this->assertSame('home-cat', $breakdownByName['Household']['icon']);
        $this->assertSame(70.0, (float) $breakdownByName['Household']['total']);
    }
}
