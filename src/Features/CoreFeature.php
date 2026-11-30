<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class CoreFeature extends Feature
{
    public function configure(): void
    {
        $this->name('core')
            ->description('Purifier e Intervention Image, en todos los proyectos')
            ->always()
            ->requires('mews/purifier', '^3.4')
            ->requires('intervention/image', '^4.4')
            ->publishesProvider('Mews\Purifier\PurifierServiceProvider')
            ->hasConfigOverrides('purifier.php', [
                "'AutoFormat.AutoParagraph' => true," => "'AutoFormat.AutoParagraph' => false,",
                "'AutoFormat.RemoveEmpty'   => true," => "'AutoFormat.RemoveEmpty'   => false,",
            ]);
    }
}
