<?php

namespace App\Http\Controllers\API;

use App\Exceptions\AiServiceException;
use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Services\AiCareerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function __construct(private readonly AiCareerService $aiService) {}

    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->chatConversations()
            ->withCount('messages')
            ->latest('updated_at')
            ->paginate(30);

        return response()->json([
            'data' => $conversations->items(),
            'meta' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'context_type' => ['sometimes', 'string', 'max:60'],
        ]);

        $conversation = $request->user()->chatConversations()->create([
            'title' => $validated['title'] ?? 'New Chat',
            'context_type' => $validated['context_type'] ?? 'general',
        ]);

        return response()->json(['data' => $conversation], 201);
    }

    public function show(ChatConversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        return response()->json([
            'data' => $conversation->load('messages.attachments.evidenceFile'),
        ]);
    }

    public function messages(ChatConversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        return response()->json([
            'data' => $conversation->messages()->with('attachments.evidenceFile')->get(),
        ]);
    }

    public function destroy(ChatConversation $conversation): JsonResponse
    {
        Gate::authorize('delete', $conversation);
        $conversation->delete();

        return response()->json(['message' => 'Conversation deleted.']);
    }

    public function sendMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        Gate::authorize('update', $conversation);

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:4000'],
            'evidence_file_id' => [
                'nullable',
                'integer',
                Rule::exists('evidence_files', 'id')->where('user_id', $request->user()->id),
            ],
        ]);

        // Auto-title conversation from the first user message if it has a default title
        $isDefaultTitle = in_array($conversation->title, ['New Chat', 'Career Advisor Chat', 'Career Advisor Session'], true)
            || str_starts_with($conversation->title, 'Career Session ');

        if ($isDefaultTitle && $conversation->messages()->count() === 0) {
            $conversation->update([
                'title' => $this->aiService->suggestConversationTitle($validated['content']),
            ]);
        }

        // Persist the user message first
        $userMessage = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'sender_role' => 'user',
            'content' => $validated['content'],
        ]);

        if (! empty($validated['evidence_file_id'])) {
            $userMessage->attachments()->create([
                'evidence_file_id' => $validated['evidence_file_id'],
            ]);
        }

        // Call real AI service with confirmed Career Memory + recent conversation window
        try {
            $aiResult = $this->aiService->generateChatReply($request->user(), $conversation, $validated['content']);
        } catch (AiServiceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'user_message' => $userMessage,
            ], $e->statusCode);
        }

        $assistantMessage = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'sender_role' => 'assistant',
            'content' => $aiResult['reply'],
            'metadata' => ['model' => $aiResult['model']],
        ]);

        $conversation->touch();

        return response()->json([
            'conversation' => $conversation->fresh(),
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage,
        ], 201);
    }
}
