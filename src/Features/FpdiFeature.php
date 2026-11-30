<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class FpdiFeature extends Feature
{
    public function configure(): void
    {
        $this->name('fpdi')
            ->description('Rellenar plantillas PDF existentes con FPDF y FPDI')
            ->requires('setasign/fpdf', '^1.9')
            ->requires('setasign/fpdi', '^2.6');
    }
}
