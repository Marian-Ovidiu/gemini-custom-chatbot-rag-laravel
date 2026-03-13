<?php

namespace Chatbot\RagLaravel\Tests\Feature;

use Chatbot\RagLaravel\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

class RagPackageInstallSmokeTest extends TestCase
{
    public function test_package_bootstraps_config_defaults(): void
    {
        $this->assertTrue((bool) config('rag.features.core.enabled'));
        $this->assertTrue((bool) config('rag.features.ui.enabled'));
        $this->assertTrue((bool) config('rag.features.images.enabled'));
        $this->assertTrue((bool) config('rag.features.voice.enabled'));
        $this->assertTrue((bool) config('rag.package.load_routes'));
    }

    public function test_package_registers_core_and_ui_routes(): void
    {
        $this->assertTrue(Route::has('internal.rag.retrieve'));
        $this->assertTrue(Route::has('internal.chat.ask'));
    }

    public function test_install_command_supports_core_preset_in_dry_run(): void
    {
        $status = Artisan::call('rag:install', [
            '--preset' => 'core',
            '--dry-run' => true,
            '--no-migrate' => true,
            '--no-interaction' => true,
        ]);

        $output = Artisan::output();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('DRY RUN: php artisan vendor:publish --tag=rag-core', $output);
        $this->assertStringNotContainsString('DRY RUN: php artisan vendor:publish --tag=rag-ui', $output);
        $this->assertStringNotContainsString('DRY RUN: php artisan vendor:publish --tag=rag-images', $output);
        $this->assertStringNotContainsString('DRY RUN: php artisan vendor:publish --tag=rag-voice', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_CORE_ENABLED=true', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_UI_ENABLED=false', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_IMAGES_ENABLED=false', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_VOICE_ENABLED=false', $output);
    }

    public function test_install_command_supports_full_preset_in_dry_run(): void
    {
        $status = Artisan::call('rag:install', [
            '--preset' => 'full',
            '--dry-run' => true,
            '--no-migrate' => true,
            '--no-interaction' => true,
        ]);

        $output = Artisan::output();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('DRY RUN: php artisan vendor:publish --tag=rag-core', $output);
        $this->assertStringContainsString('DRY RUN: php artisan vendor:publish --tag=rag-ui', $output);
        $this->assertStringContainsString('DRY RUN: php artisan vendor:publish --tag=rag-images', $output);
        $this->assertStringContainsString('DRY RUN: php artisan vendor:publish --tag=rag-voice', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_CORE_ENABLED=true', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_UI_ENABLED=true', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_IMAGES_ENABLED=true', $output);
        $this->assertStringContainsString('DRY RUN: env RAG_FEATURE_VOICE_ENABLED=true', $output);
    }
}
