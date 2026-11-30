<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class AiFeature extends Feature
{
    public function configure(): void
    {
        $this->name('ai')
            ->description('Laravel AI SDK')
            ->requires('laravel/ai', '^1.4');
    }
}
