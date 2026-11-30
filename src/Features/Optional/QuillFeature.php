<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class QuillFeature extends Feature
{
    public function configure(): void
    {
        $this->name('quill')
            ->description('Editor de texto ligero con Quill')
            ->requiresNpmDev('quill', '^2.0.3');
    }
}
