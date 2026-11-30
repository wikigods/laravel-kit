<?php

namespace Wikigods\LaravelKit\Commands\Concerns;

use Throwable;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Installer;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Result;

/**
 * What kit:install and kit:add share: skip what is installed, run the
 * installer and show its notes.
 */
trait InstallsFeatures
{
    /**
     * @param  array<int, Feature>  $features
     */
    protected function installFeatures(array $features): int
    {
        $manifest = new Manifest($this->laravel->basePath());
        $pending = [];

        foreach ($features as $feature) {
            if ($manifest->has($feature->name) && ! $this->option('force')) {
                $this->components->twoColumnDetail($feature->name, Result::Skipped->icon().' ya instalado');

                continue;
            }

            $pending[] = $feature;
        }

        if ($pending === []) {
            $this->components->info('No hay nada nuevo que instalar.');

            return self::SUCCESS;
        }

        $context = new Context(
            basePath: $this->laravel->basePath(),
            locale: (string) config('app.locale', 'es'),
            force: (bool) $this->option('force'),
        );

        $installer = new Installer($context, function (string $label, Result $result) {
            $this->components->twoColumnDetail($label, "{$result->icon()} {$result->value}");
        });

        try {
            $notes = $installer->install($pending);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();

        if ($notes !== []) {
            $this->components->bulletList($notes);
        }

        $this->components->info('Listo. Siguiente: php artisan migrate');

        return self::SUCCESS;
    }

    /**
     * @param  array<int, Feature>  $features
     * @return array<int, string>
     */
    protected function names(array $features): array
    {
        return array_map(fn (Feature $feature) => $feature->name, $features);
    }
}
