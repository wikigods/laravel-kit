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
            ->dependsOn('admin')
            ->requires('yajra/laravel-datatables-oracle', '^13.3')
            ->publishesTags('datatables')
            ->requiresNpmDev('datatables.net', '^3.1.4')
            ->requiresNpmDev('datatables.net-bs5', '^3.1.4')
            ->requiresNpmDev('datatables.net-responsive', '^4.1.1')
            ->requiresNpmDev('datatables.net-responsive-bs5', '^4.1.1')
            ->appendsToFile('resources/js/bootstrap.js', self::SCRIPTS);
    }

    /** It goes after the block of admin, which defines $. */
    private const string SCRIPTS = <<<'JS'
        // DataTables
        import DataTable from 'datatables.net-bs5';
        import 'datatables.net-responsive-bs5';
        import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css';
        import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css';

        $.fn.DataTable = DataTable;
        window.DataTable = DataTable;

        // Texts in the language of the user: define window.dataTableLanguage in the layout.
        $.extend(true, DataTable.defaults, { language: window.dataTableLanguage ?? {} });
        JS;
}
