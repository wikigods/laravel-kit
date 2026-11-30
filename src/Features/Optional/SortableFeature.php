<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class SortableFeature extends Feature
{
    public function configure(): void
    {
        $this->name('sortable')
            ->description('Ordenar listas arrastrando con SortableJS')
            ->requiresNpmDev('sortablejs', '^1.15.7');
    }
}
