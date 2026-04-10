<?php

namespace Tests\Feature\Chatbot;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_context_summary_returns_expected_structure_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $incomeCategory = Category::factory()->income()->create(['user_id' => $user->id]);
        $expenseCategory = Category::factory()->expense()->create(['user_id' => $user->id]);

        Transaction::factory()->income()->create([
            'user_id' => $user->id,
            'category_id' => $incomeCategory->id,
            'payment_method_id' => null,
            'amount' => 1000,
            'transaction_date' => now()->subDays(6),
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'payment_method_id' => null,
            'amount' => 400,
            'transaction_date' => now()->subDays(2),
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/api/chatbot/context-summary?months=3');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'summary' => [
                    'period_months',
                    'totals' => ['income', 'expenses', 'net'],
                    'budget' => ['total', 'spent', 'remaining', 'status'],
                    'top_expense_categories',
                    'alerts',
                ],
            ]);

        $this->assertSame(1000.0, (float) $response->json('summary.totals.income'));
        $this->assertSame(400.0, (float) $response->json('summary.totals.expenses'));
        $this->assertSame(600.0, (float) $response->json('summary.totals.net'));
    }

    public function test_chat_endpoint_validates_required_message(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', []);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');
    }

    public function test_chat_endpoint_returns_fallback_when_provider_is_not_configured(): void
    {
        config()->set('services.gemini.api_key', null);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'How can I save money this month?',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('source', 'fallback')
            ->assertJsonStructure([
                'reply',
                'summary',
                'tips',
                'alerts',
                'context_summary',
                'usage',
            ]);
    }

    public function test_chat_endpoint_uses_gemini_when_response_is_valid(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');
        config()->set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        config()->set('services.gemini.model', 'gemini-2.0-flash');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'answer' => 'Your food spending is high. Reduce dining out to save more.',
                                        'summary' => 'Expenses are manageable but food is dominant.',
                                        'tips' => ['Set a weekly food budget cap.'],
                                        'alerts' => ['Food category is taking most of your expense total.'],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 18,
                    'candidatesTokenCount' => 42,
                    'totalTokenCount' => 60,
                ],
            ], 200),
        ]);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'Give me savings tips.',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('reply', 'Your food spending is high. Reduce dining out to save more.')
            ->assertJsonPath('tips.0', 'Set a weekly food budget cap.')
            ->assertJsonPath('usage.total_tokens', 60);
    }

    public function test_chat_endpoint_handles_model_response_wrapped_with_preamble_and_code_fence(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');
        config()->set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        config()->set('services.gemini.model', 'gemini-flash-lite-latest');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => "Here is the JSON requested:\n```json\n{\"answer\":\"Food & Dining means meals, snacks, drinks, and restaurant spending.\",\"summary\":\"This category captures your day-to-day eating costs.\",\"tips\":[\"Track restaurant and grocery spend separately.\"],\"alerts\":[]}\n```",
                                ],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 16,
                    'candidatesTokenCount' => 36,
                    'totalTokenCount' => 52,
                ],
            ], 200),
        ]);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'Explain what is food and dine',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('reply', 'Food & Dining means meals, snacks, drinks, and restaurant spending.')
            ->assertJsonPath('summary', '')
            ->assertJsonCount(0, 'tips');
    }

    public function test_chat_endpoint_fails_over_to_next_model_when_primary_model_is_quota_limited(): void
    {
        config()->set('services.gemini.api_key', 'test-api-key');
        config()->set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        config()->set('services.gemini.model', 'gemini-2.0-flash');
        config()->set('services.gemini.fallback_models', ['gemini-flash-lite-latest']);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent*' => Http::response([
                'error' => [
                    'status' => 'RESOURCE_EXHAUSTED',
                    'message' => 'Quota exceeded.',
                ],
            ], 429),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-lite-latest:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'answer' => 'Use a weekly food limit and move savings first.',
                                        'summary' => 'Primary model hit quota; fallback model replied.',
                                        'tips' => ['Cap food spend each week.'],
                                        'alerts' => [],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 14,
                    'candidatesTokenCount' => 18,
                    'totalTokenCount' => 32,
                ],
            ], 200),
        ]);

        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'How do I save more?',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('model', 'gemini-flash-lite-latest')
            ->assertJsonPath('reply', 'Use a weekly food limit and move savings first.');
    }

    public function test_chat_endpoint_validates_history_shape(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'What should I do?',
            'history' => [
                ['role' => 'system', 'content' => 'invalid role'],
            ],
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('history.0.role');
    }
}
