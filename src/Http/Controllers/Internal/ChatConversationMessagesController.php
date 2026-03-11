<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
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
            ->get()
            ->map(function (Message $message): array {
                $metadata = is_array($message->metadata) ? $message->metadata : [];
                $citations = collect($metadata['citations'] ?? [])
                    ->map(function (array $citation): array {
                        $documentId = $citation['document_id'] ?? null;

                        return [
                            ...$citation,
                            'open_url' => $documentId ? route('admin.documents.open', $documentId) : null,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $message->id,
                    'role' => $message->role,
                    'content' => $message->content,
                    'model' => $message->model,
                    'created_at' => $message->created_at?->toIso8601String(),
                    'metadata' => [
                        ...$metadata,
                        'citations' => $citations,
                    ],
                ];
            })
            ->values();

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
