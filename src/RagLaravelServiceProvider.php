<?php

namespace Chatbot\RagLaravel;

use App\Repositories\Contracts\DocumentRepository;
use App\Repositories\Contracts\IngestionLogRepository;
use App\Repositories\Contracts\RagChatRepository;
use App\Repositories\Contracts\RagRetrievalRepository;
use App\Repositories\Eloquent\EloquentDocumentRepository;
use App\Repositories\Eloquent\EloquentIngestionLogRepository;
use App\Repositories\Eloquent\EloquentRagChatRepository;
use App\Repositories\Eloquent\EloquentRagRetrievalRepository;
use Chatbot\RagLaravel\Console\Commands\RagInstallCommand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class RagLaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rag.php', 'rag');

        $this->app->bind(RagRetrievalRepository::class, EloquentRagRetrievalRepository::class);
        $this->app->bind(RagChatRepository::class, EloquentRagChatRepository::class);
        $this->app->bind(DocumentRepository::class, EloquentDocumentRepository::class);
        $this->app->bind(IngestionLogRepository::class, EloquentIngestionLogRepository::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/rag.php' => config_path('rag.php'),
        ], 'rag-laravel-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'rag-laravel-migrations');

        $this->publishes([
            __DIR__.'/../stubs/routes/rag.stub.php' => base_path('routes/rag.php'),
            __DIR__.'/../stubs/app/Adapters/Rag/ApiDataLoaderAdapter.stub.php' => app_path('Adapters/Rag/ApiDataLoaderAdapter.php'),
        ], 'rag-laravel-stubs');

        if ($this->app->runningInConsole()) {
            $this->commands([
                RagInstallCommand::class,
            ]);
        }

        if (config('rag.package.load_routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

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
