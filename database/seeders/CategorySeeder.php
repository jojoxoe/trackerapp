<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (Category::defaultDefinitions() as $category) {
            Category::query()->updateOrCreate(
                [
                    'user_id' => null,
                    'name' => $category['name'],
                    'type' => $category['type'],
                ],
                array_merge($category, [
                    'is_default' => true,
                ])
            );
        }
    }
}
