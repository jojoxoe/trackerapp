<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $transactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod'])
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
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
        $transaction = $request->user()->transactions()->create($request->validated());

        return response()->json([
            'transaction' => new TransactionResource($transaction->load(['category', 'paymentMethod'])),
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        return response()->json([
            'transaction' => new TransactionResource($transaction->load(['category', 'paymentMethod'])),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('update', $transaction);

        $transaction->update($request->validated());

        return response()->json([
            'transaction' => new TransactionResource($transaction->fresh()->load(['category', 'paymentMethod'])),
        ]);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return response()->json(null, 204);
    }
}