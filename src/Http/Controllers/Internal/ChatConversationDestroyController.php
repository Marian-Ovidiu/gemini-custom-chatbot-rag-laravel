<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\ChatAttachmentLifecycleService;
use Illuminate\Http\JsonResponse;

class ChatConversationDestroyController extends Controller
{
    public function __invoke(
        Conversation $conversation,
        ChatAttachmentLifecycleService $attachmentLifecycleService,
    ): JsonResponse {
        $attachmentLifecycleService->purgeConversationAttachments($conversation);
        $conversation->forceDelete();

        return response()->json([
            'deleted' => true,
        ]);
    }
}
