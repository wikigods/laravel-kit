<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class TestingFeature extends Feature
{
    public function configure(): void
    {
        $this->name('testing')
            ->description('Pruebas de navegador con Laravel Dusk')
            ->preselected()
            ->requiresDev('laravel/dusk', '^8.7')
            ->runsCommand('dusk:install');
    }
}
