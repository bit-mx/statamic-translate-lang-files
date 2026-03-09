<?php

namespace BitMx\StatamicTranslateLangFiles\Providers;

use BitMx\StatamicTranslateLangFiles\Contracts\CacheRefresherInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\ChangeNotifierInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\LocaleResolverInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use BitMx\StatamicTranslateLangFiles\Console\Commands\InstallCommand;
use BitMx\StatamicTranslateLangFiles\Domain\TranslationManager;
use BitMx\StatamicTranslateLangFiles\Events\TranslationsUpdated;
use BitMx\StatamicTranslateLangFiles\Http\Controllers\CP\TranslationUtilityController;
use BitMx\StatamicTranslateLangFiles\Infrastructure\EventChangeNotifier;
use BitMx\StatamicTranslateLangFiles\Infrastructure\FilesystemTranslationRepository;
use BitMx\StatamicTranslateLangFiles\Infrastructure\LaravelAndStatamicCacheRefresher;
use BitMx\StatamicTranslateLangFiles\Infrastructure\StatamicLocaleResolver;
use BitMx\StatamicTranslateLangFiles\Listeners\DispatchTranslationGitCommit;
use BitMx\StatamicTranslateLangFiles\Listeners\RefreshTranslationCaches;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Statamic\Statamic;
use Statamic\Facades\Permission;
use Statamic\Facades\Utility;

class StatamicTranslateLangFilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/statamic-translate-lang-files.php', 'statamic-translate-lang-files');

        $this->app->singleton(TranslationRepositoryInterface::class, function ($app): TranslationRepositoryInterface {
            return new FilesystemTranslationRepository(
                files: $app->make(Filesystem::class),
                langPath: (string) config('statamic-translate-lang-files.paths.lang', lang_path()),
                sortRecursively: (bool) config('statamic-translate-lang-files.sorting.enabled', true),
                backupEnabled: (bool) config('statamic-translate-lang-files.features.backup', true),
            );
        });

        $this->app->singleton(LocaleResolverInterface::class, StatamicLocaleResolver::class);
        $this->app->singleton(CacheRefresherInterface::class, LaravelAndStatamicCacheRefresher::class);
        $this->app->singleton(ChangeNotifierInterface::class, EventChangeNotifier::class);

        $this->app->singleton(TranslationManager::class, function ($app): TranslationManager {
            return new TranslationManager(
                repository: $app->make(TranslationRepositoryInterface::class),
                localeResolver: $app->make(LocaleResolverInterface::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'statamic-translate-lang-files');

        $this->publishes([
            __DIR__.'/../../config/statamic-translate-lang-files.php' => config_path('statamic-translate-lang-files.php'),
        ], 'statamic-translate-lang-files-config');

        $this->publishes([
            __DIR__.'/../../resources/js/cp.js' => public_path('vendor/bit-mx/statamic-translate-lang-files/js/cp.js'),
        ], 'statamic-translate-lang-files-assets');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }

        $this->registerCpScriptAsset();

        $this->registerPermissions();
        $this->registerUtility();
        $this->registerListeners();
    }

    protected function registerCpScriptAsset(): void
    {
        $sourcePath = __DIR__.'/../../resources/js/cp.js';
        $targetPath = public_path('vendor/bit-mx/statamic-translate-lang-files/js/cp.js');

        if (! is_file($targetPath) || md5_file($targetPath) !== md5_file($sourcePath)) {
            $directory = dirname($targetPath);

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            copy($sourcePath, $targetPath);
        }

        Statamic::script('bit-mx/statamic-translate-lang-files', 'cp.js?v='.md5_file($sourcePath));
    }

    protected function registerPermissions(): void
    {
        Permission::group('translation_manager', function (): void {
            Permission::register('access translation-manager utility')->label('Access Translation Manager Utility');
            Permission::register('edit translation manager')->label('Edit Translation Files');
            Permission::register('sync translation manager')->label('Sync Missing Translation Keys');
        });
    }

    protected function registerUtility(): void
    {
        Utility::register((string) config('statamic-translate-lang-files.utility.handle', 'translation-manager'))
            ->inertia('translation-manager-utility', function ($request) {
                return app()->call([app(TranslationUtilityController::class), 'data'], [
                    'request' => $request,
                ]);
            })
            ->title((string) config('statamic-translate-lang-files.utility.title', 'Translation Manager'))
            ->navTitle((string) config('statamic-translate-lang-files.utility.nav_title', 'Translations'))
            ->icon((string) config('statamic-translate-lang-files.utility.icon', 'cache'))
            ->description((string) config('statamic-translate-lang-files.utility.description', 'Manage Laravel language files from the Control Panel.'))
            ->routes(function ($router): void {
                $router->post('save', [TranslationUtilityController::class, 'save'])->name('save');
                $router->post('sync-missing', [TranslationUtilityController::class, 'syncMissing'])->name('sync-missing');
            });
    }

    protected function registerListeners(): void
    {
        Event::listen(TranslationsUpdated::class, RefreshTranslationCaches::class);
        Event::listen(TranslationsUpdated::class, DispatchTranslationGitCommit::class);
    }
}
