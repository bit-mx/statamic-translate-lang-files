<?php

namespace BitMx\StatamicTranslateLangFiles\Infrastructure;

use BitMx\StatamicTranslateLangFiles\Contracts\TranslationRepositoryInterface;
use Illuminate\Filesystem\Filesystem;

class FilesystemTranslationRepository implements TranslationRepositoryInterface
{
    public function __construct(
        protected Filesystem $files,
        protected string $langPath,
        protected bool $sortRecursively = true,
        protected bool $backupEnabled = true,
    ) {
    }

    public function load(string $locale, string $group): array
    {
        $path = $this->groupPath($locale, $group);

        if (! $this->files->exists($path)) {
            return [];
        }

        $loaded = require $path;

        return is_array($loaded) ? $loaded : [];
    }

    public function locales(): array
    {
        if (! $this->files->isDirectory($this->langPath)) {
            return [];
        }

        return collect($this->files->directories($this->langPath))
            ->map(fn (string $path): string => basename($path))
            ->sort()
            ->values()
            ->all();
    }

    public function groups(string $locale): array
    {
        $localePath = $this->localePath($locale);

        if (! $this->files->isDirectory($localePath)) {
            return [];
        }

        return collect($this->files->files($localePath))
            ->filter(fn (\SplFileInfo $file): bool => $file->getExtension() === 'php')
            ->map(fn (\SplFileInfo $file): string => $file->getBasename('.php'))
            ->sort()
            ->values()
            ->all();
    }

    public function save(string $locale, string $group, array $translations): void
    {
        $localePath = $this->localePath($locale);
        $groupPath = $this->groupPath($locale, $group);

        $this->ensurePathIsWithinLangDirectory($groupPath);

        if (! $this->files->isDirectory($localePath)) {
            $this->files->makeDirectory($localePath, 0755, true);
        }

        if ($this->backupEnabled && $this->files->exists($groupPath)) {
            $timestamp = now()->format('YmdHis');
            $backupPath = $groupPath.'.bak.'.$timestamp;
            $this->files->copy($groupPath, $backupPath);
        }

        if ($this->sortRecursively) {
            $translations = $this->sortArrayRecursively($translations);
        }

        $content = "<?php\n\nreturn ".var_export($translations, true).";\n";

        $this->files->put($groupPath, $content);
    }

    protected function localePath(string $locale): string
    {
        return $this->langPath.DIRECTORY_SEPARATOR.$locale;
    }

    protected function groupPath(string $locale, string $group): string
    {
        return $this->localePath($locale).DIRECTORY_SEPARATOR.$group.'.php';
    }

    protected function ensurePathIsWithinLangDirectory(string $path): void
    {
        $base = rtrim(str_replace('\\', '/', $this->langPath), '/');
        $target = str_replace('\\', '/', $path);

        if (! str_starts_with($target, $base.'/')) {
            throw new \RuntimeException('Invalid path outside language directory.');
        }
    }

    /**
     * @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    protected function sortArrayRecursively(array $value): array
    {
        foreach ($value as $key => $nested) {
            if (is_array($nested)) {
                $value[$key] = $this->sortArrayRecursively($nested);
            }
        }

        ksort($value);

        return $value;
    }
}
