<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class BreadcrumbsFeature extends Feature
{
    public function configure(): void
    {
        $this->name('breadcrumbs')
            ->description('Migas de pan con diglactic/laravel-breadcrumbs')
            ->preselected()
            ->requires('diglactic/laravel-breadcrumbs', '^10.1')
            ->publishesTags('breadcrumbs-config')
            ->hasConfigOverrides('breadcrumbs.php', [
                "'view' => 'breadcrumbs::bootstrap5'," => "'view' => 'admin.partials._breadcrumbs',",
            ])
            ->hasStubs('breadcrumbs');
    }
}
