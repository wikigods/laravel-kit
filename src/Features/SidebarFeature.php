<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class SidebarFeature extends Feature
{
    public function configure(): void
    {
        $this->name('sidebar')
            ->description('Menú lateral del panel con wikigods/laravel-sidebar')
            ->preselected()
            ->dependsOn('admin')
            ->requires('wikigods/laravel-sidebar', '^1.0')
            ->hasStubs('sidebar')
            // Without --force it keeps the class and the config that already exist.
            ->runsCommand('sidebar:install', ['--template=AdminLV', '--permissions=spatie'])
            ->notes(
                "sidebar: agrega el middleware a las rutas del panel: Route::middleware(['auth', 'sidebar']).",
                'sidebar: define el menú en app/Sidebars/AdminSidebar.php.',
            );
    }
}
