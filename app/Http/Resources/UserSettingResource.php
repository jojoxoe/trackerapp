<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSettingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'theme' => $this->theme,
            'email_notifications' => $this->email_notifications,
            'push_notifications' => $this->push_notifications,
            'budget_alert_threshold' => $this->budget_alert_threshold,
        ];
    }
}