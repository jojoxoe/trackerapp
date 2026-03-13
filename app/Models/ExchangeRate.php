<?php

namespace App\Models;

use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    protected $fillable = [
        'base_currency',
        'target_currency',
        'rate',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:8',
            'fetched_at' => 'datetime',
        ];
    }

    public static function getRate(string $from, string $to): ?float
    {
        if ($from === $to) {
            return 1.0;
        }

        $rate = static::query()
            ->where('base_currency', $from)
            ->where('target_currency', $to)
            ->latest('fetched_at')
            ->value('rate');

        return $rate ? (float) $rate : null;
    }

    public static function convert(float $amount, string $from, string $to): ?float
    {
        $rate = static::getRate($from, $to);

        return $rate ? round($amount * $rate, 2) : null;
    }
}