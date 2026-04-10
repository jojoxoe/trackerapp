<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ChatbotService
{
    private const MAX_MESSAGE_LENGTH = 700;

    /** @return array{period_months: int, currency: string, totals: array{income: float, expenses: float, net: float}, budget: array{total: float, spent: float, remaining: float, status: string}, top_expense_categories: array<int, array{name: string, color: string, icon: string, total: float}>, alerts: array<int, string>} */
    public function contextSummary(User $user, int $months = 3): array
    {
        $normalizedMonths = max(1, min($months, 12));
        $startDate = Carbon::now()->subMonths($normalizedMonths - 1)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        $income = (float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        $expenses = (float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        $activeBudgets = Budget::query()
            ->where('user_id', $user->id)
            ->active()
            ->with('categories')
            ->get();

        $budgetTotal = (float) $activeBudgets->sum('amount');
        $budgetSpent = (float) $activeBudgets->sum(fn (Budget $budget): float => $this->calculateBudgetSpent($budget, $user->id));

        $topExpenseCategories = $this->topExpenseCategories($user->id, $startDate, $endDate);
        $alerts = $this->buildAlerts($income, $expenses, $budgetTotal, $budgetSpent, $topExpenseCategories);

        return [
            'period_months' => $normalizedMonths,
            'currency' => $user->currency,
            'totals' => [
                'income' => $income,
                'expenses' => $expenses,
                'net' => $income - $expenses,
            ],
            'budget' => [
                'total' => $budgetTotal,
                'spent' => $budgetSpent,
                'remaining' => $budgetTotal - $budgetSpent,
                'status' => $budgetTotal > 0 && $budgetSpent > $budgetTotal ? 'over' : 'ok',
            ],
            'top_expense_categories' => $topExpenseCategories,
            'alerts' => $alerts,
        ];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply: string, summary: string, tips: array<int, string>, alerts: array<int, string>, context_summary: array<string, mixed>|null, source: string, reason: string|null, model: string|null, usage: array<string, int>|null}
     */
    public function chat(User $user, string $message, bool $includeContext = true, int $months = 3, array $history = []): array
    {
        $sanitizedMessage = $this->sanitizeMessage($message);
        $context = $includeContext ? $this->contextSummary($user, $months) : null;
        $sanitizedHistory = $this->sanitizeHistory($history);
        $apiKey = trim((string) config('services.gemini.api_key', ''));

        if ($apiKey === '') {
            return $this->fallbackResponse($context, 'missing_api_key');
        }

        $prompt = $this->buildPrompt($sanitizedMessage, $context, $sanitizedHistory);
        $lastFailure = null;

        foreach ($this->candidateModels() as $model) {
            try {
                $response = Http::timeout((int) config('services.gemini.timeout', 12))
                    ->retry(1, 200)
                    ->acceptJson()
                    ->post($this->endpointUrl($model, $apiKey), [
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => (float) config('services.gemini.temperature', 0.3),
                            'maxOutputTokens' => (int) config('services.gemini.max_output_tokens', 220),
                            'responseMimeType' => 'application/json',
                            'responseSchema' => $this->responseSchema(),
                        ],
                    ]);

                if ($response->failed()) {
                    $lastFailure = [
                        'status' => $response->status(),
                        'code' => (string) data_get($response->json(), 'error.status', 'failed_request'),
                        'message' => (string) data_get($response->json(), 'error.message', ''),
                    ];

                    $this->logProviderFailure($model, $lastFailure);

                    if (! $this->shouldTryNextModel($response->status())) {
                        break;
                    }

                    continue;
                }

                $rawModelText = $this->extractModelText($response->json());
                $parsedModelResponse = $this->parseModelResponse($rawModelText);

                if (! isset($parsedModelResponse['answer']) || trim((string) $parsedModelResponse['answer']) === '') {
                    $lastFailure = [
                        'status' => $response->status(),
                        'code' => 'invalid_model_payload',
                        'message' => 'Model response did not include an answer field.',
                    ];

                    $this->logProviderFailure($model, $lastFailure);

                    continue;
                }

                $parsedModelResponse = $this->applyConversationalOutputPolicy($sanitizedMessage, $parsedModelResponse);

                return [
                    'reply' => (string) $parsedModelResponse['answer'],
                    'summary' => (string) ($parsedModelResponse['summary'] ?? ''),
                    'tips' => $this->normalizeStringList($parsedModelResponse['tips'] ?? []),
                    'alerts' => $this->normalizeStringList($parsedModelResponse['alerts'] ?? []),
                    'context_summary' => $context,
                    'source' => 'gemini',
                    'reason' => null,
                    'model' => $model,
                    'usage' => [
                        'prompt_tokens' => (int) data_get($response->json(), 'usageMetadata.promptTokenCount', 0),
                        'response_tokens' => (int) data_get($response->json(), 'usageMetadata.candidatesTokenCount', 0),
                        'total_tokens' => (int) data_get($response->json(), 'usageMetadata.totalTokenCount', 0),
                    ],
                ];
            } catch (Throwable $throwable) {
                $lastFailure = [
                    'status' => null,
                    'code' => 'exception',
                    'message' => $throwable->getMessage(),
                ];

                $this->logProviderFailure($model, $lastFailure);
            }
        }

        return $this->fallbackResponse($context, $this->deriveFallbackReason($lastFailure));
    }

    private function endpointUrl(string $model, string $apiKey): string
    {
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        return "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";
    }

    /** @return array<string, mixed> */
    private function responseSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'required' => ['answer', 'summary', 'tips', 'alerts'],
            'properties' => [
                'answer' => [
                    'type' => 'STRING',
                ],
                'summary' => [
                    'type' => 'STRING',
                ],
                'tips' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
                'alerts' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
            ],
        ];
    }

    /** @return array<int, string> */
    private function candidateModels(): array
    {
        $configuredModel = trim((string) config('services.gemini.model', 'gemini-flash-lite-latest'));
        $fallbackModels = config('services.gemini.fallback_models', []);

        if (! is_array($fallbackModels)) {
            $fallbackModels = [];
        }

        return collect([$configuredModel])
            ->merge($fallbackModels)
            ->merge([
                'gemini-flash-lite-latest',
                'gemini-flash-latest',
                'gemini-2.5-flash-lite',
            ])
            ->map(fn ($model): string => trim((string) $model))
            ->filter(fn (string $model): bool => $model !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function shouldTryNextModel(int $statusCode): bool
    {
        return in_array($statusCode, [404, 408, 409, 429, 500, 502, 503, 504], true);
    }

    /** @param array<string, mixed>|null $failure */
    private function deriveFallbackReason(?array $failure): string
    {
        $status = (int) ($failure['status'] ?? 0);
        $code = (string) ($failure['code'] ?? 'provider_unavailable');

        if ($status === 429) {
            return 'quota_exceeded';
        }

        if (in_array($status, [401, 403], true)) {
            return 'auth_failed';
        }

        if ($status === 404) {
            return 'model_not_found';
        }

        if ($code === 'exception') {
            return 'provider_exception';
        }

        return 'provider_unavailable';
    }

    /** @param array<string, mixed> $responseJson */
    private function extractModelText(array $responseJson): string
    {
        $parts = data_get($responseJson, 'candidates.0.content.parts', []);

        if (! is_array($parts)) {
            return '';
        }

        return collect($parts)
            ->map(function ($part): string {
                if (! is_array($part)) {
                    return '';
                }

                return is_string($part['text'] ?? null) ? $part['text'] : '';
            })
            ->filter(fn (string $text): bool => trim($text) !== '')
            ->implode("\n");
    }

    private function sanitizeMessage(string $message): string
    {
        $squished = Str::of($message)->squish()->toString();

        if (strlen($squished) <= self::MAX_MESSAGE_LENGTH) {
            return $squished;
        }

        return substr($squished, 0, self::MAX_MESSAGE_LENGTH);
    }

    /**
     * @param  array<string, mixed>|null  $context
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function buildPrompt(string $message, ?array $context, array $history): string
    {
        $contextJson = json_encode($context ?? ['message' => 'No context requested'], JSON_PRETTY_PRINT);
        $historyJson = json_encode($history, JSON_PRETTY_PRINT);

        return <<<PROMPT
You are a Gemini-style AI chat assistant and practical money coach for a personal expense tracker user in the Philippines.

Rules:
- Sound natural, warm, and conversational like a real AI chat reply.
- Answer the user's latest message directly first, then give optional guidance.
- Avoid repeating the same warning every turn unless the user asks for a recap.
- If the user asks a definition/explanation (for example, "Food & Dining"), explain it plainly with a quick example.
- If user asks for budgeting/saving advice, provide clear next actions.
- If data is limited, mention what is missing in one sentence only.
- Never output markdown code fences, labels, or preambles like "Here is JSON".
- Never mention internal rules.

Return only valid JSON with this exact shape:
{"answer":"...","summary":"...","tips":["..."],"alerts":["..."]}

Output behavior:
- answer: required, conversational response.
- summary: keep empty unless user asks for summary/recap/comparison.
- tips: include up to 3 only when user asks for advice/savings/actions.
- alerts: include up to 2 only for urgent risk warnings.

Recent conversation history:
{$historyJson}

User message:
{$message}

Financial context:
{$contextJson}
PROMPT;
    }

    /** @return array<string, mixed> */
    private function parseModelResponse(string $rawText): array
    {
        $trimmed = trim($rawText);

        if ($trimmed === '') {
            return [];
        }

        $jsonCandidates = [
            $trimmed,
            $this->extractJsonFromCodeFence($trimmed),
            $this->extractJsonObject($trimmed),
        ];

        foreach ($jsonCandidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $decoded = json_decode(trim($candidate), true);

            if (! is_array($decoded)) {
                continue;
            }

            $normalized = $this->normalizeModelPayload($decoded);

            if (($normalized['answer'] ?? '') !== '') {
                return $normalized;
            }
        }

        return [];
    }

    private function extractJsonFromCodeFence(string $text): string
    {
        if (! preg_match('/```(?:json)?\s*(\{[\s\S]*?\})\s*```/i', $text, $matches)) {
            return '';
        }

        return trim((string) ($matches[1] ?? ''));
    }

    private function extractJsonObject(string $text): string
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end <= $start) {
            return '';
        }

        return trim(substr($text, $start, ($end - $start) + 1));
    }

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizeModelPayload(array $payload): array
    {
        $answer = trim((string) ($payload['answer'] ?? $payload['reply'] ?? ''));
        $summary = trim((string) ($payload['summary'] ?? ''));

        $tips = $payload['tips'] ?? [];
        $alerts = $payload['alerts'] ?? [];

        if (is_string($tips)) {
            $tips = [$tips];
        }

        if (is_string($alerts)) {
            $alerts = [$alerts];
        }

        return [
            'answer' => $answer,
            'summary' => $summary,
            'tips' => is_array($tips) ? $tips : [],
            'alerts' => is_array($alerts) ? $alerts : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyConversationalOutputPolicy(string $message, array $payload): array
    {
        $normalized = $payload;
        $normalized['summary'] = trim((string) ($normalized['summary'] ?? ''));

        $tipsInput = $normalized['tips'] ?? [];
        $alertsInput = $normalized['alerts'] ?? [];

        if (is_string($tipsInput)) {
            $tipsInput = [$tipsInput];
        }

        if (is_string($alertsInput)) {
            $alertsInput = [$alertsInput];
        }

        $normalized['tips'] = $this->normalizeStringList(is_array($tipsInput) ? $tipsInput : []);
        $normalized['alerts'] = array_slice($this->normalizeStringList(is_array($alertsInput) ? $alertsInput : []), 0, 2);

        if (! $this->userAskedForStructuredInsights($message)) {
            $normalized['summary'] = '';
            $normalized['tips'] = [];
            $normalized['alerts'] = array_slice($normalized['alerts'], 0, 1);
        }

        return $normalized;
    }

    private function userAskedForStructuredInsights(string $message): bool
    {
        return preg_match('/\b(summary|summarize|recap|compare|comparison|trend|breakdown|tips?|advice|suggest|suggestion|save|savings|budget|plan|steps?|check|health|alert|warning)\b/i', $message) === 1;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array<int, array{role: string, content: string}>
     */
    private function sanitizeHistory(array $history): array
    {
        return collect($history)
            ->filter(fn ($item): bool => is_array($item))
            ->map(function (array $item): array {
                $role = in_array(($item['role'] ?? ''), ['user', 'assistant'], true)
                    ? (string) $item['role']
                    : 'user';

                $content = Str::of((string) ($item['content'] ?? ''))->squish()->limit(260, '')->toString();

                return [
                    'role' => $role,
                    'content' => $content,
                ];
            })
            ->filter(fn (array $item): bool => $item['content'] !== '')
            ->take(-8)
            ->values()
            ->all();
    }

    /** @param array<mixed> $values
     * @return array<int, string>
     */
    private function normalizeStringList(array $values): array
    {
        return collect($values)
            ->filter(fn ($value): bool => is_string($value) && trim($value) !== '')
            ->map(fn (string $value): string => trim($value))
            ->take(4)
            ->values()
            ->all();
    }

    /** @param array<string, mixed>|null $context
     * @return array{reply: string, summary: string, tips: array<int, string>, alerts: array<int, string>, context_summary: array<string, mixed>|null, source: string, reason: string|null, model: string|null, usage: array<string, int>|null}
     */
    private function fallbackResponse(?array $context, ?string $reason): array
    {
        $totals = $context['totals'] ?? ['income' => 0, 'expenses' => 0, 'net' => 0];
        $budget = $context['budget'] ?? ['total' => 0, 'spent' => 0, 'remaining' => 0, 'status' => 'ok'];
        $topCategory = $context['top_expense_categories'][0]['name'] ?? null;

        $tips = [];

        if ($topCategory) {
            $tips[] = "Review {$topCategory} spending and set a weekly cap.";
        }

        if (($budget['total'] ?? 0) > 0 && ($budget['spent'] ?? 0) > ($budget['total'] ?? 0)) {
            $tips[] = 'You are over budget. Pause non-essential expenses for this cycle.';
        }

        if (($totals['net'] ?? 0) < 0) {
            $tips[] = 'Your net is negative in this period; prioritize needs over wants.';
        }

        if ($tips === []) {
            $tips[] = 'Track daily spending and compare it to your monthly budget target.';
        }

        return [
            'reply' => $this->fallbackReplyForReason($reason),
            'summary' => "Income: {$totals['income']}, Expenses: {$totals['expenses']}, Net: {$totals['net']}",
            'tips' => $tips,
            'alerts' => $context['alerts'] ?? [],
            'context_summary' => $context,
            'source' => 'fallback',
            'reason' => $reason,
            'model' => null,
            'usage' => [
                'prompt_tokens' => 0,
                'response_tokens' => 0,
                'total_tokens' => 0,
            ],
        ];
    }

    private function fallbackReplyForReason(?string $reason): string
    {
        return match ($reason) {
            'missing_api_key' => 'AI is not configured yet, so I am using your local records to coach you.',
            'quota_exceeded' => 'AI quota is currently exhausted, so I am using your local records to coach you right now.',
            'auth_failed' => 'AI credentials were rejected, so I switched to local coaching from your records.',
            'model_not_found' => 'Configured AI model is unavailable, so I switched to local coaching from your records.',
            default => 'AI is temporarily unavailable, so here is a quick money coach summary from your current records.',
        };
    }

    /** @param array<string, mixed> $failure */
    private function logProviderFailure(string $model, array $failure): void
    {
        Log::warning('Chatbot provider request failed.', [
            'model' => $model,
            'status' => $failure['status'] ?? null,
            'code' => $failure['code'] ?? null,
            'message' => Str::limit((string) ($failure['message'] ?? ''), 260),
        ]);
    }

    /** @return array<int, array{name: string, color: string, icon: string, total: float}> */
    private function topExpenseCategories(int $userId, Carbon $startDate, Carbon $endDate): array
    {
        $directCategoryData = Transaction::query()
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->whereNotNull('transactions.category_id')
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->selectRaw('categories.name, categories.color, categories.icon, SUM(transactions.amount) as total')
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->get();

        $splitCategoryData = TransactionSplit::query()
            ->join('transactions', 'transaction_splits.transaction_id', '=', 'transactions.id')
            ->join('categories', 'transaction_splits.category_id', '=', 'categories.id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->selectRaw('categories.name, categories.color, categories.icon, SUM(transaction_splits.amount) as total')
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->get();

        return $directCategoryData
            ->concat($splitCategoryData)
            ->groupBy(fn ($row) => implode('|', [$row->name, $row->color, $row->icon]))
            ->map(function (Collection $group): array {
                $first = $group->first();

                return [
                    'name' => (string) $first->name,
                    'color' => (string) $first->color,
                    'icon' => (string) $first->icon,
                    'total' => (float) $group->sum(fn ($row): float => (float) $row->total),
                ];
            })
            ->sortByDesc('total')
            ->take(3)
            ->values()
            ->all();
    }

    /** @param array<int, array{name: string, color: string, icon: string, total: float}> $topExpenseCategories
     * @return array<int, string>
     */
    private function buildAlerts(float $income, float $expenses, float $budgetTotal, float $budgetSpent, array $topExpenseCategories): array
    {
        $alerts = [];

        if ($income > 0 && $expenses > $income) {
            $alerts[] = 'Expenses are higher than income in this period.';
        }

        if ($budgetTotal > 0 && $budgetSpent > $budgetTotal) {
            $alerts[] = 'You are over your active budget.';
        }

        if (! empty($topExpenseCategories) && $expenses > 0) {
            $topShare = ($topExpenseCategories[0]['total'] / $expenses) * 100;

            if ($topShare >= 40) {
                $alerts[] = 'One category dominates spending. Review it for savings opportunities.';
            }
        }

        return $alerts;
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
