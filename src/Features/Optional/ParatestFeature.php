<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class ParatestFeature extends Feature
{
    public function configure(): void
    {
        $this->name('paratest')
            ->description('Tests en paralelo con php artisan test --parallel')
            ->requiresDev('brianium/paratest', '^7.20');
    }
}
