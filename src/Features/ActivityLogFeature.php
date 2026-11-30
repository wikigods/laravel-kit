<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class ActivityLogFeature extends Feature
{
    public function configure(): void
    {
        $this->name('activity-log')
            ->description('Historial de cambios con spatie/laravel-activitylog')
            ->preselected()
            ->requires('spatie/laravel-activitylog', '^4.12')
            ->publishesTags('activitylog-config', 'activitylog-migrations')
            ->notes('activity-log: agrega el trait LogsActivity a los modelos que quieras registrar.');
    }
}
