<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(['cash', 'bank_transfer', 'credit_card', 'debit_card', 'e_wallet', 'other']);
        $names = [
            'cash' => 'Cash',
            'bank_transfer' => fake()->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
            'credit_card' => 'Credit Card ' . fake()->randomElement(['Visa', 'Mastercard']),
            'debit_card' => 'Debit Card ' . fake()->randomElement(['Visa', 'Mastercard']),
            'e_wallet' => fake()->randomElement(['GoPay', 'OVO', 'Dana', 'ShopeePay']),
            'other' => fake()->word(),
        ];

        return [
            'user_id' => User::factory(),
            'name' => $names[$type],
            'type' => $type,
            'details' => null,
            'is_default' => false,
            'sort_order' => 0,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}