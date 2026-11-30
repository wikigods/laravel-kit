<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class ExcelFeature extends Feature
{
    public function configure(): void
    {
        $this->name('excel')
            ->description('Importar y exportar Excel con maatwebsite/excel')
            ->preselected()
            ->requires('maatwebsite/excel', '^4.0')
            ->publishesProvider('Maatwebsite\Excel\ExcelServiceProvider', 'config');
    }
}
