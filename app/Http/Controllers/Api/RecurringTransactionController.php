<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecurringTransactionRequest;
use App\Http\Requests\UpdateRecurringTransactionRequest;
use App\Http\Resources\RecurringTransactionResource;
use App\Models\RecurringTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RecurringTransactionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $recurring = RecurringTransaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod'])
            ->orderByDesc('created_at')
            ->get();

        return RecurringTransactionResource::collection($recurring);
    }

    public function store(StoreRecurringTransactionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['next_due_date'] = $data['start_date'];

        $recurring = $request->user()->recurringTransactions()->create($data);

        return response()->json([
            'recurring_transaction' => new RecurringTransactionResource($recurring->load(['category', 'paymentMethod'])),
        ], 201);
    }

    public function update(UpdateRecurringTransactionRequest $request, RecurringTransaction $recurringTransaction): JsonResponse
    {
        $this->authorize('update', $recurringTransaction);

        $recurringTransaction->update($request->validated());

        return response()->json([
            'recurring_transaction' => new RecurringTransactionResource($recurringTransaction->fresh()->load(['category', 'paymentMethod'])),
        ]);
    }

    public function destroy(RecurringTransaction $recurringTransaction): JsonResponse
    {
        $this->authorize('delete', $recurringTransaction);

        $recurringTransaction->delete();

        return response()->json(null, 204);
    }

    public function toggle(RecurringTransaction $recurringTransaction): JsonResponse
    {
        $this->authorize('update', $recurringTransaction);

        $recurringTransaction->update([
            'is_active' => ! $recurringTransaction->is_active,
        ]);

        return response()->json([
            'recurring_transaction' => new RecurringTransactionResource($recurringTransaction->fresh()->load(['category', 'paymentMethod'])),
        ]);
    }
}