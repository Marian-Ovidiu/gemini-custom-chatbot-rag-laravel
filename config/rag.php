<?php

return [
    'runtime' => env('RAG_RUNTIME', 'package'),
    'package' => [
        'load_routes' => (bool) env('RAG_PACKAGE_LOAD_ROUTES', true),
    ],
    'features' => [
        'core' => [
            'enabled' => (bool) env('RAG_FEATURE_CORE_ENABLED', true),
        ],
        'ui' => [
            'enabled' => (bool) env('RAG_FEATURE_UI_ENABLED', true),
        ],
        'images' => [
            'enabled' => (bool) env('RAG_FEATURE_IMAGES_ENABLED', true),
        ],
        'voice' => [
            'enabled' => (bool) env('RAG_FEATURE_VOICE_ENABLED', true),
        ],
    ],
    'bindings' => [
        'repositories' => [
            'document' => env('RAG_BINDING_DOCUMENT_REPOSITORY'),
            'ingestion_log' => env('RAG_BINDING_INGESTION_LOG_REPOSITORY'),
        ],
        'services' => [
            'chunk_embedding_indexer' => env('RAG_BINDING_CHUNK_EMBEDDING_INDEXER'),
            'document_text_extractor' => env('RAG_BINDING_DOCUMENT_TEXT_EXTRACTOR'),
            'rag_retrieval' => env('RAG_BINDING_RAG_RETRIEVAL_SERVICE'),
            'chat' => env('RAG_BINDING_CHAT_SERVICE'),
            'chat_ui' => env('RAG_BINDING_CHAT_UI_SERVICE'),
            'audio_transcription' => env('RAG_BINDING_AUDIO_TRANSCRIPTION_SERVICE'),
        ],
    ],
    'chunk_size' => (int) env('RAG_CHUNK_SIZE', 1200),
    'chunk_overlap' => (int) env('RAG_CHUNK_OVERLAP', 200),
    'embeddings' => [
        'provider' => env('RAG_EMBEDDINGS_PROVIDER', 'local'),
        'providers' => [],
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
        'providers' => [],
        'model' => env('RAG_CHAT_MODEL', 'local-chat-v1'),
        'provider_timeout_seconds' => (int) env('RAG_CHAT_PROVIDER_TIMEOUT_SECONDS', 20),
        'retry_backoff_ms' => [200, 600, 1200],
        'voice' => [
            'enabled' => (bool) env('RAG_CHAT_VOICE_ENABLED', false),
            'max_audio_size_kb' => (int) env('RAG_CHAT_VOICE_MAX_AUDIO_SIZE_KB', 10240),
            'allowed_mime_types' => [
                'audio/mpeg',
                'audio/wav',
                'audio/x-wav',
                'audio/ogg',
                'audio/webm',
                'audio/mp4',
                'audio/x-m4a',
            ],
            'transcription_model' => env('RAG_CHAT_VOICE_TRANSCRIPTION_MODEL', env('RAG_CHAT_MODEL', 'gemini-2.0-flash')),
            'timeout_seconds' => (int) env('RAG_CHAT_VOICE_TIMEOUT_SECONDS', (int) env('RAG_CHAT_PROVIDER_TIMEOUT_SECONDS', 20)),
            'retry_backoff_ms' => [200, 600, 1200],
        ],
        'rate_limit_per_minute' => (int) env('RAG_CHAT_RATE_LIMIT_PER_MINUTE', 20),
        'attachments' => [
            'disk' => env('RAG_CHAT_ATTACHMENTS_DISK', 'public'),
            'root_path' => env('RAG_CHAT_ATTACHMENTS_ROOT_PATH', 'chat'),
            'max_images_per_message' => (int) env('RAG_CHAT_ATTACHMENTS_MAX_IMAGES_PER_MESSAGE', 5),
            'max_image_size_kb' => (int) env('RAG_CHAT_ATTACHMENTS_MAX_IMAGE_SIZE_KB', 10240),
            'max_total_size_kb' => (int) env('RAG_CHAT_ATTACHMENTS_MAX_TOTAL_SIZE_KB', 15360),
            'url_strategy' => env('RAG_CHAT_ATTACHMENTS_URL_STRATEGY', 'signed'),
            'signed_url_ttl_minutes' => (int) env('RAG_CHAT_ATTACHMENTS_SIGNED_URL_TTL_MINUTES', 30),
            'allowed_mime_types' => [
                'image/jpeg',
                'image/png',
                'image/webp',
            ],
        ],
    ],
];
