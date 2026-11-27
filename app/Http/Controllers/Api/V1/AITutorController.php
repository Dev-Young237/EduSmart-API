<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AI\AIProviderInterface;
use App\Http\Requests\AI\ChatRequest;
use App\Models\AIConversation;
use App\Models\AIMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AITutorController extends Controller
{
    public function __construct(
        private readonly AIProviderInterface $ai
    ) {}

    /**
     * POST /api/v1/ai/chat
     * Send a message to the AI Tutor.
     * Rate limited via 'throttle:ai-tutor' middleware.
     */
    public function chat(ChatRequest $request): JsonResponse
    {
        $user    = Auth::user();
        $data    = $request->validated();

        // Load or create conversation
        $conversation = AIConversation::firstOrCreate(
            ['id' => $data['conversation_id'] ?? null, 'user_id' => $user->id],
            [
                'user_id' => $user->id,
                'subject' => $data['subject'] ?? null,
                'title'   => substr($data['message'], 0, 80),
            ]
        );

        // Build history from last 10 messages (context window management)
        $history = $conversation->messages()
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        // Context for system prompt personalisation
        $context = [
            'subject'  => $data['subject'] ?? null,
            'level'    => $user->level,
            'language' => $data['language'] ?? app()->getLocale(),
            'topic'    => $data['topic'] ?? null,
        ];

        // Call AI provider (GeminiService by default)
        $result = $this->ai->chat($data['message'], $history, $context);

        // Persist messages
        $conversation->messages()->createMany([
            ['role' => 'user',      'content' => $data['message'],     'tokens' => 0],
            ['role' => 'assistant', 'content' => $result['content'],   'tokens' => $result['tokens_used']],
        ]);

        $conversation->increment('total_tokens', $result['tokens_used']);
        $conversation->touch();

        return response()->json([
            'data' => [
                'conversation_id' => $conversation->id,
                'message'         => $result['content'],
                'tokens_used'     => $result['tokens_used'],
                'model'           => $result['model'],
            ]
        ]);
    }

    /**
     * GET /api/v1/ai/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        $conversations = Auth::user()->aiConversations()
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->paginate(20);

        return response()->json($conversations);
    }

    /**
     * GET /api/v1/ai/conversations/{id}
     */
    public function conversation(int $id): JsonResponse
    {
        $conversation = Auth::user()->aiConversations()
            ->with('messages')
            ->findOrFail($id);

        return response()->json(['data' => $conversation]);
    }

    /**
     * DELETE /api/v1/ai/conversations/{id}
     */
    public function deleteConversation(int $id): JsonResponse
    {
        Auth::user()->aiConversations()->findOrFail($id)->delete();
        return response()->json(['message' => 'Conversation deleted.']);
    }

    /**
     * GET /api/v1/admin/ai/usage — Super Admin only
     */
    public function adminUsage(): JsonResponse
    {
        $stats = [
            'total_conversations' => AIConversation::count(),
            'total_messages'      => AIMessage::count(),
            'total_tokens'        => AIConversation::sum('total_tokens'),
            'model'               => $this->ai->getModel(),
            'daily'               => AIMessage::selectRaw(
                "DATE(created_at) as date, COUNT(*) as messages, SUM(tokens) as tokens"
            )->groupBy('date')->orderByDesc('date')->limit(30)->get(),
        ];

        return response()->json(['data' => $stats]);
    }
}
