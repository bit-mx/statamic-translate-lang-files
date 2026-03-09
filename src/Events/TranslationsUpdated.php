<?php

namespace BitMx\StatamicTranslateLangFiles\Events;

use BitMx\StatamicTranslateLangFiles\Data\TranslationChange;

class TranslationsUpdated
{
    public function __construct(
        public readonly TranslationChange $change,
    ) {
    }
}
