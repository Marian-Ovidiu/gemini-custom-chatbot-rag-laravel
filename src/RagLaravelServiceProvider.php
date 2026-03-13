<?php

namespace Chatbot\RagLaravel;

use Chatbot\RagLaravel\Console\Commands\RagInstallCommand;
use Chatbot\RagLaravel\Contracts\Repositories\DocumentRepository;
use Chatbot\RagLaravel\Contracts\Repositories\IngestionLogRepository;
use Chatbot\RagLaravel\Contracts\Services\AudioTranscriptionService;
use Chatbot\RagLaravel\Contracts\Services\ChatService;
use Chatbot\RagLaravel\Contracts\Services\ChatUiService;
use Chatbot\RagLaravel\Contracts\Services\ChunkEmbeddingIndexer;
use Chatbot\RagLaravel\Contracts\Services\DocumentTextExtractor;
use Chatbot\RagLaravel\Contracts\Services\RagRetrievalService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class RagLaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rag.php', 'rag');

        if ($this->featureEnabled('core')) {
            $this->bindConfigured(DocumentRepository::class, 'rag.bindings.repositories.document');
            $this->bindConfigured(IngestionLogRepository::class, 'rag.bindings.repositories.ingestion_log');
            $this->bindConfigured(ChunkEmbeddingIndexer::class, 'rag.bindings.services.chunk_embedding_indexer');
            $this->bindConfigured(DocumentTextExtractor::class, 'rag.bindings.services.document_text_extractor');
            $this->bindConfigured(RagRetrievalService::class, 'rag.bindings.services.rag_retrieval');
        }

        if ($this->featureEnabled('ui')) {
            $this->bindConfigured(ChatService::class, 'rag.bindings.services.chat');
            $this->bindConfigured(ChatUiService::class, 'rag.bindings.services.chat_ui');
        }

        if ($this->featureEnabled('voice')) {
            $this->bindConfigured(AudioTranscriptionService::class, 'rag.bindings.services.audio_transcription');
        }
    }

    public function boot(): void
    {
        $configPublishMap = [
            __DIR__.'/../config/rag.php' => config_path('rag.php'),
        ];

        $migrationsPublishMap = [
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ];

        $stubsPublishMap = [
            __DIR__.'/../stubs/routes/rag.stub.php' => base_path('routes/rag.php'),
            __DIR__.'/../stubs/app/Adapters/Rag/ApiDataLoaderAdapter.stub.php' => app_path('Adapters/Rag/ApiDataLoaderAdapter.php'),
        ];

        $uiPublishMap = [
            __DIR__.'/../stubs/resources/js/pages/chat' => resource_path('js/pages/chat'),
        ];

        $this->publishes($configPublishMap, 'rag-config');
        $this->publishes($configPublishMap, 'rag-core');
        $this->publishes($configPublishMap, 'rag-ui');
        $this->publishes($configPublishMap, 'rag-images');
        $this->publishes($configPublishMap, 'rag-voice');
        $this->publishes($uiPublishMap, 'rag-ui');

        $this->publishesMigrations($migrationsPublishMap, 'rag-migrations');
        $this->publishesMigrations($migrationsPublishMap, 'rag-core');

        $this->publishes($stubsPublishMap, 'rag-stubs');

        /**
         * Legacy tag aliases for backward compatibility.
         */
        $this->publishes($configPublishMap, 'rag-laravel-config');
        $this->publishesMigrations($migrationsPublishMap, 'rag-laravel-migrations');
        $this->publishes($stubsPublishMap, 'rag-laravel-stubs');

        if ($this->app->runningInConsole()) {
            $this->commands([
                RagInstallCommand::class,
            ]);
        }

        if (config('rag.package.load_routes', true) && $this->shouldLoadRoutes()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if ($this->featureEnabled('ui')) {
            RateLimiter::for('chat-stream', function (Request $request): array {
                $rate = (int) config('rag.chat.rate_limit_per_minute', 20);
                $identifier = $request->input('user_id')
                    ? 'user:'.$request->input('user_id')
                    : 'ip:'.$request->ip();

                return [
                    Limit::perMinute(max(1, $rate))->by('chat:'.$identifier),
                ];
            });
        }
    }

    protected function featureEnabled(string $feature): bool
    {
        return (bool) config("rag.features.{$feature}.enabled", true);
    }

    protected function shouldLoadRoutes(): bool
    {
        return $this->featureEnabled('core') || $this->featureEnabled('ui');
    }

    protected function bindConfigured(string $abstract, string $configPath): void
    {
        $concrete = config($configPath);

        if (! is_string($concrete) || $concrete === '') {
            return;
        }

        $this->app->bindIf($abstract, function (Application $app) use ($concrete): mixed {
            return $app->make($concrete);
        });
    }
}
