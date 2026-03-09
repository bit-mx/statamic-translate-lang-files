<?php

namespace BitMx\StatamicTranslateLangFiles\Contracts;

interface LocaleResolverInterface
{
    public function active(?string $requestedLocale = null): string;

    public function reference(string $activeLocale): string;
}
