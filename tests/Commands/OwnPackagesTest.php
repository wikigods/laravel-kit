<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Tests\TestCase;

/**
 * wikigods/laravel-sidebar, laravel-assertions and laravel-installer.
 */
class OwnPackagesTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('env.txt', '.env');
        $this->fixture('env.txt', '.env.example');
        $this->fixture('TestCase.php.txt', 'tests/TestCase.php');
        file_put_contents($this->project.'/package.json', '{"devDependencies": {}}');
        file_put_contents($this->project.'/.gitignore', "/vendor\n/node_modules\n");
        file_put_contents($this->project.'/kit.json', '{"setup": "2026-11-30 10:00:00", "features": {}}');

        Process::fake();

        $this->originalBasePath = $this->app->basePath();
        $this->app->setBasePath($this->project);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);

        parent::tearDown();
    }

    #[Test]
    public function sidebar_brings_admin_and_uses_its_adminlv_template(): void
    {
        $this->assertSame(0, Artisan::call('kit:install', ['--only' => 'sidebar', '--no-interaction' => true]));

        $this->assertEqualsCanonicalizing(['core', 'lang', 'admin', 'sidebar'], $this->features());
        Process::assertRan(fn ($process) => in_array('wikigods/laravel-sidebar:^1.0', $process->command, true) && ! in_array('--dev', $process->command, true));
        Process::assertRan(fn ($process) => array_slice($process->command, 2) === ['sidebar:install', '--template=AdminLV', '--permissions=spatie', '--no-interaction']);
        $this->assertStringContainsString('{!! $sidebar !!}', $this->read('resources/views/admin/partials/_sidebar.blade.php'));

        Artisan::call('kit:remove', ['features' => ['sidebar'], '--force' => true]);
        $this->assertFileDoesNotExist($this->project.'/resources/views/admin/partials/_sidebar.blade.php');
    }

    #[Test]
    public function assertions_adds_its_trait_to_the_test_case_and_takes_it_out(): void
    {
        $original = $this->read('tests/TestCase.php');

        $this->assertSame(0, Artisan::call('kit:install', ['--only' => 'assertions', '--no-interaction' => true]));
        Artisan::call('kit:install', ['--only' => 'assertions', '--force' => true, '--no-interaction' => true]);

        Process::assertRan(fn ($process) => in_array('wikigods/laravel-assertions:^1.0', $process->command, true) && in_array('--dev', $process->command, true));
        $this->assertSame(<<<'PHP'
            <?php

            namespace Tests;

            use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
            use Wikigods\LaravelAssertions\LaravelAssertions;

            abstract class TestCase extends BaseTestCase
            {
                use LaravelAssertions;

                //
            }

            PHP, $this->read('tests/TestCase.php'));

        // It is the only trait of the class: the file has to end up as it was.
        Artisan::call('kit:remove', ['features' => ['assertions'], '--force' => true]);
        $this->assertSame($original, $this->read('tests/TestCase.php'));
    }

    #[Test]
    public function installer_is_only_installed_by_name(): void
    {
        Artisan::call('kit:install', ['--all' => true, '--no-interaction' => true]);
        $this->assertNotContains('installer', $this->features());

        $this->assertSame(0, Artisan::call('kit:add', ['features' => ['installer']]));

        Process::assertRan(fn ($process) => in_array('--tag=installer-config', $process->command, true));
        $this->assertStringContainsString("INSTALLER_TOKEN=\n", $this->read('.env.example'));
        $this->assertStringContainsString("INSTALLER_UPDATER_ENABLED=false\n", $this->read('.env'));
        $this->assertStringContainsString("\n/storage/installed\n", $this->read('.gitignore'));

        Artisan::call('kit:remove', ['features' => ['installer'], '--force' => true]);
        $this->assertSame("/vendor\n/node_modules\n", $this->read('.gitignore'));
    }

    /**
     * @return array<int, string>
     */
    private function features(): array
    {
        return array_keys(json_decode($this->read('kit.json'), true)['features']);
    }

    private function read(string $file): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($this->project.'/'.$file));
    }
}
