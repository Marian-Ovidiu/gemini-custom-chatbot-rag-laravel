<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use Chatbot\RagLaravel\Contracts\Services\ChatUiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ChatConversationDestroyController extends Controller
{
    public function __invoke(
        string $conversation,
        ChatUiService $chatUiService,
    ): JsonResponse {
        abort_if(! config('rag.features.ui.enabled', true), 404);

        $deleted = $chatUiService->deleteConversation((int) $conversation);

        abort_if(! $deleted, 404);

        return response()->json([
            'deleted' => $deleted,
        ]);
    }
}
