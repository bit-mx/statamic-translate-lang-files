<?php

namespace BitMx\StatamicTranslateLangFiles\Tests\Unit;

use BitMx\StatamicTranslateLangFiles\Contracts\LocaleResolverInterface;
use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use BitMx\StatamicTranslateLangFiles\Domain\TranslationManager;
use PHPUnit\Framework\TestCase;

class TranslationManagerTest extends TestCase
{
    public function test_sync_missing_adds_only_missing_keys(): void
    {
        $repo = new class implements TranslationRepositoryInterface {
            /** @var array<string, array<string, array<string, string>>> */
            public array $data = [
                'en' => [
                    'messages' => [
                        'welcome' => 'Welcome',
                        'bye' => 'Bye',
                    ],
                ],
                'es' => [
                    'messages' => [
                        'welcome' => 'Bienvenido',
                    ],
                ],
            ];

            public function load(string $locale, string $group): array
            {
                return $this->data[$locale][$group] ?? [];
            }

            public function locales(): array
            {
                return array_keys($this->data);
            }

            public function groups(string $locale): array
            {
                return array_keys($this->data[$locale] ?? []);
            }

            public function save(string $locale, string $group, array $translations): void
            {
                $this->data[$locale][$group] = $translations;
            }
        };

        $resolver = new class implements LocaleResolverInterface {
            public function active(?string $requestedLocale = null): string
            {
                return $requestedLocale ?? 'en';
            }

            public function reference(string $activeLocale): string
            {
                return $activeLocale === 'en' ? 'es' : 'en';
            }
        };

        $manager = new TranslationManager($repo, $resolver);
        $added = $manager->syncMissing('en', 'es', 'messages');

        $this->assertSame(1, $added);
        $this->assertSame('Bienvenido', $repo->data['es']['messages']['welcome']);
        $this->assertSame('Bye', $repo->data['es']['messages']['bye']);
    }
}
