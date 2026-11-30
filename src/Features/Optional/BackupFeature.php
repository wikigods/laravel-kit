<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class BackupFeature extends Feature
{
    public function configure(): void
    {
        $this->name('backup')
            ->description('Copias de seguridad con spatie/laravel-backup')
            ->requires('spatie/laravel-backup', '^10.3')
            ->publishesTags('backup-config')
            ->notes('backup: programa backup:run y backup:clean en routes/console.php.');
    }
}
