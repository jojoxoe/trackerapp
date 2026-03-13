<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // Expense categories
            ['name' => 'Food & Dining', 'type' => 'expense', 'icon' => 'utensils', 'color' => '#6B7280', 'sort_order' => 1],
            ['name' => 'Transportation', 'type' => 'expense', 'icon' => 'car', 'color' => '#6B7280', 'sort_order' => 2],
            ['name' => 'Housing', 'type' => 'expense', 'icon' => 'home-cat', 'color' => '#6B7280', 'sort_order' => 3],
            ['name' => 'Utilities', 'type' => 'expense', 'icon' => 'zap', 'color' => '#6B7280', 'sort_order' => 4],
            ['name' => 'Entertainment', 'type' => 'expense', 'icon' => 'film', 'color' => '#6B7280', 'sort_order' => 5],
            ['name' => 'Healthcare', 'type' => 'expense', 'icon' => 'heart', 'color' => '#6B7280', 'sort_order' => 6],
            ['name' => 'Shopping', 'type' => 'expense', 'icon' => 'shopping-bag', 'color' => '#6B7280', 'sort_order' => 7],
            ['name' => 'Education', 'type' => 'expense', 'icon' => 'book', 'color' => '#6B7280', 'sort_order' => 8],
            ['name' => 'Personal Care', 'type' => 'expense', 'icon' => 'smile', 'color' => '#6B7280', 'sort_order' => 9],
            ['name' => 'Insurance', 'type' => 'expense', 'icon' => 'shield', 'color' => '#6B7280', 'sort_order' => 10],
            ['name' => 'Other Expense', 'type' => 'expense', 'icon' => 'more-horizontal', 'color' => '#6B7280', 'sort_order' => 11],
            // Income categories
            ['name' => 'Salary', 'type' => 'income', 'icon' => 'briefcase', 'color' => '#6B7280', 'sort_order' => 1],
            ['name' => 'Freelance', 'type' => 'income', 'icon' => 'code', 'color' => '#6B7280', 'sort_order' => 2],
            ['name' => 'Investments', 'type' => 'income', 'icon' => 'trending-up', 'color' => '#6B7280', 'sort_order' => 3],
            ['name' => 'Business', 'type' => 'income', 'icon' => 'building', 'color' => '#6B7280', 'sort_order' => 4],
            ['name' => 'Gifts', 'type' => 'income', 'icon' => 'gift', 'color' => '#6B7280', 'sort_order' => 5],
            ['name' => 'Other Income', 'type' => 'income', 'icon' => 'dollar', 'color' => '#6B7280', 'sort_order' => 6],
            // Both
            ['name' => 'Transfer', 'type' => 'both', 'icon' => 'repeat', 'color' => '#6B7280', 'sort_order' => 20],
        ];

        foreach ($categories as $category) {
            Category::query()->create(array_merge($category, [
                'user_id' => null,
                'is_default' => true,
            ]));
        }
    }
}