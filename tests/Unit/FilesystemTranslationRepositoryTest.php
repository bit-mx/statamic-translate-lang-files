<?php

namespace BitMx\StatamicTranslateLangFiles\Tests\Unit;

use BitMx\StatamicTranslateLangFiles\Infrastructure\FilesystemTranslationRepository;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;

class FilesystemTranslationRepositoryTest extends TestCase
{
    protected string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = sys_get_temp_dir().'/stlf_'.uniqid();
        mkdir($this->tmpDir.'/lang/en', 0755, true);
    }

    protected function tearDown(): void
    {
        $files = new Filesystem();
        if ($files->isDirectory($this->tmpDir)) {
            $files->deleteDirectory($this->tmpDir);
        }

        parent::tearDown();
    }

    public function test_save_and_load_group_translations(): void
    {
        $repo = new FilesystemTranslationRepository(
            files: new Filesystem(),
            langPath: $this->tmpDir.'/lang',
            sortRecursively: true,
            backupEnabled: false,
        );

        $repo->save('en', 'messages', [
            'z_key' => 'Z',
            'a_key' => 'A',
            'nested' => [
                'z' => 'Z',
                'a' => 'A',
            ],
        ]);

        $loaded = $repo->load('en', 'messages');

        $this->assertSame('A', $loaded['a_key']);
        $this->assertSame('Z', $loaded['z_key']);
        $this->assertSame('A', $loaded['nested']['a']);
        $this->assertSame('Z', $loaded['nested']['z']);
    }

    public function test_locales_and_groups_are_discovered(): void
    {
        file_put_contents(
            $this->tmpDir.'/lang/en/custom.php',
            "<?php\n\nreturn ['hello' => 'Hello'];\n"
        );

        mkdir($this->tmpDir.'/lang/es', 0755, true);
        file_put_contents(
            $this->tmpDir.'/lang/es/messages.php',
            "<?php\n\nreturn ['hello' => 'Hola'];\n"
        );

        $repo = new FilesystemTranslationRepository(
            files: new Filesystem(),
            langPath: $this->tmpDir.'/lang',
            sortRecursively: true,
            backupEnabled: false,
        );

        $this->assertSame(['en', 'es'], $repo->locales());
        $this->assertSame(['custom'], $repo->groups('en'));
    }
}
