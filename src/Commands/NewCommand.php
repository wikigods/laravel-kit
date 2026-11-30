<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;

class NewCommand extends Command
{
    protected $signature = 'kit:new
        {--locale=es : Idioma por defecto (es, en, pt...)}
        {--faker-locale= : Idioma de Faker}
        {--name= : APP_NAME}
        {--all : Instala todos los features}
        {--only= : Solo estos features, separados por coma}
        {--except= : Todos menos estos, separados por coma}
        {--force : Sobrescribe archivos y reinstala features}';

    protected $description = 'Atajo de kit:setup + kit:install';

    public function handle(): int
    {
        $setup = $this->call('kit:setup', array_filter([
            '--locale' => $this->option('locale'),
            '--faker-locale' => $this->option('faker-locale'),
            '--name' => $this->option('name'),
            '--force' => $this->option('force'),
        ]));

        if ($setup !== self::SUCCESS) {
            return $setup;
        }

        // kit:setup changed config/app.php, but this process still has the old
        // value loaded: kit:install needs the new one for lang:add.
        config(['app.locale' => $this->option('locale')]);

        $this->newLine();

        return $this->call('kit:install', array_filter([
            '--all' => $this->option('all'),
            '--only' => $this->option('only'),
            '--except' => $this->option('except'),
            '--force' => $this->option('force'),
            '--no-interaction' => ! $this->input->isInteractive(),
        ]));
    }
}
