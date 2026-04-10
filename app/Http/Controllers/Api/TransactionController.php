<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $transactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod', 'splits.category'])
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('category_id'), function (Builder $query, $id): void {
                $query->where(function (Builder $nestedQuery) use ($id): void {
                    $nestedQuery
                        ->where('transactions.category_id', $id)
                        ->orWhereHas('splits', function (Builder $splitQuery) use ($id): void {
                            $splitQuery->where('category_id', $id);
                        });
                });
            })
            ->when($request->query('payment_method_id'), fn ($q, $id) => $q->where('payment_method_id', $id))
            ->dateBetween($request->query('date_from'), $request->query('date_to'))
            ->amountBetween(
                $request->query('amount_min') ? (float) $request->query('amount_min') : null,
                $request->query('amount_max') ? (float) $request->query('amount_max') : null,
            )
            ->search($request->query('search'))
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 20));

        return TransactionResource::collection($transactions);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $splits = $validated['splits'] ?? [];
        unset($validated['splits']);

        if ($splits !== []) {
            $validated['category_id'] = null;
        }

        $transaction = DB::transaction(function () use ($request, $validated, $splits): Transaction {
            $transaction = $request->user()->transactions()->create($validated);
            $this->syncSplits($transaction, $splits);

            return $transaction;
        });

        return response()->json([
            'transaction' => new TransactionResource($transaction->load(['category', 'paymentMethod', 'splits.category'])),
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        return response()->json([
            'transaction' => new TransactionResource($transaction->load(['category', 'paymentMethod', 'splits.category'])),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('update', $transaction);

        $validated = $request->validated();
        $splits = $validated['splits'] ?? [];
        unset($validated['splits']);

        if ($splits !== []) {
            $validated['category_id'] = null;
        }

        DB::transaction(function () use ($transaction, $validated, $splits): void {
            $transaction->update($validated);
            $this->syncSplits($transaction, $splits);
        });

        return response()->json([
            'transaction' => new TransactionResource($transaction->fresh()->load(['category', 'paymentMethod', 'splits.category'])),
        ]);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return response()->json(null, 204);
    }

    /** @param array<int, array{category_id: int|string, amount: numeric-string|int|float}> $splits */
    private function syncSplits(Transaction $transaction, array $splits): void
    {
        $transaction->splits()->delete();

        if ($splits === []) {
            return;
        }

        $transaction->splits()->createMany(collect($splits)->map(fn (array $split): array => [
            'category_id' => $split['category_id'],
            'amount' => $split['amount'],
        ])->all());
    }
}
