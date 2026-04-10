<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatbotChatRequest;
use App\Models\ChatMessage;
use App\Services\ChatbotService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatbotController extends Controller
{
    private const HISTORY_LIMIT = 50;

    public function __construct(private ChatbotService $chatbotService) {}

    public function contextSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'months' => ['sometimes', 'integer', 'min:1', 'max:12'],
        ]);

        $months = (int) ($validated['months'] ?? 3);

        return response()->json([
            'summary' => $this->chatbotService->contextSummary($request->user(), $months),
        ]);
    }

    public function chat(ChatbotChatRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $history = $this->historyForPrompt($request->user()->id);

        $response = $this->chatbotService->chat(
            user: $request->user(),
            message: $validated['message'],
            includeContext: (bool) ($validated['include_context'] ?? true),
            months: (int) ($validated['months'] ?? 3),
            history: $history,
        );

        DB::transaction(function () use ($request, $validated, $response): void {
            $request->user()->chatMessages()->create([
                'role' => 'user',
                'content' => $validated['message'],
                'summary' => null,
                'tips' => null,
                'alerts' => null,
                'source' => 'user_input',
                'model' => null,
            ]);

            $request->user()->chatMessages()->create([
                'role' => 'assistant',
                'content' => $response['reply'],
                'summary' => $response['summary'] !== '' ? $response['summary'] : null,
                'tips' => $response['tips'] !== [] ? $response['tips'] : null,
                'alerts' => $response['alerts'] !== [] ? $response['alerts'] : null,
                'source' => $response['source'],
                'model' => $response['model'],
            ]);
        });

        return response()->json($response);
    }

    public function history(Request $request): JsonResponse
    {
        $messages = $request->user()->chatMessages()
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ChatMessage $message): array => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'summary' => $message->summary ?? '',
                'tips' => $message->tips ?? [],
                'alerts' => $message->alerts ?? [],
                'source' => $message->source ?? 'unknown',
                'model' => $message->model,
                'created_at' => $message->created_at?->toISOString(),
            ])
            ->all();

        return response()->json([
            'messages' => $messages,
        ]);
    }

    public function clearHistory(Request $request): JsonResponse
    {
        $request->user()->chatMessages()->delete();

        return response()->json([
            'message' => 'Chat history cleared.',
        ]);
    }

    /** @return array<int, array{role: string, content: string}> */
    private function historyForPrompt(int $userId): array
    {
        /** @var EloquentCollection<int, ChatMessage> $messages */
        $messages = ChatMessage::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        return $messages
            ->map(fn (ChatMessage $message): array => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->all();
    }
}
