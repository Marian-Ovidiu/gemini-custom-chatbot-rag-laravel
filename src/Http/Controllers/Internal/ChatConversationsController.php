<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatConversationsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $items = Conversation::query()
            ->latest('last_message_at')
            ->latest('updated_at')
            ->limit(50)
            ->get()
            ->map(function (Conversation $conversation): array {
                return [
                    'id' => $conversation->id,
                    'title' => $conversation->title ?: 'Untitled conversation',
                    'status' => $conversation->status,
                    'last_message_at' => $conversation->last_message_at?->toIso8601String(),
                    'updated_at' => $conversation->updated_at?->toIso8601String(),
                ];
            })
            ->values();

        return response()->json([
            'conversations' => $items,
        ]);
    }
}
