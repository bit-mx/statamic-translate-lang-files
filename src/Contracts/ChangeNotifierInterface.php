<?php

namespace BitMx\StatamicTranslateLangFiles\Contracts;

use BitMx\StatamicTranslateLangFiles\Data\TranslationChange;

interface ChangeNotifierInterface
{
    public function notify(TranslationChange $change): void;
}
