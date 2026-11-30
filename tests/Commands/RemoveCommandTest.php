<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Process\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Tests\TestCase;

class RemoveCommandTest extends TestCase
{
    private string $originalBasePath;

    /** @var array<string, string> */
    private array $original = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('bootstrap-app.php.txt', 'bootstrap/app.php');
        $this->fixture('User.php.txt', 'app/Models/User.php');
        $this->fixture('DatabaseSeeder.php.txt', 'database/seeders/DatabaseSeeder.php');
        file_put_contents($this->project.'/package.json', '{"devDependencies": {"vite": "^8.0.0"}}');
        file_put_contents($this->project.'/kit.json', '{"setup": "2026-11-30 10:00:00", "features": {}}');

        foreach (['app/Models/User.php', 'bootstrap/app.php', 'database/seeders/DatabaseSeeder.php'] as $file) {
            $this->original[$file] = $this->read($file);
        }

        Process::fake();

        $this->originalBasePath = $this->app->basePath();
        $this->app->setBasePath($this->project);

        // permission installed: the packages are in composer.json as composer would leave them.
        Artisan::call('kit:install', ['--only' => 'permission', '--no-interaction' => true]);
        $composer = json_decode($this->read('composer.json'), true);
        $composer['require']['spatie/laravel-permission'] = '^8.3';
        file_put_contents($this->project.'/composer.json', json_encode($composer));

        Process::swap(new Factory);
        Process::fake();
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);

        parent::tearDown();
    }

    #[Test]
    public function it_removes_the_packages_and_the_code_the_kit_added(): void
    {
        $this->assertSame(0, Artisan::call('kit:remove', ['features' => ['permission'], '--force' => true]));

        Process::assertRan(fn ($process) => $process->command === ['composer', 'remove', 'spatie/laravel-permission', '--no-interaction']);

        // The files are back to how they were before kit:install.
        foreach ($this->original as $file => $content) {
            $this->assertSame($content, $this->read($file), "{$file} was not restored.");
        }

        $this->assertFileDoesNotExist($this->project.'/app/Models/Role.php');
        $this->assertFileDoesNotExist($this->project.'/database/seeders/RoleSeeder.php');
        $this->assertArrayNotHasKey('permission', json_decode($this->read('kit.json'), true)['features']);
    }

    #[Test]
    public function files_the_developer_changed_are_kept(): void
    {
        file_put_contents($this->project.'/app/Models/Role.php', "<?php\n// mine\n");

        Artisan::call('kit:remove', ['features' => ['permission'], '--force' => true]);

        $this->assertSame("<?php\n// mine\n", $this->read('app/Models/Role.php'));
        $this->assertStringContainsString('app/Models/Role.php se dejó porque lo modificaste', Artisan::output());
        $this->assertFileDoesNotExist($this->project.'/app/Models/Permission.php');
    }

    #[Test]
    public function packages_used_by_another_installed_feature_stay(): void
    {
        file_put_contents($this->project.'/package.json', json_encode(['dependencies' => ['bootstrap' => '^5.3.8', 'admin-lv' => '^2.0.5', '@popperjs/core' => '^2.11.8']]));
        $manifest = json_decode($this->read('kit.json'), true);
        $manifest['features']['auth'] = ['installed_at' => '2026-11-30 10:00:00', 'packages' => []];
        $manifest['features']['admin'] = ['installed_at' => '2026-11-30 10:00:00', 'packages' => []];
        file_put_contents($this->project.'/kit.json', json_encode($manifest));

        Artisan::call('kit:remove', ['features' => ['admin'], '--force' => true]);

        // bootstrap and popper are also declared by auth, which stays installed.
        Process::assertRan(fn ($process) => $process->command === ['npm', 'uninstall', 'admin-lv']);
    }

    #[Test]
    public function features_installed_always_cannot_be_removed(): void
    {
        $this->assertSame(1, Artisan::call('kit:remove', ['features' => ['core'], '--force' => true]));

        Process::assertNothingRan();
    }

    #[Test]
    public function without_force_and_without_interaction_it_asks_for_force(): void
    {
        $this->assertSame(1, Artisan::call('kit:remove', ['features' => ['permission'], '--no-interaction' => true]));

        $this->assertStringContainsString('--force', Artisan::output());
        Process::assertNothingRan();
        $this->assertStringContainsString('HasRoles', $this->read('app/Models/User.php'));
    }

    #[Test]
    public function a_feature_that_is_not_installed_is_skipped(): void
    {
        $this->assertSame(0, Artisan::call('kit:remove', ['features' => ['excel'], '--force' => true]));

        $this->assertStringContainsString('no está instalado', Artisan::output());
        Process::assertNothingRan();
    }

    private function read(string $file): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($this->project.'/'.$file));
    }
}
