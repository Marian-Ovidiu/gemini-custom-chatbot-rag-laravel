<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\DataTransferObjects\Rag\AskInput;
use App\DataTransferObjects\Rag\StreamEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Services\RagChatService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatAskStreamController extends Controller
{
    public function __invoke(
        StoreChatMessageRequest $request,
        RagChatService $chatService,
    ): StreamedResponse {
        $payload = AskInput::fromArray($request->chatPayload());
        $uploadedImages = $request->uploadedImages();

        return response()->stream(function () use ($chatService, $payload, $uploadedImages): void {
            echo StreamEvent::start()->toSse();
            @ob_flush();
            @flush();

            try {
                $result = $chatService->streamAnswer($payload, function (string $token): void {
                    echo StreamEvent::token($token)->toSse();
                    @ob_flush();
                    @flush();
                }, $uploadedImages);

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
