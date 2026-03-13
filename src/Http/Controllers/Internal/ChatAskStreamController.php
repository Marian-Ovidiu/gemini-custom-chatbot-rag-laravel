<?php

namespace Chatbot\RagLaravel\Http\Controllers\Internal;

use Chatbot\RagLaravel\Contracts\Services\AudioTranscriptionService;
use Chatbot\RagLaravel\Contracts\Services\ChatService;
use Chatbot\RagLaravel\DataTransferObjects\Rag\StreamEvent;
use Chatbot\RagLaravel\Http\Requests\StoreChatMessageRequest;
use Illuminate\Routing\Controller;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatAskStreamController extends Controller
{
    public function __invoke(
        StoreChatMessageRequest $request,
        ChatService $chatService,
    ): StreamedResponse {
        abort_if(! config('rag.features.ui.enabled', true), 404);

        $payloadInput = $request->chatPayload();
        $uploadedImages = $request->uploadedImages();
        $uploadedAudio = $request->uploadedAudio();

        return response()->stream(function () use ($chatService, $payloadInput, $uploadedImages, $uploadedAudio): void {
            echo StreamEvent::start()->toSse();
            @ob_flush();
            @flush();

            try {
                $resolvedPayload = $payloadInput;
                $question = trim((string) ($resolvedPayload['question'] ?? ''));

                if ($uploadedImages !== [] && ! config('rag.features.images.enabled', true)) {
                    throw new RuntimeException('Image input is disabled.');
                }

                if ($question === '' && $uploadedAudio !== null) {
                    if (
                        ! config('rag.features.voice.enabled', true)
                        || ! config('rag.chat.voice.enabled', false)
                    ) {
                        throw new RuntimeException('Voice input is disabled.');
                    }

                    $audioTranscriptionService = $this->resolveAudioTranscriptionService();
                    $resolvedPayload['question'] = $audioTranscriptionService->transcribe($uploadedAudio);
                }

                $result = $chatService->streamAnswer($resolvedPayload, function (string $token): void {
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

    protected function resolveAudioTranscriptionService(): AudioTranscriptionService
    {
        if (! app()->bound(AudioTranscriptionService::class)) {
            throw new RuntimeException('Voice transcription service is not configured.');
        }

        /** @var AudioTranscriptionService $service */
        $service = app(AudioTranscriptionService::class);

        return $service;
    }
}
