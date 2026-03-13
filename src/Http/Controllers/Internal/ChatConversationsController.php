<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use Chatbot\RagLaravel\Contracts\Services\ChatUiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ChatConversationsController extends Controller
{
    public function __invoke(ChatUiService $chatUiService): JsonResponse
    {
        abort_if(! config('rag.features.ui.enabled', true), 404);

        return response()->json([
            'conversations' => $chatUiService->listConversations(),
        ]);
    }
}
