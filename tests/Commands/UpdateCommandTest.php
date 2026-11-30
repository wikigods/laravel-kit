<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Tests\TestCase;

class UpdateCommandTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        file_put_contents($this->project.'/composer.json', json_encode([
            'require' => ['php' => '^8.3', 'ext-json' => '*', 'laravel/framework' => '^13.0', 'mews/purifier' => '^3.4', 'spatie/laravel-permission' => '^8.3'],
            'require-dev' => ['laravel/pint' => '^1.27'],
        ]));
        file_put_contents($this->project.'/package.json', json_encode([
            'devDependencies' => ['vite' => '^8.0.0', 'bootstrap' => '^5.3.8', 'admin-lv' => '^2.0.5'],
        ]));
        file_put_contents($this->project.'/kit.json', json_encode([
            'setup' => '2026-11-30 10:00:00',
            'features' => [
                'core' => ['installed_at' => '2026-11-30 10:00:00', 'packages' => ['mews/purifier' => '^3.4']],
                'permission' => ['installed_at' => '2026-11-30 10:00:00', 'packages' => ['spatie/laravel-permission' => '^8.3']],
                'admin' => ['installed_at' => '2026-11-30 10:00:00', 'packages' => ['admin-lv' => '^2.0.5']],
            ],
        ]));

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
    public function it_updates_the_packages_of_the_kit_within_their_constraints(): void
    {
        $this->assertSame(0, Artisan::call('kit:update'));

        // intervention/image is not in composer.json: it is not touched.
        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'update', 'mews/purifier', 'spatie/laravel-permission', '--with-all-dependencies', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => $process->command === ['npm', 'update', 'bootstrap', 'admin-lv']);
        Process::assertDidntRun(fn ($process) => in_array('laravel/framework', $process->command, true));
    }

    #[Test]
    public function latest_rewrites_the_constraints_and_kit_json(): void
    {
        // A fresh fake: the one of setUp already answers "*" before this pattern.
        Process::swap(new \Illuminate\Process\Factory);
        Process::fake([
            '*composer*require*' => function () {
                $composer = json_decode(file_get_contents($this->project.'/composer.json'), true);
                $composer['require']['spatie/laravel-permission'] = '^9.0';
                file_put_contents($this->project.'/composer.json', json_encode($composer));

                return Process::result();
            },
            '*' => Process::result(),
        ]);

        $this->assertSame(0, Artisan::call('kit:update', ['--latest' => true]));

        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'mews/purifier', 'spatie/laravel-permission', '--with-all-dependencies', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => $process->command === ['npm', 'install', 'bootstrap@latest', 'admin-lv@latest']);

        $manifest = json_decode(file_get_contents($this->project.'/kit.json'), true);
        $this->assertSame('^9.0', $manifest['features']['permission']['packages']['spatie/laravel-permission']);
        $this->assertSame('2026-11-30 10:00:00', $manifest['features']['permission']['installed_at']);
    }

    #[Test]
    public function all_updates_every_package_of_the_project(): void
    {
        touch($this->project.'/pnpm-lock.yaml');

        Artisan::call('kit:update', ['--all' => true]);

        Process::assertRan(fn ($process) => $process->command === ['composer', 'update', '--with-all-dependencies', '--no-interaction']);
        Process::assertRan(fn ($process) => $process->command === ['pnpm', 'update']);
    }

    #[Test]
    public function all_with_latest_takes_every_direct_package_to_its_latest_version(): void
    {
        touch($this->project.'/pnpm-lock.yaml');

        Artisan::call('kit:update', ['--all' => true, '--latest' => true]);

        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'laravel/framework', 'mews/purifier', 'spatie/laravel-permission', 'laravel/pint', '--with-all-dependencies', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => $process->command === ['pnpm', 'update', '--latest']);
    }

    #[Test]
    public function dry_run_only_shows_what_is_outdated(): void
    {
        $manifest = file_get_contents($this->project.'/kit.json');

        $this->assertSame(0, Artisan::call('kit:update', ['--dry-run' => true]));

        Process::assertRan(fn ($process) => $process->command === ['composer', 'outdated', 'mews/purifier', 'spatie/laravel-permission']);
        Process::assertRan(fn ($process) => $process->command === ['npm', 'outdated', 'bootstrap', 'admin-lv']);
        Process::assertDidntRun(fn ($process) => in_array('update', $process->command, true));
        $this->assertSame($manifest, file_get_contents($this->project.'/kit.json'));
    }

    #[Test]
    public function composer_only_leaves_npm_alone(): void
    {
        Artisan::call('kit:update', ['--composer' => true]);

        Process::assertRan(fn ($process) => $process->command[0] === 'composer');
        Process::assertDidntRun(fn ($process) => $process->command[0] === 'npm');
    }

    #[Test]
    public function without_kit_packages_it_suggests_all(): void
    {
        file_put_contents($this->project.'/kit.json', '{"setup": null, "features": {}}');

        $this->assertSame(0, Artisan::call('kit:update'));

        $this->assertStringContainsString('--all', Artisan::output());
        Process::assertNothingRan();
    }
}
