<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class MapsFeature extends Feature
{
    public function configure(): void
    {
        $this->name('maps')
            ->description('Google Maps con @googlemaps/js-api-loader')
            ->requiresNpmDev('@googlemaps/js-api-loader', '^2.1.3')
            ->appendsToEnv(['VITE_GOOGLE_MAPS_KEY' => '']);
    }
}
