<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChatMessageResource;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;

class ChatConversationMessagesController extends Controller
{
    public function __invoke(Conversation $conversation): JsonResponse
    {
        $messages = Message::query()
            ->where('conversation_id', $conversation->id)
            ->orderBy('id')
            ->with('attachments')
            ->get()
            ->pipe(fn ($items) => ChatMessageResource::collection($items)->resolve());

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title ?: 'Untitled conversation',
                'status' => $conversation->status,
            ],
            'messages' => $messages,
        ]);
    }
}
