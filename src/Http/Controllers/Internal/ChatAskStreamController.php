<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use App\DataTransferObjects\Rag\AskInput;
use App\DataTransferObjects\Rag\StreamEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Services\Chat\Gemini\GeminiAudioTranscriptionService;
use App\Services\RagChatService;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatAskStreamController extends Controller
{
    public function __invoke(
        StoreChatMessageRequest $request,
        RagChatService $chatService,
        GeminiAudioTranscriptionService $audioTranscriptionService,
    ): StreamedResponse {
        $payloadInput = $request->chatPayload();
        $uploadedImages = $request->uploadedImages();
        $uploadedAudio = $request->uploadedAudio();

        return response()->stream(function () use ($chatService, $audioTranscriptionService, $payloadInput, $uploadedImages, $uploadedAudio): void {
            echo StreamEvent::start()->toSse();
            @ob_flush();
            @flush();

            try {
                $resolvedPayload = $payloadInput;
                $question = trim((string) ($resolvedPayload['question'] ?? ''));

                if ($question === '' && $uploadedAudio !== null) {
                    if (! config('rag.chat.voice.enabled', false)) {
                        throw new RuntimeException('Voice input is disabled.');
                    }

                    $resolvedPayload['question'] = $audioTranscriptionService->transcribe($uploadedAudio);
                }

                $payload = AskInput::fromArray($resolvedPayload);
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
