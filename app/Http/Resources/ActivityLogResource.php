<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'description' => $this->description,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'ip_address' => $this->maskedIp(),
            'properties' => $this->properties,
            'created_at' => $this->created_at,
        ];
    }

    private function maskedIp(): ?string
    {
        if (! $this->ip_address) {
            return null;
        }

        $parts = explode('.', $this->ip_address);

        if (count($parts) === 4) {
            return $parts[0] . '.***.***.' . $parts[3];
        }

        return $this->ip_address;
    }
}