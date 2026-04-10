<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $categoryRule = Rule::exists('categories', 'id')->where(function ($query): void {
            $query->where(function ($categoryQuery): void {
                $categoryQuery
                    ->where('user_id', $this->user()->id)
                    ->orWhereNull('user_id');
            });
        });

        $paymentMethodRule = Rule::exists('payment_methods', 'id')->where(function ($query): void {
            $query->where('user_id', $this->user()->id);
        });

        return [
            'category_id' => ['nullable', $categoryRule],
            'payment_method_id' => ['nullable', $paymentMethodRule],
            'type' => ['sometimes', 'string', 'in:income,expense'],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'description' => ['sometimes', 'string', 'max:255'],
            'transaction_date' => ['sometimes', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:255'],
            'splits' => ['sometimes', 'array', 'min:2'],
            'splits.*.category_id' => ['required_with:splits', $categoryRule],
            'splits.*.amount' => ['required_with:splits', 'numeric', 'min:0.01'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->has('splits')) {
                    return;
                }

                $splits = $this->input('splits', []);

                if (! is_array($splits) || count($splits) === 0) {
                    return;
                }

                $splitTotal = collect($splits)->sum(fn (array $split): float => (float) ($split['amount'] ?? 0));
                $amount = (float) $this->input('amount', $this->route('transaction')?->amount ?? 0);

                if (abs($splitTotal - $amount) > 0.009) {
                    $validator->errors()->add('splits', 'Split amounts must equal the transaction amount.');
                }
            },
        ];
    }
}
