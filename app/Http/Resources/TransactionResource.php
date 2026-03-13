<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
            'description' => $this->description,
            'transaction_date' => $this->transaction_date->format('Y-m-d'),
            'notes' => $this->notes,
            'receipt_path' => $this->receipt_path,
            'location' => $this->location,
            'is_recurring' => $this->is_recurring,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'payment_method' => new PaymentMethodResource($this->whenLoaded('paymentMethod')),
            'created_at' => $this->created_at,
        ];
    }
}