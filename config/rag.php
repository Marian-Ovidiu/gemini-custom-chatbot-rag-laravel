<?php

return [
    'runtime' => env('RAG_RUNTIME', 'legacy'),
    'package' => [
        'load_routes' => (bool) env('RAG_PACKAGE_LOAD_ROUTES', false),
    ],
    'chunk_size' => (int) env('RAG_CHUNK_SIZE', 1200),
    'chunk_overlap' => (int) env('RAG_CHUNK_OVERLAP', 200),
    'embeddings' => [
        'provider' => env('RAG_EMBEDDINGS_PROVIDER', 'local'),
        'providers' => [
            'local' => \App\Services\Embeddings\LocalHashEmbeddingProvider::class,
            'openai' => \App\Services\Embeddings\OpenAiEmbeddingProvider::class,
        ],
        'model' => env('RAG_EMBEDDINGS_MODEL', 'local-hash-v1'),
        'dimensions' => (int) env('RAG_EMBEDDINGS_DIMENSIONS', 384),
        'provider_timeout_seconds' => (int) env('RAG_EMBEDDINGS_PROVIDER_TIMEOUT_SECONDS', 20),
        'retry_backoff_ms' => [200, 600, 1200],
        'job_backoff_seconds' => [10, 30, 90],
    ],
    'retrieval' => [
        'top_k' => (int) env('RAG_RETRIEVAL_TOP_K', 5),
        'candidate_limit' => (int) env('RAG_RETRIEVAL_CANDIDATE_LIMIT', 300),
    ],
    'chat' => [
        'provider' => env('RAG_CHAT_PROVIDER', 'local'),
        'providers' => [
            'local' => \App\Services\Chat\LocalChatCompletionProvider::class,
            'gemini' => \App\Services\Chat\GeminiChatCompletionProvider::class,
        ],
        'model' => env('RAG_CHAT_MODEL', 'local-chat-v1'),
        'provider_timeout_seconds' => (int) env('RAG_CHAT_PROVIDER_TIMEOUT_SECONDS', 20),
        'retry_backoff_ms' => [200, 600, 1200],
        'rate_limit_per_minute' => (int) env('RAG_CHAT_RATE_LIMIT_PER_MINUTE', 20),
    ],
];
