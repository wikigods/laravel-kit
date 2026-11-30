<?php

namespace Wikigods\LaravelKit\Tests\Support;

use Illuminate\Process\Factory;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\Composer;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Npm;
use Wikigods\LaravelKit\Support\Pristine;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Tests\TestCase;

class ProjectFilesTest extends TestCase
{
    #[Test]
    public function composer_requires_only_missing_packages_in_one_call(): void
    {
        file_put_contents($this->project.'/composer.json', json_encode([
            'require' => ['laravel/framework' => '^13.0', 'mews/purifier' => '^3.4'],
        ]));
        $process = new Factory;
        $process->fake();

        (new Composer($this->project, $process))->require([
            'mews/purifier' => '^3.4',
            'intervention/image' => '^4.4',
        ]);

        $process->assertRan(fn ($pending) => $pending->command === [
            'composer', 'require', 'intervention/image:^4.4', '--no-interaction',
        ]);
    }

    #[Test]
    public function composer_does_not_run_when_everything_is_installed(): void
    {
        file_put_contents($this->project.'/composer.json', json_encode(['require-dev' => ['laravel/dusk' => '^8.7']]));
        $process = new Factory;
        $process->fake();

        $result = (new Composer($this->project, $process))->require(['laravel/dusk' => '^8.7'], dev: true);

        $this->assertNull($result);
        $process->assertNothingRan();
    }

    #[Test]
    public function composer_registers_an_autoload_file_once(): void
    {
        file_put_contents($this->project.'/composer.json', json_encode(['autoload' => ['psr-4' => ['App\\' => 'app/']]]));
        $composer = new Composer($this->project);

        $this->assertTrue($composer->addAutoloadFile('app/helpers.php'));
        $this->assertFalse($composer->addAutoloadFile('app/helpers.php'));

        $json = json_decode(file_get_contents($this->project.'/composer.json'), true);
        $this->assertSame(['app/helpers.php'], $json['autoload']['files']);
        $this->assertSame(['App\\' => 'app/'], $json['autoload']['psr-4']);
    }

    #[Test]
    public function npm_uses_pnpm_when_its_lockfile_exists(): void
    {
        $npm = new Npm($this->project);
        $this->assertSame(['npm', 'install', '--save-dev', 'select2@^4.1'], $npm->addCommand(['select2' => '^4.1'], dev: true));

        touch($this->project.'/pnpm-lock.yaml');
        $this->assertSame(['pnpm', 'add', 'select2@^4.1'], $npm->addCommand(['select2' => '^4.1']));
    }

    #[Test]
    public function pnpm_builds_nobody_approved_are_set_to_false_and_the_command_runs_again(): void
    {
        touch($this->project.'/pnpm-lock.yaml');
        file_put_contents($this->project.'/pnpm-workspace.yaml', "allowBuilds:\n  esbuild: set this to true or false\n  sharp: true\n  admin-lv: set this to true or false\n");
        $failed = false;

        \Illuminate\Support\Facades\Process::fake(function () use (&$failed) {
            if (! $failed) {
                $failed = true;

                return \Illuminate\Support\Facades\Process::result(
                    output: 'devDependencies: + bootstrap 5.3.9',
                    errorOutput: '[ERR_PNPM_IGNORED_BUILDS] Ignored build scripts: @parcel/watcher@2.6.0, esbuild@0.28.2. Run "pnpm approve-builds" to pick which dependencies should be allowed to run scripts.',
                    exitCode: 1,
                );
            }

            return \Illuminate\Support\Facades\Process::result();
        });

        $npm = new Npm($this->project);
        $npm->run(new \Wikigods\LaravelKit\Context($this->project), $npm->addCommand(['bootstrap' => '^5.3.8'], dev: true));

        \Illuminate\Support\Facades\Process::assertRanTimes(fn ($process) => $process->command === ['pnpm', 'add', '-D', 'bootstrap@^5.3.8'], 2);
        $this->assertSame(
            "allowBuilds:\n  '@parcel/watcher': false\n  esbuild: false\n  sharp: true\n  admin-lv: false\n",
            str_replace("\r\n", "\n", file_get_contents($this->project.'/pnpm-workspace.yaml')),
        );
    }

    #[Test]
    public function the_manifest_keeps_the_first_install_date(): void
    {
        $manifest = new Manifest($this->project);
        $manifest->markSetup();
        $manifest->add('permission', ['spatie/laravel-permission' => '^8.3']);
        $manifest->save();

        $json = json_decode(file_get_contents($this->project.'/kit.json'), true);
        $installedAt = $json['features']['permission']['installed_at'];

        $manifest = new Manifest($this->project);
        $manifest->add('permission', ['spatie/laravel-permission' => '^8.4']);

        $this->assertTrue($manifest->setupDone());
        $this->assertSame($installedAt, $manifest->features()['permission']['installed_at']);
        $this->assertSame('^8.4', $manifest->features()['permission']['packages']['spatie/laravel-permission']);
    }

    #[Test]
    public function stubs_are_rendered_and_never_overwritten_without_force(): void
    {
        $stub = $this->project.'/model.stub';
        file_put_contents($stub, "namespace {{ namespace }};\nclass {{model}} {}\n");
        $target = $this->project.'/app/Models/Role.php';
        $replacements = ['namespace' => 'App\Models', 'model' => 'Role'];

        $this->assertSame(Result::Created, Stub::copy($stub, $target, $replacements));
        $this->assertSame("namespace App\Models;\nclass Role {}\n", file_get_contents($target));

        file_put_contents($target, 'edited');
        $this->assertSame(Result::Skipped, Stub::copy($stub, $target, $replacements));
        $this->assertSame('edited', file_get_contents($target));

        $this->assertSame(Result::Overwritten, Stub::copy($stub, $target, $replacements, force: true));
    }

    #[Test]
    public function pristine_recognizes_the_default_laravel_file_with_any_line_ending(): void
    {
        $path = $this->fixture('AppServiceProvider.php.txt', 'app/Providers/AppServiceProvider.php');
        $pristine = new Pristine($this->project);

        $this->assertTrue($pristine->check('app/Providers/AppServiceProvider.php'));

        file_put_contents($path, str_replace("\n", "\r\n", str_replace("\r\n", "\n", file_get_contents($path))));
        $this->assertTrue($pristine->check('app/Providers/AppServiceProvider.php'));

        file_put_contents($path, str_replace('//', '$this->registerSanctum();', file_get_contents($path)));
        $this->assertFalse($pristine->check('app/Providers/AppServiceProvider.php'));
        $this->assertFalse($pristine->check('bootstrap/app.php'));
    }
}
