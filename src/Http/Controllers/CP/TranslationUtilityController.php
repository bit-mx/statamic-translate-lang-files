<?php

namespace BitMx\StatamicTranslateLangFiles\Http\Controllers\CP;

use BitMx\StatamicTranslateLangFiles\Contracts\ChangeNotifierInterface;
use BitMx\StatamicTranslateLangFiles\Data\TranslationChange;
use BitMx\StatamicTranslateLangFiles\Domain\TranslationManager;
use BitMx\StatamicTranslateLangFiles\Http\Requests\SaveTranslationsRequest;
use BitMx\StatamicTranslateLangFiles\Http\Requests\SyncMissingTranslationsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Http\Controllers\CP\CpController;

class TranslationUtilityController extends CpController
{
    public function __construct(
        protected TranslationManager $translationManager,
        protected ChangeNotifierInterface $changeNotifier,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        $activeLocale = $this->resolveActiveLocale();
        $referenceLocale = $this->translationManager->referenceLocale($activeLocale);
        $selectedSite = Site::selected() ?? Site::current() ?? Site::default();

        $groups = array_values(array_unique([
            ...$this->translationManager->groups($activeLocale),
            ...$this->translationManager->groups($referenceLocale),
        ]));

        sort($groups);

        $activeGroup = $request->string('group')->value() ?: ($groups[0] ?? 'messages');

        return [
            'selectedSite' => $selectedSite?->name() ?? 'Unknown',
            'activeLocale' => $activeLocale,
            'referenceLocale' => $referenceLocale,
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'translations' => $this->translationManager->dotGroup($activeLocale, $activeGroup),
            'referenceTranslations' => $this->translationManager->dotGroup($referenceLocale, $activeGroup),
            'saveUrl' => cp_route('utilities.translation-manager.save'),
            'syncUrl' => cp_route('utilities.translation-manager.sync-missing'),
            'indexUrl' => cp_route('utilities.translation-manager'),
        ];
    }

    public function save(SaveTranslationsRequest $request): RedirectResponse
    {
        $locale = $this->resolveActiveLocale();
        $group = $request->string('group')->value();
        $submittedTranslations = collect($request->validated('translations'))
            ->map(fn (mixed $value): string => is_scalar($value) ? (string) $value : '')
            ->all();

        $existingTranslations = $this->translationManager->dotGroup($locale, $group);
        $changedKeys = collect($submittedTranslations)
            ->filter(fn (string $value, string $key): bool => ($existingTranslations[$key] ?? null) !== $value)
            ->keys()
            ->values()
            ->all();

        $this->translationManager->replaceDotGroup($locale, $group, $submittedTranslations);

        $actor = User::current()?->email();
        $this->changeNotifier->notify(new TranslationChange(
            locale: $locale,
            group: $group,
            changedKeys: $changedKeys,
            actor: is_string($actor) ? $actor : null,
            occurredAt: now()->toIso8601String(),
        ));

        return redirect()->to(cp_route('utilities.translation-manager', [
            'group' => $group,
        ]));
    }

    public function syncMissing(SyncMissingTranslationsRequest $request): RedirectResponse
    {
        $locale = $this->resolveActiveLocale();
        $group = $request->string('group')->value();
        $referenceLocale = $this->translationManager->referenceLocale($locale);

        $missing = $this->translationManager->missingKeys($referenceLocale, $locale, $group);
        $this->translationManager->syncMissing($referenceLocale, $locale, $group);

        $actor = User::current()?->email();
        $this->changeNotifier->notify(new TranslationChange(
            locale: $locale,
            group: $group,
            changedKeys: array_keys($missing),
            actor: is_string($actor) ? $actor : null,
            occurredAt: now()->toIso8601String(),
        ));

        return redirect()->to(cp_route('utilities.translation-manager', [
            'group' => $group,
        ]));
    }

    private function resolveActiveLocale(): string
    {
        $selectedSite = Site::selected() ?? Site::current() ?? Site::default();

        return $this->translationManager->activeLocale($selectedSite?->shortLocale() ?? config('app.locale'));
    }
}
