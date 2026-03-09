<?php

namespace BitMx\StatamicTranslateLangFiles\Infrastructure;

use BitMx\StatamicTranslateLangFiles\Contracts\ChangeNotifierInterface;
use BitMx\StatamicTranslateLangFiles\Data\TranslationChange;
use BitMx\StatamicTranslateLangFiles\Events\TranslationsUpdated;

class EventChangeNotifier implements ChangeNotifierInterface
{
    public function notify(TranslationChange $change): void
    {
        event(new TranslationsUpdated($change));
    }
}
