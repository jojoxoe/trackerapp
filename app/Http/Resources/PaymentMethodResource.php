<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'details' => $this->maskedDetails(),
            'is_default' => $this->is_default,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
        ];
    }

    private function maskedDetails(): ?string
    {
        if (! $this->details || strlen($this->details) <= 4) {
            return $this->details;
        }

        return str_repeat('*', strlen($this->details) - 4) . substr($this->details, -4);
    }
}