<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Tests\TestCase;

class SetupCommandTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        // A fresh Laravel 13 (files taken from a "laravel new" project).
        $this->fixture('app-config.php.txt', 'config/app.php');
        $this->fixture('bootstrap-app.php.txt', 'bootstrap/app.php');
        $this->fixture('env.txt', '.env');
        $this->fixture('env.txt', '.env.example');
        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('User.php.txt', 'app/Models/User.php');
        $this->fixture('AppServiceProvider.php.txt', 'app/Providers/AppServiceProvider.php');

        // The artisan/composer subprocesses are faked; they leave what the real ones create.
        Process::fake([
            '*install:api*' => function () {
                mkdir($this->project.'/routes', 0755, true);
                file_put_contents($this->project.'/routes/api.php', "<?php\n");

                return Process::result();
            },
            '*storage:link*' => function () {
                mkdir($this->project.'/public/storage', 0755, true);

                return Process::result();
            },
            '*' => Process::result(),
        ]);

        $this->originalBasePath = $this->app->basePath();
        $this->app->setBasePath($this->project);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);

        parent::tearDown();
    }

    #[Test]
    public function it_applies_the_base_changes(): void
    {
        $this->assertSame(0, Artisan::call('kit:setup'));

        $config = $this->read('config/app.php');
        $this->assertStringContainsString("'timezone' => 'America/Lima',", $config);
        $this->assertStringContainsString("'locale' => env('APP_LOCALE', 'es'),", $config);
        $this->assertStringContainsString("'faker_locale' => env('APP_FAKER_LOCALE', 'es_PE'),", $config);

        foreach (['.env', '.env.example'] as $file) {
            $env = $this->read($file);
            $this->assertStringContainsString("APP_LOCALE=es\n", $env);
            $this->assertStringContainsString("APP_FAKER_LOCALE=es_PE\n", $env);
            $this->assertStringContainsString("SESSION_DRIVER=file\n", $env);
            $this->assertStringContainsString("CACHE_STORE=file\n", $env);
            $this->assertStringContainsString("QUEUE_CONNECTION=database\n", $env);
            $this->assertStringContainsString("FILESYSTEM_DISK=public\n", $env);
            $this->assertStringNotContainsString("APP_NAME=Laravel\n", $env);
        }

        $bootstrap = $this->read('bootstrap/app.php');
        $this->assertStringNotContainsString('shouldRenderJsonWhen', $bootstrap);
        $this->assertStringNotContainsString('use Illuminate\Http\Request;', $bootstrap);
        $this->assertStringContainsString("void {\n        \$middleware->statefulApi();\n    })", $bootstrap);
        $this->assertStringContainsString("void {\n        //\n    })->create();", $bootstrap);
        $this->assertValidPhp('bootstrap/app.php');

        $user = $this->read('app/Models/User.php');
        $this->assertStringContainsString(<<<'PHP'
            class User extends Authenticatable
            {
                /** @use HasFactory<UserFactory> */
                use HasApiTokens, HasFactory, Notifiable;

                /**
                 * The attributes that are mass assignable.
                 *
                 * @var list<string>
                 */
                protected $fillable = [
                    'name',
                    'email',
                    'password',
                ];

                /**
                 * The attributes that should be hidden for serialization.
                 *
                 * @var list<string>
                 */
                protected $hidden = [
                    'password',
                    'remember_token',
                ];

                /**
                 * Get the attributes that should be cast.
            PHP, $user);
        $this->assertStringNotContainsString('#[', $user);
        $this->assertStringNotContainsString('Eloquent\Attributes', $user);
        $this->assertValidPhp('app/Models/User.php');

        $this->assertSame(Stub::render('setup/AppServiceProvider.stub'), $this->read('app/Providers/AppServiceProvider.php'));
        $this->assertFileExists($this->project.'/app/Models/PersonalAccessToken.php');
        $this->assertFileExists($this->project.'/app/Mixins/EloquentBuilderMixin.php');
        $this->assertFileExists($this->project.'/app/Services/.gitkeep');
        $this->assertFileExists($this->project.'/app/helpers.php');
        $this->assertFileExists($this->project.'/lang/app/es.json');

        $composer = json_decode($this->read('composer.json'), true);
        $this->assertSame(['app/helpers.php'], $composer['autoload']['files']);

        $this->assertNotNull(json_decode($this->read('kit.json'), true)['setup']);

        Process::assertRan(fn ($process) => in_array('install:api', $process->command, true));
        Process::assertRan(fn ($process) => $process->command === ['composer', 'dump-autoload', '--no-interaction']);
        Process::assertRan(fn ($process) => in_array('storage:link', $process->command, true));
    }

    #[Test]
    public function running_it_twice_changes_nothing(): void
    {
        Artisan::call('kit:setup');
        $before = $this->snapshot();

        $this->assertSame(0, Artisan::call('kit:setup'));

        $this->assertSame($before, $this->snapshot());
        $this->assertStringNotContainsString('✔', Artisan::output());
    }

    #[Test]
    public function a_modified_provider_is_kept_unless_forced(): void
    {
        file_put_contents($this->project.'/app/Providers/AppServiceProvider.php', "<?php\n// mine\n");

        Artisan::call('kit:setup');
        $this->assertSame("<?php\n// mine\n", $this->read('app/Providers/AppServiceProvider.php'));
        $this->assertMatchesRegularExpression('/AppServiceProvider base.*⏭ ya existe/', Artisan::output());

        Artisan::call('kit:setup', ['--force' => true]);
        $this->assertSame(Stub::render('setup/AppServiceProvider.stub'), $this->read('app/Providers/AppServiceProvider.php'));
    }

    #[Test]
    public function the_locale_can_be_changed(): void
    {
        Artisan::call('kit:setup', ['--locale' => 'en', '--name' => 'Safe Work']);

        $this->assertStringContainsString("'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),", $this->read('config/app.php'));
        $this->assertStringContainsString("APP_LOCALE=en\n", $this->read('.env'));
        $this->assertStringContainsString("APP_NAME=\"Safe Work\"\n", $this->read('.env'));
        $this->assertFileExists($this->project.'/lang/app/en.json');
    }

    #[Test]
    public function an_invalid_locale_is_rejected(): void
    {
        $this->assertSame(1, Artisan::call('kit:setup', ['--locale' => 'español']));

        Process::assertNothingRan();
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

    /**
     * @return array<string, string> relative path => content of every file of the project
     */
    private function snapshot(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->project, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            $files[substr($file->getPathname(), strlen($this->project))] = (string) file_get_contents($file->getPathname());
        }

        ksort($files);

        return $files;
    }
}
