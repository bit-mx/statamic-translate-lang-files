<?php

namespace BitMx\StatamicTranslateLangFiles\Listeners;

use BitMx\StatamicTranslateLangFiles\Contracts\CacheRefresherInterface;
use BitMx\StatamicTranslateLangFiles\Events\TranslationsUpdated;

class RefreshTranslationCaches
{
    public function __construct(
        protected CacheRefresherInterface $cacheRefresher,
    ) {
    }

    public function handle(TranslationsUpdated $event): void
    {
        if (! config('statamic-translate-lang-files.features.refresh_caches', true)) {
            return;
        }

        $this->cacheRefresher->refresh($event->change->locale, $event->change->group);
    }
}
