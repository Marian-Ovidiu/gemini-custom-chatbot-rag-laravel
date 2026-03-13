<?php

namespace Chatbot\RagLaravel\Contracts\Repositories;

use Carbon\CarbonInterface;

interface IngestionLogRepository
{
    public function create(
        int $documentId,
        ?string $jobUuid,
        string $stage,
        string $status,
        int $attempt,
        CarbonInterface $startedAt,
        string $message,
    ): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateById(int $logId, array $attributes): void;
}
