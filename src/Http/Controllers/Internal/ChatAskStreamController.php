<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\DataTransferObjects\Rag\AskInput;
use App\DataTransferObjects\Rag\StreamEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChatAskRequest;
use App\Services\RagChatService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatAskStreamController extends Controller
{
    public function __invoke(
        ChatAskRequest $request,
        RagChatService $chatService,
    ): StreamedResponse {
        $payload = AskInput::fromArray([
            'question' => (string) $request->string('question'),
            'conversation_id' => $request->filled('conversation_id') ? (int) $request->integer('conversation_id') : null,
            'user_id' => $request->filled('user_id') ? (int) $request->integer('user_id') : null,
            'top_k' => (int) ($request->integer('top_k') ?: config('rag.retrieval.top_k', 5)),
            'include_public' => $request->boolean('include_public', true),
            'tenant_key' => $request->filled('tenant_key') ? (string) $request->string('tenant_key') : null,
            'tenant_value' => $request->input('tenant_value'),
        ]);

        return response()->stream(function () use ($chatService, $payload): void {
            echo StreamEvent::start()->toSse();
            @ob_flush();
            @flush();

            try {
                $result = $chatService->streamAnswer($payload, function (string $token): void {
                    echo StreamEvent::token($token)->toSse();
                    @ob_flush();
                    @flush();
                });

                echo StreamEvent::done($result)->toSse();
                @ob_flush();
                @flush();
            } catch (Throwable $exception) {
                echo StreamEvent::error($exception->getMessage())->toSse();
                @ob_flush();
                @flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
