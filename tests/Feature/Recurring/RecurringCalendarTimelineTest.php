<?php

namespace Tests\Feature\Recurring;

use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringCalendarTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_returns_monthly_due_dates_with_paid_status(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $monthStart = now()->addMonth()->startOfMonth();
        $month = $monthStart->format('Y-m');
        $paidDueDate = $monthStart->copy()->addDays(3);
        $unpaidDueDate = $monthStart->copy()->addDays(10);

        $category = Category::factory()->expense()->create([
            'user_id' => $user->id,
            'name' => 'Bills',
        ]);

        $paymentMethod = PaymentMethod::factory()->create([
            'user_id' => $user->id,
            'name' => 'Bank Account',
        ]);

        $paidRecurring = RecurringTransaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'payment_method_id' => $paymentMethod->id,
            'type' => 'expense',
            'amount' => 2500,
            'description' => 'Internet Bill',
            'frequency' => 'monthly',
            'start_date' => $paidDueDate->format('Y-m-d'),
            'next_due_date' => $paidDueDate->format('Y-m-d'),
            'is_active' => true,
        ]);

        $unpaidRecurring = RecurringTransaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'payment_method_id' => $paymentMethod->id,
            'type' => 'expense',
            'amount' => 6200,
            'description' => 'Rent',
            'frequency' => 'monthly',
            'start_date' => $unpaidDueDate->format('Y-m-d'),
            'next_due_date' => $unpaidDueDate->format('Y-m-d'),
            'is_active' => true,
        ]);

        Transaction::factory()->expense()->recurring()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'payment_method_id' => $paymentMethod->id,
            'recurring_transaction_id' => $paidRecurring->id,
            'amount' => 2500,
            'description' => 'Internet Bill',
            'transaction_date' => $paidDueDate->format('Y-m-d'),
        ]);

        $otherCategory = Category::factory()->expense()->create([
            'user_id' => $otherUser->id,
        ]);

        $otherPaymentMethod = PaymentMethod::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $otherRecurring = RecurringTransaction::factory()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'payment_method_id' => $otherPaymentMethod->id,
            'frequency' => 'monthly',
            'start_date' => $paidDueDate->format('Y-m-d'),
            'next_due_date' => $paidDueDate->format('Y-m-d'),
            'is_active' => true,
        ]);

        Transaction::factory()->expense()->recurring()->create([
            'user_id' => $otherUser->id,
            'category_id' => $otherCategory->id,
            'payment_method_id' => $otherPaymentMethod->id,
            'recurring_transaction_id' => $otherRecurring->id,
            'transaction_date' => $paidDueDate->format('Y-m-d'),
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/api/recurring-transactions/calendar?month='.$month);

        $response
            ->assertOk()
            ->assertJsonPath('month', $month)
            ->assertJsonCount(2, 'timeline');

        $timeline = collect($response->json('timeline'));

        $paidEntry = $timeline->first(function (array $entry) use ($paidRecurring, $paidDueDate): bool {
            return data_get($entry, 'recurring_transaction.id') === $paidRecurring->id
                && $entry['due_date'] === $paidDueDate->format('Y-m-d');
        });

        $this->assertNotNull($paidEntry);
        $this->assertTrue((bool) $paidEntry['is_paid']);
        $this->assertSame('paid', $paidEntry['status']);

        $unpaidEntry = $timeline->first(function (array $entry) use ($unpaidRecurring, $unpaidDueDate): bool {
            return data_get($entry, 'recurring_transaction.id') === $unpaidRecurring->id
                && $entry['due_date'] === $unpaidDueDate->format('Y-m-d');
        });

        $this->assertNotNull($unpaidEntry);
        $this->assertFalse((bool) $unpaidEntry['is_paid']);

        $this->assertNull($timeline->first(function (array $entry) use ($otherRecurring): bool {
            return data_get($entry, 'recurring_transaction.id') === $otherRecurring->id;
        }));
    }
}
