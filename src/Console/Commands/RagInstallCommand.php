<?php

namespace Chatbot\RagLaravel\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class RagInstallCommand extends Command
{
    protected $signature = 'rag:install
                            {--force : Overwrite existing published files}
                            {--no-migrate : Skip migration execution}
                            {--dry-run : Print planned actions without writing files}';

    protected $description = 'Install RAG package scaffolding: config, migrations, route stub, and API data loader adapter stub.';

    public function handle(Filesystem $files): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        $this->components->info('Installing RAG scaffolding...');

        $this->publishTag('rag-laravel-config', $isForce, $isDryRun);
        $this->publishTag('rag-laravel-migrations', $isForce, $isDryRun);

        $this->publishStub(
            $files,
            __DIR__.'/../../../stubs/routes/rag.stub.php',
            base_path('routes/rag.php'),
            $isForce,
            $isDryRun,
        );

        $this->publishStub(
            $files,
            __DIR__.'/../../../stubs/app/Adapters/Rag/ApiDataLoaderAdapter.stub.php',
            app_path('Adapters/Rag/ApiDataLoaderAdapter.php'),
            $isForce,
            $isDryRun,
        );

        if (! $this->option('no-migrate')) {
            if ($isDryRun) {
                $this->line('DRY RUN: php artisan migrate');
            } else {
                $this->call('migrate', ['--force' => true]);
            }
        }

        $this->newLine();
        $this->components->twoColumnDetail('Route stub', 'routes/rag.php');
        $this->components->twoColumnDetail('Adapter stub', 'app/Adapters/Rag/ApiDataLoaderAdapter.php');
        $this->components->twoColumnDetail('Config', 'config/rag.php');
        $this->components->twoColumnDetail('Migrations', 'database/migrations');
        $this->newLine();
        $this->components->warn("If you use routes/rag.php, include it from routes/api.php with require base_path('routes/rag.php');");
        $this->components->info('RAG install completed.');

        return self::SUCCESS;
    }

    protected function publishTag(string $tag, bool $force, bool $dryRun): void
    {
        if ($dryRun) {
            $forceSuffix = $force ? ' --force' : '';
            $this->line("DRY RUN: php artisan vendor:publish --tag={$tag}{$forceSuffix}");

            return;
        }

        $this->call('vendor:publish', [
            '--tag' => $tag,
            '--force' => $force,
        ]);
    }

    protected function publishStub(
        Filesystem $files,
        string $sourcePath,
        string $targetPath,
        bool $force,
        bool $dryRun,
    ): void {
        if (! $files->exists($sourcePath)) {
            $this->components->error("Stub not found: {$sourcePath}");

            return;
        }

        if ($files->exists($targetPath) && ! $force) {
            $this->line("Skip existing: {$targetPath} (use --force to overwrite)");

            return;
        }

        if ($dryRun) {
            $this->line("DRY RUN: publish {$sourcePath} => {$targetPath}");

            return;
        }

        $files->ensureDirectoryExists(dirname($targetPath));
        $files->copy($sourcePath, $targetPath);
        $this->line("Published: {$targetPath}");
    }
}
