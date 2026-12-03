<?php

namespace Wikigods\LaravelKit\Tests\Commands;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Support\Env;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Tests\TestCase;

class RealtimeTest extends TestCase
{
    private string $originalBasePath;

    private ?string $keyDuringInstall = null;

    private int $runs = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture('composer.json.txt', 'composer.json');
        $this->fixture('env.txt', '.env');
        $this->fixture('env.txt', '.env.example');
        file_put_contents($this->project.'/package.json', '{"devDependencies": {}}');
        file_put_contents($this->project.'/kit.json', '{"setup": "2026-11-30 10:00:00", "features": {"core": {"installed_at": "x", "packages": {}}, "lang": {"installed_at": "x", "packages": {}}}}');
        mkdir($this->project.'/resources/js', 0755, true);
        mkdir($this->project.'/routes', 0755, true);
        file_put_contents($this->project.'/resources/js/app.js', Stub::render('setup/frontend/resources/js/app.js.stub'));

        Process::fake([
            // What the real command does on Windows with a .env in LF: it repeats the key.
            '*install:broadcasting*' => function () {
                $this->runs++;
                $this->keyDuringInstall = (new Env($this->project.'/.env'))->get('REVERB_APP_KEY');
                file_put_contents($this->project.'/routes/channels.php', "<?php\n");
                file_put_contents($this->project.'/.env', "\nBROADCAST_CONNECTION=reverb", FILE_APPEND);

                $app = $this->project.'/resources/js/app.js';
                $import = "import { createApp } from 'vue';";
                file_put_contents($app, str_replace($import, $import.PHP_EOL."import { configureEcho } from '@laravel/echo-vue';\n\nconfigureEcho({\n    broadcaster: 'reverb',\n});", file_get_contents($app)));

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
    public function it_writes_the_reverb_keys_before_the_connection(): void
    {
        $this->assertSame(0, $this->install());

        $env = new Env($this->project.'/.env');
        $this->assertNotEmpty($this->keyDuringInstall);
        $this->assertSame($this->keyDuringInstall, $env->get('REVERB_APP_KEY'));
        $this->assertNotEmpty($env->get('REVERB_APP_ID'));
        $this->assertNotEmpty($env->get('REVERB_APP_SECRET'));
        $this->assertSame('reverb', $env->get('BROADCAST_CONNECTION'));
        $this->assertSame(1, substr_count($env->content(), 'BROADCAST_CONNECTION='));

        // The example has the keys without the credentials.
        $example = new Env($this->project.'/.env.example');
        $this->assertSame('', $example->get('REVERB_APP_SECRET'));
        $this->assertSame('localhost', $example->get('REVERB_HOST'));
    }

    #[Test]
    public function reinstalling_keeps_the_keys_and_does_not_repeat_echo(): void
    {
        $this->install();
        $env = file_get_contents($this->project.'/.env');

        $this->assertSame(0, $this->install(['--force' => true]));

        $this->assertSame(1, $this->runs);
        $this->assertSame($env, file_get_contents($this->project.'/.env'));
        $this->assertSame(1, substr_count(file_get_contents($this->project.'/resources/js/app.js'), 'configureEcho({'));
    }

    #[Test]
    public function removing_it_leaves_an_app_that_boots_and_installing_it_again_configures_echo(): void
    {
        $this->install();
        $composer = json_decode(file_get_contents($this->project.'/composer.json'), true);
        $composer['require']['laravel/reverb'] = '^1.0';
        file_put_contents($this->project.'/composer.json', json_encode($composer));

        $this->assertSame(0, Artisan::call('kit:remove', ['features' => ['realtime'], '--force' => true]));

        $this->assertSame('log', (new Env($this->project.'/.env'))->get('BROADCAST_CONNECTION'));
        $this->assertStringNotContainsString('cho-vue', file_get_contents($this->project.'/resources/js/app.js'));

        // composer runs package:discover: it has to see "log", not what this process loaded.
        Process::assertRan(fn ($process) => $process->command === ['composer', 'remove', 'laravel/reverb', '--no-interaction']
            && $process->environment === ['BROADCAST_CONNECTION' => 'log']);

        $this->install();
        $this->assertSame(1, substr_count(file_get_contents($this->project.'/resources/js/app.js'), 'configureEcho({'));
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function install(array $options = []): int
    {
        return Artisan::call('kit:install', ['--only' => 'realtime', '--no-interaction' => true, ...$options]);
    }
}
