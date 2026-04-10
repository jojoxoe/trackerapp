<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $monthlyIncome = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyExpenses = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $totalIncome = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'income')
            ->sum('amount');

        $totalExpenses = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->sum('amount');

        $activeBudgets = Budget::query()
            ->where('user_id', $userId)
            ->active()
            ->with('categories')
            ->get();

        $totalBudget = $activeBudgets->sum('amount');
        $totalBudgetSpent = 0;

        foreach ($activeBudgets as $budget) {
            $totalBudgetSpent += $this->calculateBudgetSpent($budget, $userId);
        }

        return response()->json([
            'balance' => $totalIncome - $totalExpenses,
            'monthly_income' => (float) $monthlyIncome,
            'monthly_expenses' => (float) $monthlyExpenses,
            'total_budget' => (float) $totalBudget,
            'total_budget_spent' => (float) $totalBudgetSpent,
            'budget_remaining' => (float) ($totalBudget - $totalBudgetSpent),
        ]);
    }

    public function recent(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod', 'splits.category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'transactions' => TransactionResource::collection($transactions),
        ]);
    }

    private function calculateBudgetSpent(Budget $budget, int $userId): float
    {
        $categoryIds = $budget->categories->pluck('id');

        $directSpent = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->where('transaction_date', '>=', $budget->start_date)
            ->when($budget->end_date, fn ($query) => $query->where('transaction_date', '<=', $budget->end_date))
            ->when($categoryIds->isNotEmpty(), fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->sum('amount');

        if ($categoryIds->isEmpty()) {
            return (float) $directSpent;
        }

        $splitSpent = TransactionSplit::query()
            ->join('transactions', 'transaction_splits.transaction_id', '=', 'transactions.id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->where('transactions.transaction_date', '>=', $budget->start_date)
            ->when($budget->end_date, fn ($query) => $query->where('transactions.transaction_date', '<=', $budget->end_date))
            ->whereIn('transaction_splits.category_id', $categoryIds)
            ->sum('transaction_splits.amount');

        return (float) $directSpent + (float) $splitSpent;
    }
}
