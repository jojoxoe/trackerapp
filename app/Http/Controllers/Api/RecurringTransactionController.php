<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecurringTransactionRequest;
use App\Http\Requests\UpdateRecurringTransactionRequest;
use App\Http\Resources\RecurringTransactionResource;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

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

    public function calendar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'month' => ['sometimes', 'date_format:Y-m'],
        ]);

        $month = (string) ($validated['month'] ?? Carbon::today()->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $today = Carbon::today();

        $paidTransactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->whereNotNull('recurring_transaction_id')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->orderBy('transaction_date')
            ->get();

        $paidRecurringIds = $paidTransactions
            ->pluck('recurring_transaction_id')
            ->filter()
            ->unique()
            ->values();

        $recurringTransactions = RecurringTransaction::query()
            ->where('user_id', $request->user()->id)
            ->where(function ($query) use ($monthStart, $monthEnd, $paidRecurringIds): void {
                $query->where(function ($activeQuery) use ($monthStart, $monthEnd): void {
                    $activeQuery
                        ->where('is_active', true)
                        ->whereDate('start_date', '<=', $monthEnd)
                        ->where(function ($endDateQuery) use ($monthStart): void {
                            $endDateQuery
                                ->whereNull('end_date')
                                ->orWhereDate('end_date', '>=', $monthStart);
                        });
                });

                if ($paidRecurringIds->isNotEmpty()) {
                    $query->orWhereIn('id', $paidRecurringIds->all());
                }
            })
            ->with(['category', 'paymentMethod'])
            ->get();

        $paidByRecurringAndDate = $paidTransactions->groupBy(function (Transaction $transaction): string {
            return $transaction->recurring_transaction_id.'|'.$transaction->transaction_date->format('Y-m-d');
        });

        $timeline = collect();

        foreach ($recurringTransactions as $recurringTransaction) {
            $dueDates = $recurringTransaction->is_active
                ? $this->dueDatesInRange($recurringTransaction, $monthStart, $monthEnd)
                : collect();

            $dueDateKeys = $dueDates->map(fn (Carbon $date): string => $date->format('Y-m-d'));

            foreach ($dueDates as $dueDate) {
                $dueDateKey = $dueDate->format('Y-m-d');
                $paidTransaction = $paidByRecurringAndDate
                    ->get($recurringTransaction->id.'|'.$dueDateKey, collect())
                    ->first();

                $isPaid = $paidTransaction instanceof Transaction;

                $timeline->push([
                    'id' => $recurringTransaction->id.'-'.$dueDateKey,
                    'due_date' => $dueDateKey,
                    'status' => $isPaid ? 'paid' : ($dueDate->lt($today) ? 'overdue' : 'due'),
                    'is_paid' => $isPaid,
                    'paid_at' => $isPaid ? $paidTransaction->transaction_date->format('Y-m-d') : null,
                    'transaction_id' => $isPaid ? $paidTransaction->id : null,
                    'recurring_transaction' => $this->timelineRecurringPayload($recurringTransaction),
                ]);
            }

            $paidForRecurring = $paidTransactions
                ->where('recurring_transaction_id', $recurringTransaction->id)
                ->values();

            foreach ($paidForRecurring as $paidTransaction) {
                $paidDate = $paidTransaction->transaction_date->format('Y-m-d');

                if ($dueDateKeys->contains($paidDate)) {
                    continue;
                }

                $timeline->push([
                    'id' => $recurringTransaction->id.'-'.$paidDate,
                    'due_date' => $paidDate,
                    'status' => 'paid',
                    'is_paid' => true,
                    'paid_at' => $paidDate,
                    'transaction_id' => $paidTransaction->id,
                    'recurring_transaction' => $this->timelineRecurringPayload($recurringTransaction),
                ]);
            }
        }

        return response()->json([
            'month' => $month,
            'start_date' => $monthStart->format('Y-m-d'),
            'end_date' => $monthEnd->format('Y-m-d'),
            'timeline' => $timeline
                ->sortBy(function (array $entry): string {
                    return $entry['due_date'].'-'.$entry['recurring_transaction']['description'];
                })
                ->values()
                ->all(),
        ]);
    }

    /** @return Collection<int, Carbon> */
    private function dueDatesInRange(RecurringTransaction $recurringTransaction, Carbon $rangeStart, Carbon $rangeEnd): Collection
    {
        $startDate = Carbon::parse($recurringTransaction->start_date)->startOfDay();

        if ($startDate->gt($rangeEnd)) {
            return collect();
        }

        $endDate = $recurringTransaction->end_date
            ? Carbon::parse($recurringTransaction->end_date)->startOfDay()
            : null;

        if ($endDate && $endDate->lt($rangeStart)) {
            return collect();
        }

        $cursor = $startDate->copy();

        while ($cursor->lt($rangeStart)) {
            $cursor = $this->incrementDueDate($cursor, $recurringTransaction->frequency);

            if ($endDate && $cursor->gt($endDate)) {
                return collect();
            }
        }

        $dueDates = collect();

        while ($cursor->lte($rangeEnd) && (! $endDate || $cursor->lte($endDate))) {
            $dueDates->push($cursor->copy());
            $cursor = $this->incrementDueDate($cursor, $recurringTransaction->frequency);
        }

        return $dueDates;
    }

    private function incrementDueDate(Carbon $date, string $frequency): Carbon
    {
        $nextDate = $date->copy();

        return match ($frequency) {
            'daily' => $nextDate->addDay(),
            'weekly' => $nextDate->addWeek(),
            'biweekly' => $nextDate->addWeeks(2),
            'monthly' => $nextDate->addMonth(),
            'quarterly' => $nextDate->addMonths(3),
            'yearly' => $nextDate->addYear(),
            default => $nextDate->addMonth(),
        };
    }

    /** @return array<string, mixed> */
    private function timelineRecurringPayload(RecurringTransaction $recurringTransaction): array
    {
        return [
            'id' => $recurringTransaction->id,
            'type' => $recurringTransaction->type,
            'amount' => (float) $recurringTransaction->amount,
            'description' => $recurringTransaction->description,
            'frequency' => $recurringTransaction->frequency,
            'is_active' => $recurringTransaction->is_active,
            'category' => $recurringTransaction->category
                ? [
                    'id' => $recurringTransaction->category->id,
                    'name' => $recurringTransaction->category->name,
                    'color' => $recurringTransaction->category->color,
                    'icon' => $recurringTransaction->category->icon,
                ]
                : null,
            'payment_method' => $recurringTransaction->paymentMethod
                ? [
                    'id' => $recurringTransaction->paymentMethod->id,
                    'name' => $recurringTransaction->paymentMethod->name,
                    'type' => $recurringTransaction->paymentMethod->type,
                ]
                : null,
        ];
    }
}
