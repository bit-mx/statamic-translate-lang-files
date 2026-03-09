<?php

namespace BitMx\StatamicTranslateLangFiles\Contracts;

interface TranslationRepositoryInterface
{
    /**
     * @return array<string, mixed>
     */
    public function load(string $locale, string $group): array;

    /**
     * @return array<int, string>
     */
    public function locales(): array;

    /**
     * @return array<int, string>
     */
    public function groups(string $locale): array;

    /**
     * @param array<string, mixed> $translations
     */
    public function save(string $locale, string $group, array $translations): void;
}
