<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'icon',
        'color',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeSystemDefaults(Builder $query): Builder
    {
        return $query->whereNull('user_id')->where('is_default', true);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $query) use ($userId): void {
            $query->where('user_id', $userId)
                ->orWhere(function (Builder $defaultQuery) use ($userId): void {
                    $defaultQuery
                        ->whereNull('user_id')
                        ->where('is_default', true)
                        ->whereNotExists(function (QueryBuilder $subQuery) use ($userId): void {
                            $subQuery->selectRaw('1')
                                ->from('categories as user_categories')
                                ->where('user_categories.user_id', $userId)
                                ->whereNull('user_categories.deleted_at')
                                ->whereColumn('user_categories.name', 'categories.name')
                                ->whereColumn('user_categories.type', 'categories.type');
                        });
                });
        });
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where(function (Builder $query) use ($type): void {
            $query->where('type', $type)->orWhere('type', 'both');
        });
    }

    /**
     * @return array<int, array{name: string, type: 'expense'|'income'|'both', icon: string, color: string, sort_order: int}>
     */
    public static function defaultDefinitions(): array
    {
        return [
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
            ['name' => 'Salary', 'type' => 'income', 'icon' => 'briefcase', 'color' => '#6B7280', 'sort_order' => 1],
            ['name' => 'Freelance', 'type' => 'income', 'icon' => 'code', 'color' => '#6B7280', 'sort_order' => 2],
            ['name' => 'Investments', 'type' => 'income', 'icon' => 'trending-up', 'color' => '#6B7280', 'sort_order' => 3],
            ['name' => 'Business', 'type' => 'income', 'icon' => 'building', 'color' => '#6B7280', 'sort_order' => 4],
            ['name' => 'Gifts', 'type' => 'income', 'icon' => 'gift', 'color' => '#6B7280', 'sort_order' => 5],
            ['name' => 'Other Income', 'type' => 'income', 'icon' => 'dollar', 'color' => '#6B7280', 'sort_order' => 6],
            ['name' => 'Transfer', 'type' => 'both', 'icon' => 'repeat', 'color' => '#6B7280', 'sort_order' => 20],
        ];
    }

    /**
     * @return array<int, array{user_id: int, name: string, type: 'expense'|'income'|'both', icon: string, color: string, is_default: true, sort_order: int}>
     */
    public static function defaultDefinitionsForUser(int $userId): array
    {
        return array_map(
            fn (array $category): array => array_merge($category, [
                'user_id' => $userId,
                'is_default' => true,
            ]),
            static::defaultDefinitions()
        );
    }

    public static function provisionDefaultsForUser(User $user): void
    {
        if ($user->categories()->exists()) {
            return;
        }

        $user->categories()->createMany(static::defaultDefinitionsForUser($user->id));
    }
}
