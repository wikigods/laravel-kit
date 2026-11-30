<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class DataTablesFeature extends Feature
{
    public function configure(): void
    {
        $this->name('data-tables')
            ->description('Tablas del lado del servidor con yajra/laravel-datatables')
            ->preselected()
            ->requires('yajra/laravel-datatables-oracle', '^13.3')
            ->publishesTags('datatables')
            ->requiresNpm('datatables.net', '^3.1.4')
            ->requiresNpm('datatables.net-bs5', '^3.1.4')
            ->requiresNpm('datatables.net-responsive', '^4.1.1')
            ->requiresNpm('datatables.net-responsive-bs5', '^4.1.1');
    }
}
