<?php

namespace BitMx\StatamicTranslateLangFiles\Console\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'statamic-translate-lang-files:install';

    protected $description = 'Install the Statamic Translate Lang Files package.';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'statamic-translate-lang-files-config',
            '--force' => false,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'statamic-translate-lang-files-assets',
            '--force' => true,
        ]);

        $this->info('Package installed.');
        $this->line('Next: assign permissions to CP roles:');
        $this->line('- access translation-manager utility');
        $this->line('- edit translation manager');
        $this->line('- sync translation manager');

        return self::SUCCESS;
    }
}
