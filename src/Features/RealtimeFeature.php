<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class RealtimeFeature extends Feature
{
    public function configure(): void
    {
        $this->name('realtime')
            ->description('WebSockets con Laravel Reverb y Echo')
            ->preselected()
            ->requires('laravel/reverb', '^1.0')
            ->requiresNpmDev('laravel-echo', '^2.6.3')
            ->requiresNpmDev('pusher-js', '^8.6.0')
            ->requiresNpmDev('@laravel/echo-vue', '^2.6.3')
            ->runsCommand('install:broadcasting', ['--reverb', '--without-node']);
    }
}
