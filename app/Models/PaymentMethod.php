<?php

namespace App\Models;

use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'details',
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

    /**
     * @return array<int, array{name: string, type: 'cash'|'bank_transfer'|'credit_card'|'debit_card'|'e_wallet'|'other', details: null, is_default: bool, sort_order: int}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            ['name' => 'Cash', 'type' => 'cash', 'details' => null, 'is_default' => true, 'sort_order' => 1],
            ['name' => 'GCash', 'type' => 'e_wallet', 'details' => null, 'is_default' => false, 'sort_order' => 2],
            ['name' => 'Maya', 'type' => 'e_wallet', 'details' => null, 'is_default' => false, 'sort_order' => 3],
            ['name' => 'BDO', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 4],
            ['name' => 'BPI', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 5],
            ['name' => 'LandBank', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 6],
            ['name' => 'Metrobank', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 7],
            ['name' => 'UnionBank', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 8],
            ['name' => 'Security Bank', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 9],
            ['name' => 'PNB', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 10],
            ['name' => 'RCBC', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 11],
            ['name' => 'Chinabank', 'type' => 'bank_transfer', 'details' => null, 'is_default' => false, 'sort_order' => 12],
        ];
    }

    /**
     * @return array<int, array{user_id: int, name: string, type: 'cash'|'bank_transfer'|'credit_card'|'debit_card'|'e_wallet'|'other', details: null, is_default: bool, sort_order: int}>
     */
    public static function defaultDefinitionsForUser(int $userId): array
    {
        return array_map(
            fn (array $paymentMethod): array => array_merge($paymentMethod, ['user_id' => $userId]),
            static::defaultDefinitions()
        );
    }

    public static function provisionDefaultsForUser(User $user): void
    {
        if ($user->paymentMethods()->exists()) {
            return;
        }

        $user->paymentMethods()->createMany(static::defaultDefinitionsForUser($user->id));
    }
}
