<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Process\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Tests\TestCase;

class AddCommandTest extends TestCase
{
    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('env.txt', '.env');
        $this->fixture('env.txt', '.env.example');
        $this->fixture('services.php.txt', 'config/services.php');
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
    public function it_installs_the_optional_features_given_by_name(): void
    {
        $this->assertSame(0, Artisan::call('kit:add', ['features' => ['captcha', 'socialite', 'paratest']]));

        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'laravel/socialite:^5.29', 'anhskohbo/no-captcha:^3.8', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => $process->command === [
            'composer', 'require', 'brianium/paratest:^7.20', '--dev', '--no-interaction',
        ]);
        Process::assertRan(fn ($process) => in_array('--provider=Anhskohbo\NoCaptcha\NoCaptchaServiceProvider', $process->command, true));

        foreach (['.env', '.env.example'] as $file) {
            $env = $this->read($file);
            $this->assertStringContainsString("NOCAPTCHA_SECRET=\n", $env);
            $this->assertStringContainsString("NOCAPTCHA_SITEKEY=\n", $env);
            $this->assertStringContainsString("GITHUB_REDIRECT_URI=\${APP_URL}/auth/github/callback\n", $env);
        }

        $services = $this->read('config/services.php');
        $this->assertStringContainsString(<<<'PHP'
                'github' => [
                    'client_id' => env('GITHUB_CLIENT_ID'),
                    'client_secret' => env('GITHUB_CLIENT_SECRET'),
                    'redirect' => env('GITHUB_REDIRECT_URI'),
                ],

            ];
            PHP, $services);
        $this->assertValidPhp('config/services.php');

        $features = array_keys(json_decode($this->read('kit.json'), true)['features']);
        $this->assertSame(['captcha', 'paratest', 'socialite'], $features);
    }

    #[Test]
    public function running_it_again_changes_nothing(): void
    {
        Artisan::call('kit:add', ['features' => ['socialite', 'captcha']]);
        $services = $this->read('config/services.php');
        $env = $this->read('.env');

        Process::swap(new Factory);
        Process::fake();
        $this->assertSame(0, Artisan::call('kit:add', ['features' => ['socialite', 'captcha']]));

        Process::assertNothingRan();
        $this->assertSame($services, $this->read('config/services.php'));
        $this->assertSame($env, $this->read('.env'));

        // With --force it runs again, but the provider and the variables are not duplicated.
        Artisan::call('kit:add', ['features' => ['socialite', 'captcha'], '--force' => true]);
        $this->assertSame(1, substr_count($this->read('config/services.php'), "'github' =>"));
        $this->assertSame(1, substr_count($this->read('.env'), 'NOCAPTCHA_SECRET='));
    }

    #[Test]
    public function a_regular_feature_points_to_kit_install(): void
    {
        $this->assertSame(1, Artisan::call('kit:add', ['features' => ['permission']]));

        $this->assertStringContainsString('kit:install', Artisan::output());
        Process::assertNothingRan();
    }

    #[Test]
    public function without_features_and_without_interaction_it_fails(): void
    {
        $this->assertSame(1, Artisan::call('kit:add', ['--no-interaction' => true]));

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
}
