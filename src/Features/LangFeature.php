<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class LangFeature extends Feature
{
    public function configure(): void
    {
        $this->name('lang')
            ->description('Traducciones de Laravel Lang en el idioma del proyecto')
            ->always()
            ->requiresDev('laravel-lang/common', '^6.8')
            ->runsCommand('lang:add', ['{locale}']);
    }
}
