<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class PdfFeature extends Feature
{
    public function configure(): void
    {
        $this->name('pdf')
            ->description('PDF desde vistas Blade con barryvdh/laravel-dompdf')
            ->preselected()
            ->requires('barryvdh/laravel-dompdf', '^3.1')
            ->publishesProvider('Barryvdh\DomPDF\ServiceProvider');
    }
}
