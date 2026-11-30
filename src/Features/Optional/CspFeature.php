<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class CspFeature extends Feature
{
    public function configure(): void
    {
        $this->name('csp')
            ->description('Content Security Policy con spatie/laravel-csp')
            ->requires('spatie/laravel-csp', '^3.26')
            ->publishesTags('csp-config');
    }
}
