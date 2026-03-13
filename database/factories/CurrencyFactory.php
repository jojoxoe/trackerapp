<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Currency>
 */
class CurrencyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->currencyCode() . ' Currency',
            'symbol' => fake()->randomElement(['$', '€', '£', '¥', '₩', '₹']),
            'decimal_places' => 2,
            'is_active' => true,
        ];
    }
}