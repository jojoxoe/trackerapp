<?php

namespace App\Models;

use Database\Factories\UserSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    /** @use HasFactory<UserSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'theme',
        'notification_email',
        'notification_push',
        'monthly_summary',
        'budget_alert_threshold',
    ];

    protected function casts(): array
    {
        return [
            'notification_email' => 'boolean',
            'notification_push' => 'boolean',
            'monthly_summary' => 'boolean',
            'budget_alert_threshold' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}