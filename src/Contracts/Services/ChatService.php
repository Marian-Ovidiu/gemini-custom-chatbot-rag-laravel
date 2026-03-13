<?php

namespace Chatbot\RagLaravel\Contracts\Services;

use Illuminate\Http\UploadedFile;

interface ChatService
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  callable(string): void  $onToken
     * @param  array<int, UploadedFile>  $uploadedImages
     * @return array{
     *     conversation_id: int,
     *     user_message_id: int,
     *     assistant_message_id: int,
     *     answer: string,
     *     citations: array<int, array<string, mixed>>,
     *     retrieval_count: int
     * }
     */
    public function streamAnswer(array $payload, callable $onToken, array $uploadedImages = []): array;
}
