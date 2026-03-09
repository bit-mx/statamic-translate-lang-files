<?php

namespace BitMx\StatamicTranslateLangFiles\Domain;

use BitMx\StatamicTranslateLangFiles\Contracts\LocaleResolverInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Arr;

class TranslationManager
{
    public function __construct(
        protected TranslationRepositoryInterface $repository,
        protected LocaleResolverInterface $localeResolver,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function locales(): array
    {
        return $this->repository->locales();
    }

    /**
     * @return array<int, string>
     */
    public function groups(string $locale): array
    {
        return $this->repository->groups($locale);
    }

    /**
     * @return array<string, string>
     */
    public function dotGroup(string $locale, string $group): array
    {
        $translations = $this->repository->load($locale, $group);
        $flat = Arr::dot($translations);

        return collect($flat)
            ->map(fn (mixed $value): string => is_scalar($value) ? (string) $value : '')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function missingKeys(string $sourceLocale, string $targetLocale, string $group): array
    {
        $source = $this->dotGroup($sourceLocale, $group);
        $target = $this->dotGroup($targetLocale, $group);

        return collect($source)
            ->reject(fn (string $value, string $key): bool => array_key_exists($key, $target))
            ->all();
    }

    public function syncMissing(string $sourceLocale, string $targetLocale, string $group): int
    {
        $missing = $this->missingKeys($sourceLocale, $targetLocale, $group);

        if ($missing === []) {
            return 0;
        }

        $target = $this->dotGroup($targetLocale, $group);
        $merged = [...$target, ...$missing];
        $this->replaceDotGroup($targetLocale, $group, $merged);

        return count($missing);
    }

    /**
     * @param array<string, string> $dotTranslations
     */
    public function replaceDotGroup(string $locale, string $group, array $dotTranslations): void
    {
        $normalized = collect($dotTranslations)
            ->filter(fn (mixed $value): bool => is_string($value))
            ->map(fn (string $value): string => trim($value))
            ->all();

        $this->repository->save($locale, $group, Arr::undot($normalized));
    }

    public function activeLocale(?string $requestedLocale = null): string
    {
        return $this->localeResolver->active($requestedLocale);
    }

    public function referenceLocale(string $activeLocale): string
    {
        return $this->localeResolver->reference($activeLocale);
    }
}
