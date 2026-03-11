<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;

class ChatConversationDestroyController extends Controller
{
    public function __invoke(Conversation $conversation): JsonResponse
    {
        $conversation->forceDelete();

        return response()->json([
            'deleted' => true,
        ]);
    }
}
