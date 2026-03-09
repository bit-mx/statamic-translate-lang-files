<?php

namespace BitMx\StatamicTranslateLangFiles\Listeners;

use BitMx\StatamicTranslateLangFiles\Events\TranslationsUpdated;
use Statamic\Facades\Git;
use Statamic\Facades\User;

class DispatchTranslationGitCommit
{
    public function handle(TranslationsUpdated $event): void
    {
        if (! config('statamic-translate-lang-files.features.git_auto_commit', false)) {
            return;
        }

        if (! config('statamic.git.enabled', false) || ! config('statamic.git.automatic', false)) {
            return;
        }

        if ($event->change->changedKeys === []) {
            return;
        }

        $preview = collect($event->change->changedKeys)->take(5)->implode(', ');
        $message = sprintf(
            'Translations %s/%s updated (%d keys): %s',
            $event->change->locale,
            $event->change->group,
            count($event->change->changedKeys),
            $preview
        );

        Git::as(User::current())->dispatchCommit($message);
    }
}
