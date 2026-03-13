<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Budget>
 */
class BudgetFactory extends Factory
{
    public function definition(): array
    {
        $period = fake()->randomElement(['weekly', 'monthly', 'yearly']);
        $startDate = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true) . ' Budget',
            'amount' => fake()->randomFloat(2, 100, 10000),
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}