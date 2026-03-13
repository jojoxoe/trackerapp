<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private function sanitizeForCsv(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    public function transactions(Request $request): StreamedResponse
    {
        $transactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod'])
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('date_from'), fn ($q, $date) => $q->where('transaction_date', '>=', $date))
            ->when($request->query('date_to'), fn ($q, $date) => $q->where('transaction_date', '<=', $date))
            ->orderByDesc('transaction_date')
            ->get();

        $filename = 'transactions_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Type', 'Category', 'Description', 'Amount', 'Payment Method', 'Notes']);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->transaction_date->format('Y-m-d'),
                    $t->type,
                    $this->sanitizeForCsv($t->category?->name ?? 'Uncategorized'),
                    $this->sanitizeForCsv($t->description),
                    $t->amount,
                    $this->sanitizeForCsv($t->paymentMethod?->name ?? '-'),
                    $this->sanitizeForCsv($t->notes ?? ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function report(Request $request): StreamedResponse
    {
        $request->validate([
            'month' => ['sometimes', 'date_format:Y-m'],
        ]);

        $month = $request->query('month', now()->format('Y-m'));
        $startDate = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = \Carbon\Carbon::createFromFormat('Y-m', $month)->endOfMonth();

        $transactions = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'paymentMethod'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderByDesc('transaction_date')
            ->get();

        $income = $transactions->where('type', 'income')->sum('amount');
        $expenses = $transactions->where('type', 'expense')->sum('amount');

        $filename = "report_{$month}.csv";

        return response()->streamDownload(function () use ($transactions, $income, $expenses, $month) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ["Monthly Report - {$month}"]);
            fputcsv($handle, ['Total Income', $income]);
            fputcsv($handle, ['Total Expenses', $expenses]);
            fputcsv($handle, ['Net', $income - $expenses]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date', 'Type', 'Category', 'Description', 'Amount', 'Payment Method']);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->transaction_date->format('Y-m-d'),
                    $t->type,
                    $this->sanitizeForCsv($t->category?->name ?? 'Uncategorized'),
                    $this->sanitizeForCsv($t->description),
                    $t->amount,
                    $this->sanitizeForCsv($t->paymentMethod?->name ?? '-'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}