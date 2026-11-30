<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class FeedFeature extends Feature
{
    public function configure(): void
    {
        $this->name('feed')
            ->description('Feeds RSS con spatie/laravel-feed')
            ->requires('spatie/laravel-feed', '^4.5')
            ->publishesTags('feed-config');
    }
}
