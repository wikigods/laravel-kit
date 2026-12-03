<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

/**
 * Optional on purpose: it opens /install, which writes .env and runs the
 * migrations until the application is installed.
 */
class InstallerFeature extends Feature
{
    public function configure(): void
    {
        $this->name('installer')
            ->description('Instalador web en /install con wikigods/laravel-installer')
            ->requires('wikigods/laravel-installer', '^1.0')
            ->publishesTags('installer-config')
            ->appendsToEnv([
                'INSTALLER_TOKEN' => '',
                'INSTALLER_UPDATER_ENABLED' => 'false',
            ])
            // The mark of each installation: in git, a new deployment would count as installed.
            ->appendsToFile('.gitignore', '/storage/installed')
            ->notes('installer: en un servidor público define INSTALLER_TOKEN en el .env y abre /install?token=...');
    }
}
