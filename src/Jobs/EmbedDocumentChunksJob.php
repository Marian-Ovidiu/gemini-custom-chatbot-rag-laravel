<?php

namespace Chatbot\RagLaravel\Jobs;

use Chatbot\RagLaravel\Contracts\Repositories\DocumentRepository;
use Chatbot\RagLaravel\Contracts\Repositories\IngestionLogRepository;
use Chatbot\RagLaravel\Contracts\Services\ChunkEmbeddingIndexer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class EmbedDocumentChunksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public int $documentId,
        public bool $includeFailed = false,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        /** @var list<int> $backoff */
        $backoff = config('rag.embeddings.job_backoff_seconds', [10, 30, 90]);

        return $backoff;
    }

    public function handle(
        DocumentRepository $documentRepository,
        IngestionLogRepository $logRepository,
        ChunkEmbeddingIndexer $indexer,
    ): void {
        $document = $documentRepository->findById($this->documentId);

        if (! $document) {
            return;
        }

        $startedAt = now();
        $logId = $logRepository->create(
            documentId: $document->id,
            jobUuid: $this->job?->uuid(),
            stage: 'embed',
            status: 'processing',
            attempt: $this->attempts(),
            startedAt: $startedAt,
            message: 'Chunk embedding started.',
        );

        $stats = $indexer->embedDocument($document->id, $this->includeFailed);

        $finishedAt = now();
        $status = $stats['failed'] > 0 ? 'failed' : 'ready';

        $logRepository->updateById($logId, [
            'status' => $status,
            'finished_at' => $finishedAt,
            'duration_ms' => (int) round($startedAt->diffInMilliseconds($finishedAt)),
            'message' => $status === 'ready'
                ? 'Chunk embedding completed.'
                : 'Chunk embedding completed with failures.',
            'meta' => $stats,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        if ($exception === null) {
            return;
        }

        $error = mb_substr($exception->getMessage(), 0, 5000);
        app(DocumentRepository::class)->markPendingChunksAsFailed($this->documentId, $error);
    }
}
