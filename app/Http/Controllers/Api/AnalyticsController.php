<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function monthlyTrend(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $months = (int) $request->query('months', 12);
        $startDate = Carbon::now()->subMonths($months - 1)->startOfMonth();

        $data = Transaction::query()
            ->where('user_id', $userId)
            ->where('transaction_date', '>=', $startDate)
            ->select(
                DB::raw("DATE_FORMAT(transaction_date, '%Y-%m') as month"),
                'type',
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month', 'type')
            ->orderBy('month')
            ->get();

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $monthKey = Carbon::now()->subMonths($months - 1 - $i)->format('Y-m');
            $result[$monthKey] = ['income' => 0, 'expense' => 0];
        }

        foreach ($data as $row) {
            if (isset($result[$row->month])) {
                $result[$row->month][$row->type] = (float) $row->total;
            }
        }

        return response()->json([
            'trend' => collect($result)->map(fn ($values, $month) => array_merge(['month' => $month], $values))->values(),
        ]);
    }

    public function categoryBreakdown(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['sometimes', 'date_format:Y-m'],
            'type' => ['sometimes', 'string', 'in:income,expense'],
        ]);

        $userId = $request->user()->id;
        $month = $request->query('month', Carbon::now()->format('Y-m'));
        $type = $request->query('type', 'expense');

        $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $month)->endOfMonth();

        $directCategoryData = Transaction::query()
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', $type)
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->whereNotNull('transactions.category_id')
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->select('categories.name', 'categories.color', 'categories.icon', DB::raw('SUM(transactions.amount) as total'))
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->get();

        $splitCategoryData = TransactionSplit::query()
            ->join('transactions', 'transaction_splits.transaction_id', '=', 'transactions.id')
            ->join('categories', 'transaction_splits.category_id', '=', 'categories.id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', $type)
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->select('categories.name', 'categories.color', 'categories.icon', DB::raw('SUM(transaction_splits.amount) as total'))
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->get();

        $data = $directCategoryData
            ->concat($splitCategoryData)
            ->groupBy(fn ($row) => implode('|', [$row->name, $row->color, $row->icon]))
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'name' => $first->name,
                    'color' => $first->color,
                    'icon' => $first->icon,
                    'total' => (float) $group->sum(fn ($row): float => (float) $row->total),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return response()->json([
            'breakdown' => $data,
        ]);
    }

    public function incomeVsExpense(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $months = (int) $request->query('months', 6);
        $startDate = Carbon::now()->subMonths($months - 1)->startOfMonth();

        $data = Transaction::query()
            ->where('user_id', $userId)
            ->where('transaction_date', '>=', $startDate)
            ->select(
                DB::raw("DATE_FORMAT(transaction_date, '%Y-%m') as month"),
                'type',
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month', 'type')
            ->orderBy('month')
            ->get();

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $monthKey = Carbon::now()->subMonths($months - 1 - $i)->format('Y-m');
            $result[] = [
                'month' => $monthKey,
                'income' => (float) $data->where('month', $monthKey)->where('type', 'income')->first()?->total ?? 0,
                'expense' => (float) $data->where('month', $monthKey)->where('type', 'expense')->first()?->total ?? 0,
            ];
        }

        return response()->json(['comparison' => $result]);
    }
}
