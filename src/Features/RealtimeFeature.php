<?php

namespace Wikigods\LaravelKit\Features;

use Illuminate\Support\Str;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Support\Env;

class RealtimeFeature extends Feature
{
    /** What install:broadcasting writes in resources/js/app.js. */
    private const string ECHO = '/^import \{ configureEcho \} from \'@laravel\/echo-vue\';\R\R?configureEcho\(\{\R\s*broadcaster: \'reverb\',\R\}\);\R?/m';

    public function configure(): void
    {
        $this->name('realtime')
            ->description('WebSockets con Laravel Reverb y Echo')
            ->preselected()
            ->requires('laravel/reverb', '^1.0')
            ->publishesTags('reverb-config')
            ->requiresNpmDev('laravel-echo', '^2.6.3')
            ->requiresNpmDev('pusher-js', '^8.6.0')
            ->requiresNpmDev('@laravel/echo-vue', '^2.6.3')
            ->notes('realtime: levanta el servidor de WebSockets con php artisan reverb:start.');
    }

    /**
     * install:broadcasting only creates the REVERB_* keys when it installs
     * Reverb itself. Here Composer already did, so the kit writes them, and
     * before the connection: with "reverb" and no key the app does not boot.
     */
    public function afterInstall(Context $context): void
    {
        $this->writeKeys($context->path('.env'), [
            'REVERB_APP_ID' => (string) random_int(100_000, 999_999),
            'REVERB_APP_KEY' => Str::lower(Str::random(20)),
            'REVERB_APP_SECRET' => Str::lower(Str::random(20)),
        ]);
        $this->writeKeys($context->path('.env.example'), ['REVERB_APP_ID' => '', 'REVERB_APP_KEY' => '', 'REVERB_APP_SECRET' => '']);

        // Only when something is missing: every run injects configureEcho() in app.js again.
        if (! is_file($context->path('routes/channels.php')) || ! $this->hasEcho($context)) {
            $context->artisan(['install:broadcasting', '--reverb', '--without-node', '--no-interaction']);
        }

        $context->setEnv('BROADCAST_CONNECTION', 'reverb');
    }

    /**
     * Without Reverb the connection goes back to "log" and app.js stops
     * importing Echo, or neither the app nor the build would work.
     */
    public function beforeRemove(Context $context): void
    {
        $context->setEnv('BROADCAST_CONNECTION', 'log');

        $path = $context->path('resources/js/app.js');

        if (is_file($path)) {
            $content = (string) file_get_contents($path);
            $clean = (string) preg_replace(self::ECHO, '', $content);

            if ($clean !== $content) {
                file_put_contents($path, $clean);
            }
        }
    }

    private function hasEcho(Context $context): bool
    {
        foreach (['resources/js/app.js', 'resources/js/bootstrap.js'] as $file) {
            $path = $context->path($file);

            if (is_file($path) && preg_match('/configureEcho|laravel-echo|\.\/echo/', (string) file_get_contents($path))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function writeKeys(string $path, array $credentials): void
    {
        if (! is_file($path)) {
            return;
        }

        $env = new Env($path);

        foreach ([
            ...$credentials,
            'REVERB_HOST' => 'localhost',
            'REVERB_PORT' => '8080',
            'REVERB_SCHEME' => 'http',
            'VITE_REVERB_APP_KEY' => '${REVERB_APP_KEY}',
            'VITE_REVERB_HOST' => '${REVERB_HOST}',
            'VITE_REVERB_PORT' => '${REVERB_PORT}',
            'VITE_REVERB_SCHEME' => '${REVERB_SCHEME}',
        ] as $key => $value) {
            // A value already set is kept; an empty one is filled.
            if (($env->get($key) ?? '') === '') {
                $env->set($key, $value);
            }
        }

        $env->save();
    }
}
