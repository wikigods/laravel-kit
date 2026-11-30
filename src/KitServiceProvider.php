<?php

namespace Wikigods\LaravelKit;

use Illuminate\Support\ServiceProvider;

class KitServiceProvider extends ServiceProvider
{
    /**
     * The kit only works from the console: nothing is loaded on web requests.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands(Kit::commands());
    }
}
