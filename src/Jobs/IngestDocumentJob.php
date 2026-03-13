<?php

namespace Chatbot\RagLaravel\Jobs;

use Chatbot\RagLaravel\Contracts\Repositories\DocumentRepository;
use Chatbot\RagLaravel\Contracts\Repositories\IngestionLogRepository;
use Chatbot\RagLaravel\Contracts\Services\DocumentTextExtractor;
use Chatbot\RagLaravel\Support\DocumentChunker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class IngestDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public int $documentId,
    ) {}

    public function handle(
        DocumentRepository $documentRepository,
        IngestionLogRepository $logRepository,
        DocumentTextExtractor $extractor,
    ): void {
        $document = $documentRepository->findById($this->documentId);

        if (! $document) {
            return;
        }

        $startedAt = now();
        $logId = $logRepository->create(
            documentId: $document->id,
            jobUuid: $this->job?->uuid(),
            stage: 'parse',
            status: 'processing',
            attempt: $this->attempts(),
            startedAt: $startedAt,
            message: 'Document ingestion started.',
        );

        try {
            $documentRepository->updateById($document->id, [
                'status' => 'processing',
                'error_message' => null,
            ]);

            $rawText = $extractor->extract($document);
            $normalizedText = $extractor->normalize($rawText);
            $chunker = new DocumentChunker(
                chunkSize: (int) config('rag.chunk_size', 1200),
                chunkOverlap: (int) config('rag.chunk_overlap', 200),
            );
            $chunks = $chunker->chunk($normalizedText, [
                'source' => $document->original_filename,
            ]);

            if ($normalizedText === '' || count($chunks) === 0) {
                throw new \RuntimeException('Extracted text is empty after normalization.');
            }

            $now = now();
            $chunkPayload = [];

            foreach (array_values($chunks) as $index => $chunk) {
                $chunkPayload[] = [
                    'chunk_index' => $index,
                    'content' => $chunk['content'],
                    'token_count' => $chunk['token_count'],
                    'char_count' => $chunk['char_count'],
                    'content_hash' => $chunk['content_hash'],
                    'metadata' => $chunk['metadata'],
                ];
            }

            $documentRepository->replaceDocumentChunks($document->id, $chunkPayload, $now);

            $documentRepository->updateById($document->id, [
                'status' => 'ready',
                'normalized_text' => $normalizedText,
                'error_message' => null,
                'processed_at' => $now,
                'last_ingested_at' => $now,
            ]);

            EmbedDocumentChunksJob::dispatch($document->id);

            $logRepository->updateById($logId, [
                'status' => 'ready',
                'finished_at' => $now,
                'duration_ms' => (int) round($startedAt->diffInMilliseconds($now)),
                'message' => 'Document parsed successfully.',
                'meta' => [
                    'characters' => mb_strlen($normalizedText),
                    'chunks' => count($chunks),
                ],
            ]);
        } catch (Throwable $exception) {
            $finishedAt = now();
            $errorMessage = $exception->getMessage();

            $documentRepository->updateById($document->id, [
                'status' => 'failed',
                'error_message' => mb_substr($errorMessage, 0, 5000),
                'processed_at' => $finishedAt,
            ]);

            $logRepository->updateById($logId, [
                'status' => 'failed',
                'finished_at' => $finishedAt,
                'duration_ms' => (int) round($startedAt->diffInMilliseconds($finishedAt)),
                'message' => 'Document ingestion failed.',
                'error' => mb_substr($errorMessage, 0, 65000),
                'meta' => [
                    'exception' => $exception::class,
                ],
            ]);
        }
    }
}
