<?php

namespace Chatbot\RagLaravel\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class RagInstallCommand extends Command
{
    /**
     * @var list<string>
     */
    protected const AVAILABLE_FEATURES = ['core', 'ui', 'images', 'voice'];

    /**
     * @var array<string, list<string>>
     */
    protected const PRESET_FEATURES = [
        'core' => ['core'],
        'api' => ['core', 'ui'],
        'full' => ['core', 'ui', 'images', 'voice'],
        'custom' => [],
    ];

    /**
     * @var list<string>
     */
    protected const AVAILABLE_STACKS = ['inertia-react'];

    /**
     * @var list<string>
     */
    protected const AVAILABLE_UI_MODES = ['publish', 'package'];

    /**
     * @var array<string, string>
     */
    protected const FEATURE_PUBLISH_TAGS = [
        'core' => 'rag-core',
        'ui' => 'rag-ui',
        'images' => 'rag-images',
        'voice' => 'rag-voice',
    ];

    protected $signature = 'rag:install
                            {--preset=full : Installation preset: core|api|full|custom}
                            {--features= : Comma-separated features (core,ui,images,voice)}
                            {--stack=inertia-react : Frontend stack (currently inertia-react)}
                            {--ui-mode=package : UI distribution mode: publish|package}
                            {--force : Overwrite existing published files}
                            {--no-migrate : Skip migration execution}
                            {--dry-run : Print planned actions without writing files}';

    protected $description = 'Install RAG package scaffolding in a non-interactive, idempotent way.';

    public function handle(Filesystem $files): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');
        $preset = Str::lower((string) $this->option('preset'));
        $stack = Str::lower((string) $this->option('stack'));
        $uiMode = Str::lower((string) $this->option('ui-mode'));

        if (! $this->validateOptions($preset, $stack, $uiMode)) {
            return self::FAILURE;
        }

        $features = $this->resolveFeatures($preset, (string) $this->option('features'));

        if ($features === null) {
            if ($preset === 'custom' && trim((string) $this->option('features')) === '') {
                $this->components->error('When using --preset=custom you must provide --features=core,ui,images,voice.');
            }

            return self::FAILURE;
        }

        $this->components->info('Installing RAG scaffolding...');
        $this->components->twoColumnDetail('Preset', $preset);
        $this->components->twoColumnDetail('Features', $features !== [] ? implode(', ', $features) : '(none)');
        $this->components->twoColumnDetail('Stack', $stack);
        $this->components->twoColumnDetail('UI mode', $uiMode);
        $publishTags = $this->resolvePublishTags($features, $uiMode);

        foreach ($publishTags as $tag) {
            $this->publishTag($tag, $isForce, $isDryRun);
        }

        $shouldPublishStubs = in_array('rag-stubs', $publishTags, true);

        if (! $shouldPublishStubs) {
            $this->line('Skip UI stubs publish: ui feature not selected or ui-mode=package');
        }

        $this->applyEnvironmentConfiguration($files, $features, $uiMode, $isDryRun);

        if (! $this->option('no-migrate')) {
            if ($this->shouldRunMigrations($features)) {
                if ($isDryRun) {
                    $this->line('DRY RUN: php artisan migrate');
                } else {
                    $this->call('migrate', ['--force' => true]);
                }
            } else {
                $this->line('Skip migrations: core feature not selected.');
            }
        }

        $this->newLine();
        $this->components->twoColumnDetail('Route stub', $shouldPublishStubs ? 'routes/rag.php' : '(not published)');
        $this->components->twoColumnDetail('Adapter stub', $shouldPublishStubs ? 'app/Adapters/Rag/ApiDataLoaderAdapter.php' : '(not published)');
        $this->components->twoColumnDetail('Config', 'config/rag.php');
        $this->components->twoColumnDetail('Migrations', 'database/migrations');
        $this->newLine();

        if ($shouldPublishStubs) {
            $this->components->warn("If you use routes/rag.php, include it from routes/api.php with require base_path('routes/rag.php');");
        }

        $this->components->info('RAG install completed.');

        return self::SUCCESS;
    }

    protected function validateOptions(string $preset, string $stack, string $uiMode): bool
    {
        if (! array_key_exists($preset, self::PRESET_FEATURES)) {
            $this->components->error("Unsupported preset [{$preset}]. Allowed: core, api, full, custom.");

            return false;
        }

        if (! in_array($stack, self::AVAILABLE_STACKS, true)) {
            $this->components->error("Unsupported stack [{$stack}]. Allowed: inertia-react.");

            return false;
        }

        if (! in_array($uiMode, self::AVAILABLE_UI_MODES, true)) {
            $this->components->error("Unsupported ui-mode [{$uiMode}]. Allowed: publish, package.");

            return false;
        }

        return true;
    }

    /**
     * @return list<string>|null
     */
    protected function resolveFeatures(string $preset, string $featuresOption): ?array
    {
        $features = self::PRESET_FEATURES[$preset] ?? [];

        if (trim($featuresOption) !== '') {
            $requested = array_values(array_filter(array_map(
                static fn (string $feature): string => Str::lower(trim($feature)),
                explode(',', $featuresOption),
            )));

            $invalidFeatures = array_values(array_diff($requested, self::AVAILABLE_FEATURES));

            if ($invalidFeatures !== []) {
                $this->components->error('Unsupported features: '.implode(', ', $invalidFeatures).'.');

                return null;
            }

            $features = $requested;
        }

        if ($preset === 'custom' && trim($featuresOption) === '') {
            return null;
        }

        $featureSet = array_fill_keys($features, true);
        $orderedFeatures = [];

        foreach (self::AVAILABLE_FEATURES as $feature) {
            if (isset($featureSet[$feature])) {
                $orderedFeatures[] = $feature;
            }
        }

        return $orderedFeatures;
    }

    /**
     * @param  list<string>  $features
     * @return list<string>
     */
    protected function resolvePublishTags(array $features, string $uiMode): array
    {
        $featureSet = array_fill_keys($features, true);
        $tags = [];

        foreach (self::AVAILABLE_FEATURES as $feature) {
            if (! isset($featureSet[$feature])) {
                continue;
            }

            $tag = self::FEATURE_PUBLISH_TAGS[$feature] ?? null;

            if (is_string($tag) && $tag !== '') {
                $tags[] = $tag;
            }
        }

        if ($uiMode === 'publish' && isset($featureSet['ui'])) {
            $tags[] = 'rag-stubs';
        }

        return array_values(array_unique($tags));
    }

    /**
     * @param  list<string>  $features
     */
    protected function shouldRunMigrations(array $features): bool
    {
        return in_array('core', $features, true);
    }

    /**
     * @param  list<string>  $features
     */
    protected function applyEnvironmentConfiguration(
        Filesystem $files,
        array $features,
        string $uiMode,
        bool $dryRun,
    ): void {
        $envPath = base_path('.env');
        $envContent = $files->exists($envPath) ? (string) $files->get($envPath) : '';
        $featureSet = array_fill_keys($features, true);

        $updates = [
            'RAG_FEATURE_CORE_ENABLED' => isset($featureSet['core']) ? 'true' : 'false',
            'RAG_FEATURE_UI_ENABLED' => isset($featureSet['ui']) ? 'true' : 'false',
            'RAG_FEATURE_IMAGES_ENABLED' => isset($featureSet['images']) ? 'true' : 'false',
            'RAG_FEATURE_VOICE_ENABLED' => isset($featureSet['voice']) ? 'true' : 'false',
            'RAG_CHAT_VOICE_ENABLED' => isset($featureSet['voice']) ? 'true' : 'false',
            'RAG_PACKAGE_LOAD_ROUTES' => $uiMode === 'package' ? 'true' : 'false',
        ];

        $currentContent = $envContent;
        $changed = false;

        foreach ($updates as $key => $value) {
            $result = $this->upsertEnvValue($currentContent, $key, $value);
            $currentContent = $result['content'];
            $changed = $changed || $result['changed'];

            if ($dryRun) {
                $this->line("DRY RUN: env {$key}={$value} ({$result['action']})");
            }
        }

        if ($dryRun) {
            return;
        }

        if (! $changed) {
            $this->line('.env already aligned with selected feature flags.');

            return;
        }

        $files->put($envPath, $currentContent);
        $this->line('Updated .env with selected RAG feature flags.');
    }

    /**
     * @return array{content: string, changed: bool, action: string}
     */
    protected function upsertEnvValue(string $envContent, string $key, string $value): array
    {
        $newLine = "{$key}={$value}";
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $envContent, $matches) === 1) {
            $currentLine = (string) ($matches[0] ?? '');

            if ($currentLine === $newLine) {
                return [
                    'content' => $envContent,
                    'changed' => false,
                    'action' => 'unchanged',
                ];
            }

            return [
                'content' => (string) preg_replace($pattern, $newLine, $envContent, 1),
                'changed' => true,
                'action' => 'updated',
            ];
        }

        $separator = $envContent === '' || str_ends_with($envContent, PHP_EOL) ? '' : PHP_EOL;

        return [
            'content' => $envContent.$separator.$newLine.PHP_EOL,
            'changed' => true,
            'action' => 'added',
        ];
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
}
