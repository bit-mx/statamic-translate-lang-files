<?php

namespace BitMx\StatamicTranslateLangFiles\Tests;

use BitMx\StatamicTranslateLangFiles\Providers\StatamicTranslateLangFilesServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Illuminate\Support\Facades\Route;
use Statamic\Facades\Utility;
use Statamic\Providers\StatamicServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureComposerLockWithStatamicPackage();

        if (! Route::has('statamic.cp.utilities.translation-manager')) {
            Route::middleware('statamic.cp.authenticated')->group(function (): void {
                Utility::routes();
            });
        }
    }

    private function ensureComposerLockWithStatamicPackage(): void
    {
        $lockPath = base_path('composer.lock');

        if (is_file($lockPath)) {
            return;
        }

        $content = json_encode([
            'packages' => [
                [
                    'name' => 'statamic/cms',
                    'version' => 'v6.0.0',
                ],
            ],
            'packages-dev' => [],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if (is_string($content)) {
            file_put_contents($lockPath, $content);
        }
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            StatamicServiceProvider::class,
            StatamicTranslateLangFilesServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $app['config']->set('app.locale', 'en');
        $app['config']->set('app.fallback_locale', 'en');
        $app['config']->set('statamic.cp.route', 'cp');
        $app['config']->set('statamic.users.repository', 'file');
    }
}
