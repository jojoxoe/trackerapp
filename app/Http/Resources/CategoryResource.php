<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'icon' => $this->icon,
            'color' => $this->color,
            'is_default' => $this->is_default,
            'is_system' => $this->user_id === null,
            'sort_order' => $this->sort_order,
            'transactions_count' => $this->whenCounted('transactions'),
            'created_at' => $this->created_at,
        ];
    }
}