<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Tests\TestCase;

class StatusNewProductionTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        // A fresh Laravel 13.
        $this->fixture('app-config.php.txt', 'config/app.php');
        $this->fixture('bootstrap-app.php.txt', 'bootstrap/app.php');
        $this->fixture('env.txt', '.env');
        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('User.php.txt', 'app/Models/User.php');
        $this->fixture('AppServiceProvider.php.txt', 'app/Providers/AppServiceProvider.php');
        $this->fixture('DatabaseSeeder.php.txt', 'database/seeders/DatabaseSeeder.php');

        Process::fake([
            '*install:api*' => function () {
                mkdir($this->project.'/routes', 0755, true);
                file_put_contents($this->project.'/routes/api.php', "<?php\n");

                return Process::result();
            },
            '*' => Process::result(),
        ]);

        $this->originalBasePath = $this->app->basePath();
        $this->app->setBasePath($this->project);
        config(['app.locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);

        parent::tearDown();
    }

    #[Test]
    public function status_lists_installed_and_available_features(): void
    {
        file_put_contents($this->project.'/kit.json', json_encode([
            'setup' => '2026-11-30 10:00:00',
            'features' => ['excel' => ['installed_at' => '2026-11-30 10:05:00', 'packages' => ['maatwebsite/excel' => '^4.0']]],
        ]));

        $this->assertSame(0, Artisan::call('kit:status'));
        $output = Artisan::output();

        $this->assertMatchesRegularExpression('/kit:setup.*aplicado/', $output);
        $this->assertMatchesRegularExpression('/excel\s*\|\s*kit:install\s*\|\s*✔ 2026-11-30 10:05:00/', $output);
        $this->assertMatchesRegularExpression('/captcha\s*\|\s*kit:add\s*\|\s*disponible/', $output);
        $this->assertStringContainsString('1 de 36 features instalados', $output);
    }

    #[Test]
    public function status_works_without_kit_json(): void
    {
        $this->assertSame(0, Artisan::call('kit:status'));

        $this->assertMatchesRegularExpression('/kit:setup.*pendiente/', Artisan::output());
    }

    #[Test]
    public function new_runs_setup_and_then_install_with_the_new_locale(): void
    {
        $this->assertSame(0, Artisan::call('kit:new', ['--locale' => 'es', '--only' => 'excel', '--no-interaction' => true]));

        $this->assertStringContainsString("'locale' => env('APP_LOCALE', 'es'),", file_get_contents($this->project.'/config/app.php'));

        $manifest = json_decode(file_get_contents($this->project.'/kit.json'), true);
        $this->assertNotNull($manifest['setup']);
        $this->assertSame(['core', 'excel', 'lang'], array_keys($manifest['features']));

        // lang:add uses the locale chosen in kit:new, not the one loaded before kit:setup.
        Process::assertRan(fn ($process) => in_array('lang:add', $process->command, true) && in_array('es', $process->command, true));
    }

    #[Test]
    public function production_adds_protect_database_once(): void
    {
        file_put_contents($this->project.'/app/Providers/AppServiceProvider.php', Stub::render('setup/AppServiceProvider.stub'));

        $this->assertSame(0, Artisan::call('kit:production'));
        $this->assertStringContainsString('✔ actualizado', Artisan::output());
        $first = file_get_contents($this->project.'/app/Providers/AppServiceProvider.php');

        $this->assertSame(0, Artisan::call('kit:production'));
        $this->assertStringContainsString('⏭ ya existe', Artisan::output());
        $this->assertSame($first, file_get_contents($this->project.'/app/Providers/AppServiceProvider.php'));

        $content = str_replace("\r\n", "\n", $first);
        $this->assertStringContainsString("use Illuminate\\Support\\Facades\\DB;\nuse Illuminate\\Support\\Facades\\Route;", $content);
        $this->assertStringContainsString("        \$this->registerPasswordDefaults();\n        \$this->protectDatabase();\n    }", $content);
        $this->assertStringContainsString(<<<'PHP'
                /**
                 * Blocks migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback and db:wipe.
                 */
                private function protectDatabase(): void
                {
                    DB::prohibitDestructiveCommands($this->app->isProduction());
                }
            }
            PHP, $content);

        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($this->project.'/app/Providers/AppServiceProvider.php'), $output, $code);
        $this->assertSame(0, $code);
    }
}
