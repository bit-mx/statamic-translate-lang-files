<?php

namespace BitMx\StatamicTranslateLangFiles\Data;

final readonly class TranslationChange
{
    /**
     * @param array<int, string> $changedKeys
     */
    public function __construct(
        public string $locale,
        public string $group,
        public array $changedKeys,
        public ?string $actor = null,
        public ?string $occurredAt = null,
    ) {
    }
}
