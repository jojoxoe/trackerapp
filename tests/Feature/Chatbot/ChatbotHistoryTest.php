<?php

namespace Tests\Feature\Chatbot;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_endpoint_returns_only_authenticated_users_messages(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        ChatMessage::factory()->create([
            'user_id' => $user->id,
            'role' => 'user',
            'content' => 'How can I save this month?',
        ]);

        ChatMessage::factory()->create([
            'user_id' => $user->id,
            'role' => 'assistant',
            'content' => 'Try setting a weekly spending cap.',
            'tips' => ['Set a weekly spending cap.'],
        ]);

        ChatMessage::factory()->create([
            'user_id' => $otherUser->id,
            'role' => 'assistant',
            'content' => 'This belongs to someone else.',
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/api/chatbot/history');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.content', 'How can I save this month?')
            ->assertJsonPath('messages.1.content', 'Try setting a weekly spending cap.')
            ->assertJsonMissing(['content' => 'This belongs to someone else.']);
    }

    public function test_chat_endpoint_persists_user_and_assistant_messages(): void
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
                                    'text' => json_encode([
                                        'answer' => 'Start by reducing dining out this week.',
                                        'summary' => '',
                                        'tips' => ['Cook at home more often.'],
                                        'alerts' => [],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'I need help saving money.',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('reply', 'Start by reducing dining out this week.');

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => 'user',
            'content' => 'I need help saving money.',
            'source' => 'user_input',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => 'assistant',
            'content' => 'Start by reducing dining out this week.',
            'source' => 'gemini',
        ]);
    }

    public function test_clear_history_deletes_only_authenticated_users_messages(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        ChatMessage::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        ChatMessage::factory()->count(2)->create([
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($user);

        $response = $this->deleteJson('/api/chatbot/history');

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Chat history cleared.');

        $this->assertSame(0, ChatMessage::query()->where('user_id', $user->id)->count());
        $this->assertSame(2, ChatMessage::query()->where('user_id', $otherUser->id)->count());
    }
}
