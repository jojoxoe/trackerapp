<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessRecurringTransactions extends Command
{
    protected $signature = 'transactions:process-recurring';

    protected $description = 'Process due recurring transactions and create actual transactions';

    public function handle(): int
    {
        $dueTransactions = RecurringTransaction::query()
            ->active()
            ->dueOn(Carbon::today())
            ->get();

        $count = 0;

        foreach ($dueTransactions as $recurring) {
            if ($recurring->end_date && Carbon::today()->gt($recurring->end_date)) {
                $recurring->update(['is_active' => false]);

                continue;
            }

            Transaction::query()->create([
                'user_id' => $recurring->user_id,
                'category_id' => $recurring->category_id,
                'payment_method_id' => $recurring->payment_method_id,
                'type' => $recurring->type,
                'amount' => $recurring->amount,
                'description' => $recurring->description,
                'transaction_date' => Carbon::today(),
                'notes' => 'Auto-generated from recurring transaction',
                'is_recurring' => true,
                'recurring_transaction_id' => $recurring->id,
            ]);

            $recurring->update([
                'last_processed_date' => Carbon::today(),
                'next_due_date' => $this->calculateNextDueDate($recurring),
            ]);

            $count++;
        }

        $this->info("Processed {$count} recurring transactions.");

        return Command::SUCCESS;
    }

    private function calculateNextDueDate(RecurringTransaction $recurring): Carbon
    {
        $current = Carbon::parse($recurring->next_due_date);

        return match ($recurring->frequency) {
            'daily' => $current->addDay(),
            'weekly' => $current->addWeek(),
            'biweekly' => $current->addWeeks(2),
            'monthly' => $current->addMonth(),
            'quarterly' => $current->addMonths(3),
            'yearly' => $current->addYear(),
        };
    }
}