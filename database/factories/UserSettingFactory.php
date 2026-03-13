<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserSetting>
 */
class UserSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'theme' => fake()->randomElement(['dark', 'light']),
            'email_notifications' => fake()->boolean(80),
            'push_notifications' => fake()->boolean(60),
            'budget_alert_threshold' => fake()->numberBetween(50, 90),
        ];
    }
}