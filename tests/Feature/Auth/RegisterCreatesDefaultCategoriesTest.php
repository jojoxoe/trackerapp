<?php

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterCreatesDefaultCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_default_categories_for_the_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated();

        $userId = $response->json('user.id');

        $this->assertNotNull($userId);
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'currency' => 'PHP',
        ]);

        $expectedCategories = Category::defaultDefinitions();

        $this->assertDatabaseCount('categories', count($expectedCategories));

        foreach ($expectedCategories as $category) {
            $this->assertDatabaseHas('categories', [
                'user_id' => $userId,
                'name' => $category['name'],
                'type' => $category['type'],
                'icon' => $category['icon'],
                'color' => $category['color'],
                'is_default' => true,
                'sort_order' => $category['sort_order'],
            ]);
        }
    }

    public function test_fetching_categories_provisions_defaults_for_existing_user_without_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $expectedCategoryCount = count(Category::defaultDefinitions());

        $this->assertDatabaseCount('categories', 0);

        $response = $this->getJson('/api/categories');

        $response
            ->assertOk()
            ->assertJsonCount($expectedCategoryCount, 'data');

        $this->assertDatabaseCount('categories', $expectedCategoryCount);
        $this->assertSame($expectedCategoryCount, Category::query()->where('user_id', $user->id)->count());

        $this->getJson('/api/categories')->assertOk()->assertJsonCount($expectedCategoryCount, 'data');

        $this->assertDatabaseCount('categories', $expectedCategoryCount);
    }
}
