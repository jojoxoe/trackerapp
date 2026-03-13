<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->word(),
            'type' => fake()->randomElement(['expense', 'income', 'both']),
            'icon' => fake()->randomElement(['shopping-cart', 'home', 'car', 'utensils', 'briefcase', 'heart', 'gift']),
            'color' => fake()->hexColor(),
            'is_default' => false,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function systemDefault(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'is_default' => true,
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['type' => 'expense']);
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => 'income']);
    }
}