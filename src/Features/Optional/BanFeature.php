<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

class BanFeature extends Feature
{
    public function configure(): void
    {
        $this->name('ban')
            ->description('Banear usuarios e IPs con mchev/banhammer')
            ->requires('mchev/banhammer', '^2.5')
            ->publishesProvider('Mchev\Banhammer\BanhammerServiceProvider', 'config')
            ->publishesProvider('Mchev\Banhammer\BanhammerServiceProvider', 'migrations')
            ->notes('ban: agrega el trait Bannable a los modelos que se puedan banear.');
    }
}
