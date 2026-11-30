<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class SitemapFeature extends Feature
{
    public function configure(): void
    {
        $this->name('sitemap')
            ->description('Sitemaps con spatie/laravel-sitemap')
            ->requires('spatie/laravel-sitemap', '^8.0')
            ->publishesTags('sitemap-config');
    }
}
