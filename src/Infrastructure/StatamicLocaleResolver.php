<?php

namespace BitMx\StatamicTranslateLangFiles\Infrastructure;

use BitMx\StatamicTranslateLangFiles\Contracts\LocaleResolverInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Config\Repository;
use Statamic\Facades\Site;

class StatamicLocaleResolver implements LocaleResolverInterface
{
    public function __construct(
        protected Repository $config,
        protected TranslationRepositoryInterface $translations,
    ) {
    }

    public function active(?string $requestedLocale = null): string
    {
        if (is_string($requestedLocale) && $requestedLocale !== '') {
            return $requestedLocale;
        }

        $siteLocale = Site::selected()?->shortLocale();
        if (is_string($siteLocale) && $siteLocale !== '') {
            return $siteLocale;
        }

        return (string) $this->config->get('app.locale', 'en');
    }

    public function reference(string $activeLocale): string
    {
        $fallback = (string) $this->config->get('app.fallback_locale', 'en');

        if ($fallback !== $activeLocale) {
            return $fallback;
        }

        $other = collect($this->translations->locales())
            ->first(fn (string $locale): bool => $locale !== $activeLocale);

        return is_string($other) && $other !== '' ? $other : $activeLocale;
    }
}
