<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RecurringTransaction>
 */
class RecurringTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'type' => fake()->randomElement(['income', 'expense']),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'description' => fake()->sentence(3),
            'frequency' => fake()->randomElement(['daily', 'weekly', 'biweekly', 'monthly', 'quarterly', 'yearly']),
            'next_due_date' => fake()->dateTimeBetween('now', '+1 month'),
            'last_processed_date' => null,
            'start_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'end_date' => null,
            'is_active' => true,
            'notes' => fake()->optional(0.3)->sentence(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}