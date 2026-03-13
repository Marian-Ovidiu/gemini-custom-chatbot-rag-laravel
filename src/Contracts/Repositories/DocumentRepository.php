<?php

namespace Chatbot\RagLaravel\Contracts\Repositories;

use Carbon\CarbonInterface;

interface DocumentRepository
{
    public function findById(int $documentId): ?object;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateById(int $documentId, array $attributes): void;

    /**
     * @param  list<array{
     *     chunk_index: int,
     *     content: string,
     *     token_count: int,
     *     char_count: int,
     *     content_hash: string,
     *     metadata: array<string, mixed>
     * }>  $chunks
     */
    public function replaceDocumentChunks(int $documentId, array $chunks, CarbonInterface $timestamp): void;

    /**
     * @param  list<string>  $statuses
     * @return list<array{
     *     id: int,
     *     chunk_index: int,
     *     content: string,
     *     content_hash: string
     * }>
     */
    public function findChunksForEmbedding(int $documentId, array $statuses): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateChunkById(int $chunkId, array $attributes): void;

    /**
     * @param  list<float>  $vector
     */
    public function upsertChunkEmbedding(
        int $documentId,
        int $chunkId,
        string $provider,
        string $model,
        array $vector,
        string $contentHash,
    ): void;

    public function markPendingChunksAsFailed(int $documentId, string $error): void;
}
