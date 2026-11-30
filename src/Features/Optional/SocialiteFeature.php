<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Feature;

class SocialiteFeature extends Feature
{
    public function configure(): void
    {
        $this->name('socialite')
            ->description('Login con GitHub, Google y otros con laravel/socialite')
            ->requires('laravel/socialite', '^5.29')
            ->appendsToEnv([
                'GITHUB_CLIENT_ID' => '',
                'GITHUB_CLIENT_SECRET' => '',
                'GITHUB_REDIRECT_URI' => '${APP_URL}/auth/github/callback',
            ])
            ->notes('socialite: agrega en config/services.php los proveedores que uses además de GitHub.');
    }

    /**
     * Adds the "github" provider at the end of config/services.php, once.
     */
    public function afterInstall(Context $context): void
    {
        $path = $context->path('config/services.php');

        if (! is_file($path)) {
            return;
        }

        $content = (string) file_get_contents($path);

        if (str_contains($content, "'github' =>")) {
            return;
        }

        $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
        $provider = implode($eol, [
            "    'github' => [",
            "        'client_id' => env('GITHUB_CLIENT_ID'),",
            "        'client_secret' => env('GITHUB_CLIENT_SECRET'),",
            "        'redirect' => env('GITHUB_REDIRECT_URI'),",
            '    ],',
            '',
            '];',
        ]);

        $position = strrpos($content, '];');

        if ($position !== false) {
            file_put_contents($path, substr($content, 0, $position).$provider.substr($content, $position + 2));
        }
    }
}
