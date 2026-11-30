<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class AuthFeature extends Feature
{
    public function configure(): void
    {
        $this->name('auth')
            ->description('Login, registro y recuperación de contraseña con laravel/ui (solo vistas y controladores)')
            ->preselected()
            ->requires('laravel/ui', '^4.6')
            ->runsCommand('ui:auth');
    }
}
