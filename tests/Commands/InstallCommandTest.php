<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Process\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Installer;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Tests\TestCase;

class InstallCommandTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('bootstrap-app.php.txt', 'bootstrap/app.php');
        $this->fixture('User.php.txt', 'app/Models/User.php');
        $this->fixture('DatabaseSeeder.php.txt', 'database/seeders/DatabaseSeeder.php');
        $this->fixture('env.txt', '.env');
        file_put_contents($this->project.'/package.json', '{"devDependencies": {"vite": "^8.0.0"}}');
        file_put_contents($this->project.'/kit.json', '{"setup": "2026-11-30 10:00:00", "features": {}}');

        // vendor:publish leaves the config files the packages would publish.
        Process::fake([
            '*permission-config*' => function () {
                $this->fixture('permission-config.php.txt', 'config/permission.php');

                return Process::result();
            },
            '*PurifierServiceProvider*' => function () {
                mkdir($this->project.'/config', 0755, true);
                file_put_contents($this->project.'/config/purifier.php', "<?php\n\nreturn [\n    'AutoFormat.AutoParagraph' => true,\n    'AutoFormat.RemoveEmpty'   => true,\n];\n");

                return Process::result();
            },
            '*' => Process::result(),
        ]);

        $this->originalBasePath = $this->app->basePath();
        $this->app->setBasePath($this->project);
        config(['app.locale' => 'es']);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);

        parent::tearDown();
    }

    #[Test]
    public function it_installs_the_chosen_features_and_the_ones_always_installed(): void
    {
        $this->assertSame(0, Artisan::call('kit:install', ['--only' => 'permission', '--no-interaction' => true]));

        // One composer require for prod and one for dev, with every package.
        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'mews/purifier:^3.4', 'intervention/image:^4.4', 'spatie/laravel-permission:^8.3', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'laravel-lang/common:^6.8', '--dev', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => in_array('lang:add', $process->command, true) && in_array('es', $process->command, true));
        Process::assertRan(fn ($process) => in_array('--tag=permission-migrations', $process->command, true));
        Process::assertDidntRun(fn ($process) => in_array('laravel/ui:^4.6', $process->command, true));

        $this->assertStringContainsString("'AutoFormat.AutoParagraph' => false,", $this->read('config/purifier.php'));
        $this->assertStringContainsString("'AutoFormat.RemoveEmpty'   => false,", $this->read('config/purifier.php'));
        $this->assertStringContainsString('use App\Models\Permission;', $this->read('config/permission.php'));
        $this->assertStringContainsString('use App\Models\Role;', $this->read('config/permission.php'));

        $this->assertStringContainsString('use HasFactory, HasRoles, Notifiable;', $this->read('app/Models/User.php'));
        $this->assertFileExists($this->project.'/app/Models/Role.php');
        $this->assertFileExists($this->project.'/app/Models/Permission.php');
        $this->assertFileExists($this->project.'/database/seeders/RoleSeeder.php');

        $bootstrap = $this->read('bootstrap/app.php');
        $this->assertStringContainsString('use Spatie\Permission\Middleware\RoleMiddleware;', $bootstrap);
        $this->assertStringContainsString(<<<'PHP'
                    $middleware->alias([
                        'role' => RoleMiddleware::class,
                        'permission' => PermissionMiddleware::class,
                        'role_or_permission' => RoleOrPermissionMiddleware::class,
                    ]);
            PHP, $bootstrap);
        $this->assertValidPhp('bootstrap/app.php');

        $seeder = $this->read('database/seeders/DatabaseSeeder.php');
        $this->assertStringContainsString("\$this->call(PermissionSeeder::class);\n        \$this->call(RoleSeeder::class);", $seeder);
        $this->assertValidPhp('database/seeders/DatabaseSeeder.php');

        $manifest = json_decode($this->read('kit.json'), true);
        $this->assertSame(['core', 'lang', 'permission'], array_keys($manifest['features']));
        $this->assertSame('^8.3', $manifest['features']['permission']['packages']['spatie/laravel-permission']);
    }

    #[Test]
    public function installed_features_are_skipped_the_second_time(): void
    {
        Artisan::call('kit:install', ['--only' => 'permission', '--no-interaction' => true]);
        $bootstrap = $this->read('bootstrap/app.php');

        Process::swap(new Factory);
        Process::fake();
        $this->assertSame(0, Artisan::call('kit:install', ['--only' => 'permission', '--no-interaction' => true]));

        Process::assertNothingRan();
        $this->assertStringContainsString('ya instalado', Artisan::output());
        $this->assertSame($bootstrap, $this->read('bootstrap/app.php'));
    }

    #[Test]
    public function without_options_and_without_interaction_it_installs_the_preselected_ones(): void
    {
        Artisan::call('kit:install', ['--no-interaction' => true]);

        $features = array_keys(json_decode($this->read('kit.json'), true)['features']);

        $this->assertContains('permission', $features);
        $this->assertContains('excel', $features);
        $this->assertNotContains('fpdi', $features);
        $this->assertNotContains('ai', $features);

        Process::assertRan(fn ($process) => ($process->command[0] ?? null) === 'npm' && in_array('admin-lv@^2.0.5', $process->command, true));
    }

    #[Test]
    public function except_installs_everything_but_the_given_features(): void
    {
        Artisan::call('kit:install', ['--except' => 'realtime,testing', '--no-interaction' => true]);

        $features = array_keys(json_decode($this->read('kit.json'), true)['features']);

        $this->assertContains('ai', $features);
        $this->assertNotContains('realtime', $features);
        $this->assertNotContains('testing', $features);
    }

    #[Test]
    public function an_unknown_feature_is_rejected(): void
    {
        $this->assertSame(1, Artisan::call('kit:install', ['--only' => 'permision', '--no-interaction' => true]));

        Process::assertNothingRan();
    }

    #[Test]
    public function dependencies_are_installed_first(): void
    {
        $make = fn (string $name, array $dependsOn = []) => new class($name, $dependsOn) extends Feature
        {
            public function __construct(private string $featureName, private array $requires)
            {
                parent::__construct();
            }

            public function configure(): void
            {
                $this->name($this->featureName)->dependsOn(...$this->requires);
            }
        };

        $admin = $make('admin', ['auth']);
        $auth = $make('auth', ['core']);
        $core = $make('core');

        $resolved = Installer::resolve([$admin], [$core, $auth, $admin]);

        $this->assertSame(['core', 'auth', 'admin'], array_map(fn ($feature) => $feature->name, $resolved));
    }

    #[Test]
    public function middleware_aliases_are_added_to_an_existing_alias_call(): void
    {
        file_put_contents($this->project.'/bootstrap/app.php', <<<'PHP'
            <?php

            use App\Http\Middleware\EnsureAccountIsActivated;
            use Illuminate\Foundation\Application;
            use Illuminate\Foundation\Configuration\Middleware;

            return Application::configure(basePath: dirname(__DIR__))
                ->withMiddleware(function (Middleware $middleware): void {
                    $middleware->alias([
                        'activated' => EnsureAccountIsActivated::class,
                    ]);
                })->create();
            PHP);

        $file = new PhpFile($this->project.'/bootstrap/app.php');
        $this->assertTrue($file->addMiddlewareAliases(['role' => 'Spatie\Permission\Middleware\RoleMiddleware']));
        $this->assertFalse($file->addMiddlewareAliases(['role' => 'Spatie\Permission\Middleware\RoleMiddleware']));
        $file->save();

        $this->assertStringContainsString(<<<'PHP'
                    $middleware->alias([
                        'activated' => EnsureAccountIsActivated::class,
                        'role' => RoleMiddleware::class,
                    ]);
            PHP, $this->read('bootstrap/app.php'));
        $this->assertValidPhp('bootstrap/app.php');
    }

    private function read(string $file): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($this->project.'/'.$file));
    }

    private function assertValidPhp(string $file): void
    {
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($this->project.'/'.$file), $output, $code);

        $this->assertSame(0, $code, "{$file} is not valid PHP.");
    }
}
