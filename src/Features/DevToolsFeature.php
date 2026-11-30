<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class DevToolsFeature extends Feature
{
    public function configure(): void
    {
        $this->name('dev-tools')
            ->description('Debugbar y Laravel Boost')
            ->preselected()
            ->requiresDev('barryvdh/laravel-debugbar', '^4.4')
            ->requiresDev('laravel/boost', '^2.10')
            ->notes('dev-tools: ejecuta php artisan boost:install para elegir tu editor y agentes.');
    }
}
