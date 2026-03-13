<?php

namespace Chatbot\RagLaravel\Contracts\Services;

interface ChunkEmbeddingIndexer
{
    /**
     * @return array{embedded: int, failed: int, total: int}
     */
    public function embedDocument(int $documentId, bool $includeFailed = false): array;
}
