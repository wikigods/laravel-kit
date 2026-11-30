<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

/**
 * Public site apart from the panel, like platform: resources/sass/site.scss
 * and resources/js/site.js with Bootstrap compiled from Sass and Vue.
 */
class FrontendFeature extends Feature
{
    public function configure(): void
    {
        $this->name('frontend')
            ->description('Sitio público aparte del panel: site.scss y site.js con Bootstrap y Vue')
            ->hasStubs('frontend')
            ->addsViteInput('resources/sass/site.scss', 'resources/js/site.js')
            ->notes("frontend: en el layout del sitio usa @vite(['resources/sass/site.scss', 'resources/js/site.js']).");
    }
}
