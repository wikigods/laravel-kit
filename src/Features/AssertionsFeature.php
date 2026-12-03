<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class AssertionsFeature extends Feature
{
    public function configure(): void
    {
        $this->name('assertions')
            ->description('Aserciones para rutas, modelos, relaciones y vistas con wikigods/laravel-assertions')
            ->preselected()
            ->requiresDev('wikigods/laravel-assertions', '^1.0')
            ->addsTrait('Tests\TestCase', 'Wikigods\LaravelAssertions\LaravelAssertions');
    }
}
