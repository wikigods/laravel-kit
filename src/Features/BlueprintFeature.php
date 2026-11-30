<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class BlueprintFeature extends Feature
{
    public function configure(): void
    {
        $this->name('blueprint')
            ->description('Generar modelos, controladores y migraciones desde draft.yaml')
            ->preselected()
            ->requiresDev('laravel-shift/blueprint', '^2.13');
    }
}
