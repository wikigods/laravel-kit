<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class BarcodeFeature extends Feature
{
    public function configure(): void
    {
        $this->name('barcode')
            ->description('Códigos de barras y QR con milon/barcode')
            ->requires('milon/barcode', '^13.6');
    }
}
