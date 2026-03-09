<?php

namespace BitMx\StatamicTranslateLangFiles\Contracts;

interface CacheRefresherInterface
{
    public function refresh(string $locale, string $group): void;
}
