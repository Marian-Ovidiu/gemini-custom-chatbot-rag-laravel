<?php

namespace Chatbot\RagLaravel\Support;

use Chatbot\RagCore\Pipeline\ChunkTextPipeline;

class DocumentChunker
{
    public function __construct(
        protected int $chunkSize = 1200,
        protected int $chunkOverlap = 200,
    ) {
        $this->chunkSize = max(100, $this->chunkSize);
        $this->chunkOverlap = max(0, min($this->chunkOverlap, $this->chunkSize - 1));
    }

    /**
     * @param  array<string, mixed>  $baseMetadata
     * @return list<array{
     *     content: string,
     *     content_hash: string,
     *     token_count: int,
     *     char_count: int,
     *     metadata: array<string, mixed>
     * }>
     */
    public function chunk(string $text, array $baseMetadata = []): array
    {
        return (new ChunkTextPipeline)->chunk(
            text: $text,
            chunkSize: $this->chunkSize,
            chunkOverlap: $this->chunkOverlap,
            baseMetadata: $baseMetadata,
        );
    }
}
