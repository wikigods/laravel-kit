<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class EditorFeature extends Feature
{
    public function configure(): void
    {
        $this->name('editor')
            ->description('Editor de texto enriquecido con CKEditor 5')
            ->requiresNpmDev('ckeditor5', '^48.4.0');
    }
}
