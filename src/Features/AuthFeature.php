<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class AuthFeature extends Feature
{
    public function configure(): void
    {
        $this->name('auth')
            ->description('Login, registro y recuperación de contraseña con laravel/ui')
            ->preselected()
            ->requires('laravel/ui', '^4.6')
            // ui bootstrap also adds these: declared so kit:remove admin does not take them away.
            ->requiresNpm('bootstrap', '^5.3.8')
            ->requiresNpm('@popperjs/core', '^2.11.8')
            ->requiresNpmDev('sass', '^1.106.1')
            ->runsCommand('ui', ['bootstrap', '--auth']);
    }
}
