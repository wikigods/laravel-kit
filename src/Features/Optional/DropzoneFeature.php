<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class DropzoneFeature extends Feature
{
    public function configure(): void
    {
        $this->name('dropzone')
            ->description('Subida de archivos arrastrando con Dropzone')
            ->requiresNpmDev('dropzone', '^6.3.5')
            ->appendsToFile('resources/js/bootstrap.js', "// Dropzone\nimport 'dropzone/dist/dropzone.css';");
    }
}
