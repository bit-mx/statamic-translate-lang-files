<?php

namespace BitMx\StatamicTranslateLangFiles\Infrastructure;

use BitMx\StatamicTranslateLangFiles\Contracts\CacheRefresherInterface;
use Illuminate\Translation\Translator;

class LaravelAndStatamicCacheRefresher implements CacheRefresherInterface
{
    public function __construct(
        protected Translator $translator,
    ) {
    }

    public function refresh(string $locale, string $group): void
    {
        $langPath = (string) config('statamic-translate-lang-files.paths.lang', lang_path());
        $file = rtrim($langPath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$locale.DIRECTORY_SEPARATOR.$group.'.php';

        if (
            (bool) config('statamic-translate-lang-files.features.invalidate_opcache', true)
            && function_exists('opcache_invalidate')
        ) {
            @opcache_invalidate($file, true);
        }

        $this->translator->setLoaded([]);

        if (class_exists(\Statamic\Facades\Stache::class)) {
            \Statamic\Facades\Stache::refresh();
        }

        if (class_exists(\Statamic\Facades\StaticCache::class)) {
            \Statamic\Facades\StaticCache::flush();
        }
    }
}
