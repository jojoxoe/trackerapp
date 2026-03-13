<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'base_currency' => 'USD',
            'target_currency' => fake()->randomElement(['EUR', 'GBP', 'JPY', 'IDR', 'SGD', 'MYR']),
            'rate' => fake()->randomFloat(8, 0.5, 16000),
            'fetched_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }
}