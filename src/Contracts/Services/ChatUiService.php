<?php

namespace Chatbot\RagLaravel\Contracts\Services;

interface ChatUiService
{
    /**
     * @return list<array{
     *     id: int,
     *     title: string,
     *     status: string|null,
     *     last_message_at: string|null,
     *     updated_at: string|null
     * }>
     */
    public function listConversations(int $limit = 50): array;

    /**
     * @return array{
     *     conversation: array{id: int, title: string, status: string|null},
     *     messages: array<int, array<string, mixed>>
     * }|null
     */
    public function getConversationMessages(int $conversationId): ?array;

    public function deleteConversation(int $conversationId): bool;
}
