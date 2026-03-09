<?php

namespace BitMx\StatamicTranslateLangFiles\Tests\Feature;

use BitMx\StatamicTranslateLangFiles\Tests\TestCase;
use Statamic\Facades\User;
use Statamic\Http\Middleware\CheckComposerJsonScripts;

class TranslationUtilityHttpTest extends TestCase
{
    protected string $tmpLangPath;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep route-level "can" middleware active while skipping CP auth/session stack in tests.
        $this->app['router']->middlewareGroup('statamic.cp.authenticated', []);
        $this->withoutMiddleware(CheckComposerJsonScripts::class);

        $this->tmpLangPath = sys_get_temp_dir().'/stlf_http_'.uniqid().'/lang';
        mkdir($this->tmpLangPath.'/en', 0755, true);
        mkdir($this->tmpLangPath.'/es', 0755, true);

        file_put_contents(
            $this->tmpLangPath.'/en/messages.php',
            "<?php\n\nreturn ['welcome' => 'Welcome', 'bye' => 'Bye'];\n"
        );

        file_put_contents(
            $this->tmpLangPath.'/es/messages.php',
            "<?php\n\nreturn ['welcome' => 'Bienvenido'];\n"
        );

        config()->set('statamic-translate-lang-files.paths.lang', $this->tmpLangPath);
        config()->set('statamic-translate-lang-files.features.backup', false);
        config()->set('statamic-translate-lang-files.features.refresh_caches', false);
    }

    protected function tearDown(): void
    {
        $baseTmp = dirname($this->tmpLangPath);

        if (is_dir($baseTmp)) {
            $iterator = new \RecursiveDirectoryIterator($baseTmp, \FilesystemIterator::SKIP_DOTS);
            $files = new \RecursiveIteratorIterator($iterator, \RecursiveIteratorIterator::CHILD_FIRST);

            foreach ($files as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }

            rmdir($baseTmp);
        }

        parent::tearDown();
    }

    public function test_index_returns_for_authorized_user(): void
    {
        $this->actingAs(User::make()->id('1')->email('super@example.com')->set('super', true));

        $response = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
        ])->get(cp_route('utilities.translation-manager', [
            'group' => 'messages',
        ]));

        $response->assertOk();
        $response->assertJsonPath('component', 'translation-manager-utility');
        $response->assertJsonPath('props.activeGroup', 'messages');
    }

    public function test_index_redirects_for_user_without_access_permission(): void
    {
        $this->actingAs(User::make()->id('2')->email('limited@example.com'));

        $response = $this->get(cp_route('utilities.translation-manager', [
            'group' => 'messages',
        ]));

        $response->assertStatus(302);
    }

    public function test_save_updates_translation_file(): void
    {
        $this->actingAs(User::make()->id('3')->email('super-save@example.com')->set('super', true));

        $response = $this->post(cp_route('utilities.translation-manager.save'), [
            'group' => 'messages',
            'translations' => [
                'welcome' => 'Bienvenida',
            ],
        ]);

        $response->assertRedirect(cp_route('utilities.translation-manager', [
            'group' => 'messages',
        ]));

        $saved = require $this->tmpLangPath.'/en/messages.php';
        $this->assertSame('Bienvenida', $saved['welcome']);
    }

    public function test_sync_missing_adds_reference_keys(): void
    {
        file_put_contents(
            $this->tmpLangPath.'/en/messages.php',
            "<?php\n\nreturn ['welcome' => 'Welcome'];\n"
        );

        file_put_contents(
            $this->tmpLangPath.'/es/messages.php',
            "<?php\n\nreturn ['welcome' => 'Bienvenido', 'bye' => 'Adios'];\n"
        );

        $this->actingAs(User::make()->id('4')->email('super-sync@example.com')->set('super', true));

        $response = $this->post(cp_route('utilities.translation-manager.sync-missing'), [
            'group' => 'messages',
        ]);

        $response->assertRedirect(cp_route('utilities.translation-manager', [
            'group' => 'messages',
        ]));

        $saved = require $this->tmpLangPath.'/en/messages.php';
        $this->assertSame('Welcome', $saved['welcome']);
        $this->assertSame('Adios', $saved['bye']);
    }
}
