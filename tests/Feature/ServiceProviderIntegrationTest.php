<?php

namespace BitMx\StatamicTranslateLangFiles\Tests\Feature;

use BitMx\StatamicTranslateLangFiles\Contracts\ChangeNotifierInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\LocaleResolverInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use BitMx\StatamicTranslateLangFiles\Domain\TranslationManager;
use BitMx\StatamicTranslateLangFiles\Tests\TestCase;

class ServiceProviderIntegrationTest extends TestCase
{
    public function test_core_bindings_are_registered(): void
    {
        $this->assertInstanceOf(TranslationRepositoryInterface::class, $this->app->make(TranslationRepositoryInterface::class));
        $this->assertInstanceOf(LocaleResolverInterface::class, $this->app->make(LocaleResolverInterface::class));
        $this->assertInstanceOf(ChangeNotifierInterface::class, $this->app->make(ChangeNotifierInterface::class));
        $this->assertInstanceOf(TranslationManager::class, $this->app->make(TranslationManager::class));
    }

    public function test_install_command_is_registered(): void
    {
        $this->artisan('statamic-translate-lang-files:install')->assertExitCode(0);
    }
}
