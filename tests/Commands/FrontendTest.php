<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Process\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Setup\ConfigureFrontend;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Support\ViteConfig;
use Wikigods\LaravelKit\Tests\TestCase;

class FrontendTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        // The frontend of a fresh Laravel 13: Tailwind.
        $this->fixture('package.json.txt', 'package.json');
        $this->fixture('vite.config.js.txt', 'vite.config.js');
        $this->fixture('app.css.txt', 'resources/css/app.css');
        mkdir($this->project.'/resources/js', 0755, true);
        file_put_contents($this->project.'/resources/js/app.js', "//\n");
        $this->fixture('composer.json.txt', 'composer.json');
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
    public function setup_replaces_tailwind_with_bootstrap_sass_and_vue(): void
    {
        $step = new ConfigureFrontend;
        $context = new Context($this->project);

        $this->assertSame(Result::Updated, $step->run($context));

        Process::assertRan(fn ($process) => $process->command === ['npm', 'uninstall', 'tailwindcss', '@tailwindcss/vite']);
        Process::assertRan(fn ($process) => $process->command[0] === 'npm'
            && in_array('--save-dev', $process->command, true)
            && in_array('bootstrap@^5.3.8', $process->command, true)
            && in_array('sass@^1.106.1', $process->command, true)
            && in_array('@vitejs/plugin-vue@^6.0.10', $process->command, true));

        $this->assertFileDoesNotExist($this->project.'/resources/css/app.css');
        $this->assertSame(Stub::render('setup/frontend/vite.config.js.stub'), $this->read('vite.config.js'));
        $this->assertSame(Stub::render('setup/frontend/resources/js/app.js.stub'), $this->read('resources/js/app.js'));
        $this->assertFileExists($this->project.'/resources/js/bootstrap.js');
        $this->assertFileExists($this->project.'/resources/sass/app.scss');
        $this->assertFileExists($this->project.'/resources/sass/_variables.scss');

        // The second time: the files are the kit's ones and npm already has everything (package.json is faked).
        file_put_contents($this->project.'/package.json', json_encode(['devDependencies' => ConfigureFrontend::PACKAGES]));
        Process::swap(new Factory);
        Process::fake();

        $this->assertSame(Result::Unchanged, $step->run($context));
        Process::assertNothingRan();
    }

    #[Test]
    public function setup_keeps_a_vite_config_you_changed(): void
    {
        file_put_contents($this->project.'/vite.config.js', "// mine\n");

        (new ConfigureFrontend)->run(new Context($this->project));

        $this->assertSame("// mine\n", $this->read('vite.config.js'));
    }

    #[Test]
    public function admin_and_data_tables_turn_the_base_into_the_panel(): void
    {
        (new ConfigureFrontend)->run(new Context($this->project));
        $base = ['app.scss' => $this->read('resources/sass/app.scss'), 'bootstrap.js' => $this->read('resources/js/bootstrap.js')];

        $this->assertSame(0, Artisan::call('kit:install', ['--only' => 'data-tables', '--no-interaction' => true]));

        // data-tables brings admin, which goes first.
        $features = array_keys(json_decode($this->read('kit.json'), true)['features']);
        $this->assertContains('admin', $features);

        $scss = $this->read('resources/sass/app.scss');
        $this->assertStringNotContainsString("@import 'bootstrap/scss/bootstrap';", $scss);
        $this->assertStringContainsString("@import 'admin-lv/dist/css/adminlv.min.css';", $scss);

        $js = $this->read('resources/js/bootstrap.js');
        $this->assertStringStartsWith($base['bootstrap.js'], $js);
        $this->assertLessThan(strpos($js, '// DataTables'), strpos($js, '// Admin panel'));
        $this->assertStringContainsString('window.select2 = function', $js);
        $this->assertSame(1, substr_count($js, 'window.select2 = function'));

        Process::assertRan(fn ($process) => $process->command[0] === 'npm'
            && in_array('--save-dev', $process->command, true)
            && in_array('admin-lv@^2.0.5', $process->command, true)
            && in_array('datatables.net-bs5@^3.1.4', $process->command, true));

        // kit:remove leaves both files as the frontend base left them.
        $composer = json_decode($this->read('composer.json'), true);
        $composer['require']['yajra/laravel-datatables-oracle'] = '^13.3';
        file_put_contents($this->project.'/composer.json', json_encode($composer));
        Artisan::call('kit:remove', ['features' => ['data-tables', 'admin'], '--force' => true]);

        $this->assertSame($base['app.scss'], $this->read('resources/sass/app.scss'));
        $this->assertSame($base['bootstrap.js'], $this->read('resources/js/bootstrap.js'));
    }

    #[Test]
    public function frontend_adds_the_site_entries_to_vite(): void
    {
        (new ConfigureFrontend)->run(new Context($this->project));
        $vite = $this->read('vite.config.js');

        Artisan::call('kit:install', ['--only' => 'frontend', '--no-interaction' => true]);

        $this->assertFileExists($this->project.'/resources/js/site.js');
        $this->assertFileExists($this->project.'/resources/sass/site.scss');
        $this->assertStringContainsString(<<<'JS'
                        input: [
                            'resources/sass/app.scss',
                            'resources/js/app.js',
                            'resources/sass/site.scss',
                            'resources/js/site.js',
                        ],
            JS, $this->read('vite.config.js'));

        Artisan::call('kit:remove', ['features' => ['frontend'], '--force' => true]);

        $this->assertSame($vite, $this->read('vite.config.js'));
        $this->assertFileDoesNotExist($this->project.'/resources/js/site.js');
    }

    #[Test]
    public function pwa_adds_the_plugin_to_vite_once_and_removes_it(): void
    {
        (new ConfigureFrontend)->run(new Context($this->project));
        $vite = $this->read('vite.config.js');

        Artisan::call('kit:add', ['features' => ['pwa']]);
        Artisan::call('kit:add', ['features' => ['pwa'], '--force' => true]);

        $config = $this->read('vite.config.js');
        $this->assertSame(1, substr_count($config, "import { VitePWA } from 'vite-plugin-pwa';"));
        $this->assertSame(1, substr_count($config, 'VitePWA({'));
        $this->assertStringContainsString("import vue from '@vitejs/plugin-vue';\nimport { VitePWA } from 'vite-plugin-pwa';", $config);
        $this->assertStringContainsString("            },\n        }),\n        VitePWA({", $config);
        $this->assertFileExists($this->project.'/resources/js/sw.js');

        Artisan::call('kit:remove', ['features' => ['pwa'], '--force' => true]);

        $this->assertSame($vite, $this->read('vite.config.js'));
    }

    #[Test]
    public function vite_inputs_are_added_to_a_config_with_another_layout(): void
    {
        file_put_contents($this->project.'/vite.config.js', "export default defineConfig({\n    plugins: [\n        laravel({\n            input: ['resources/css/app.css', 'resources/js/app.js'],\n        }),\n    ],\n});\n");
        $vite = new ViteConfig($this->project.'/vite.config.js');

        $this->assertTrue($vite->addInput('resources/js/site.js'));
        $this->assertFalse($vite->addInput('resources/js/site.js'));
        $this->assertStringContainsString("'resources/js/app.js',\n                'resources/js/site.js',\n            ]", $vite->content());
    }

    private function read(string $file): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($this->project.'/'.$file));
    }
}
