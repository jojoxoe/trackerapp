<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RecurringTransactionController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserSettingsController;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/register', RegisterController::class);
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('throttle:3,1')->group(function () {
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [LoginController::class, 'logout']);

    // Profile
    Route::get('/user', [ProfileController::class, 'show']);
    Route::put('/user/profile', [ProfileController::class, 'update']);
    Route::post('/user/avatar', [ProfileController::class, 'uploadAvatar']);

    // User Settings
    Route::get('/user/settings', [UserSettingsController::class, 'show']);
    Route::put('/user/settings', [UserSettingsController::class, 'update']);

    // Categories
    Route::apiResource('categories', CategoryController::class);

    // Transactions
    Route::apiResource('transactions', TransactionController::class);

    // Payment Methods
    Route::apiResource('payment-methods', PaymentMethodController::class)->except(['show']);

    // Budgets
    Route::apiResource('budgets', BudgetController::class);

    // Recurring Transactions
    Route::get('/recurring-transactions/calendar', [RecurringTransactionController::class, 'calendar']);
    Route::apiResource('recurring-transactions', RecurringTransactionController::class)->except(['show']);
    Route::post('/recurring-transactions/{recurringTransaction}/toggle', [RecurringTransactionController::class, 'toggle']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    // Dashboard
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
    Route::get('/dashboard/recent', [DashboardController::class, 'recent']);

    // Analytics
    Route::get('/analytics/monthly-trend', [AnalyticsController::class, 'monthlyTrend']);
    Route::get('/analytics/category-breakdown', [AnalyticsController::class, 'categoryBreakdown']);
    Route::get('/analytics/income-vs-expense', [AnalyticsController::class, 'incomeVsExpense']);

    // AI Assistant
    Route::get('/chatbot/context-summary', [ChatbotController::class, 'contextSummary']);
    Route::get('/chatbot/history', [ChatbotController::class, 'history']);
    Route::delete('/chatbot/history', [ChatbotController::class, 'clearHistory']);
    Route::post('/chatbot/chat', [ChatbotController::class, 'chat'])->middleware('throttle:chatbot');

    // Export
    Route::get('/export/transactions', [ExportController::class, 'transactions']);
    Route::get('/export/report', [ExportController::class, 'report']);

    // Currencies
    Route::get('/currencies', [CurrencyController::class, 'index']);
    Route::get('/currencies/convert', [CurrencyController::class, 'convert']);

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
});
