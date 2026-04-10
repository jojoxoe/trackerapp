<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BudgetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $budgets = Budget::query()
            ->where('user_id', $request->user()->id)
            ->with('categories')
            ->active()
            ->orderByDesc('created_at')
            ->get();

        $budgets->each(function ($budget) use ($request) {
            $budget->spent = $this->calculateSpent($budget, $request->user()->id);
        });

        return BudgetResource::collection($budgets);
    }

    public function store(StoreBudgetRequest $request): JsonResponse
    {
        $budget = $request->user()->budgets()->create($request->safe()->except('categories'));

        if ($request->has('categories')) {
            $syncData = collect($request->input('categories'))->mapWithKeys(function ($cat) {
                return [$cat['id'] => ['amount' => $cat['amount']]];
            })->all();

            $budget->categories()->sync($syncData);
        }

        return response()->json([
            'budget' => new BudgetResource($budget->load('categories')),
        ], 201);
    }

    public function show(Budget $budget, Request $request): JsonResponse
    {
        $this->authorize('view', $budget);

        $budget->load('categories');
        $budget->spent = $this->calculateSpent($budget, $request->user()->id);

        return response()->json([
            'budget' => new BudgetResource($budget),
        ]);
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): JsonResponse
    {
        $this->authorize('update', $budget);

        $budget->update($request->safe()->except('categories'));

        if ($request->has('categories')) {
            $syncData = collect($request->input('categories'))->mapWithKeys(function ($cat) {
                return [$cat['id'] => ['amount' => $cat['amount']]];
            })->all();

            $budget->categories()->sync($syncData);
        }

        return response()->json([
            'budget' => new BudgetResource($budget->fresh()->load('categories')),
        ]);
    }

    public function destroy(Budget $budget): JsonResponse
    {
        $this->authorize('delete', $budget);

        $budget->delete();

        return response()->json(null, 204);
    }

    private function calculateSpent(Budget $budget, int $userId): float
    {
        $categoryIds = $budget->categories->pluck('id');

        $directQuery = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->where('transaction_date', '>=', $budget->start_date);

        if ($budget->end_date) {
            $directQuery->where('transaction_date', '<=', $budget->end_date);
        }

        if ($categoryIds->isNotEmpty()) {
            $directQuery->whereIn('category_id', $categoryIds);
        }

        $directSpent = (float) $directQuery->sum('amount');

        if ($categoryIds->isEmpty()) {
            return $directSpent;
        }

        $splitSpent = TransactionSplit::query()
            ->join('transactions', 'transaction_splits.transaction_id', '=', 'transactions.id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->where('transactions.transaction_date', '>=', $budget->start_date)
            ->when($budget->end_date, fn ($query) => $query->where('transactions.transaction_date', '<=', $budget->end_date))
            ->whereIn('transaction_splits.category_id', $categoryIds)
            ->sum('transaction_splits.amount');

        return $directSpent + (float) $splitSpent;
    }
}
