<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Throwable;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Kit;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Uninstaller;

use function Laravel\Prompts\confirm;

class RemoveCommand extends Command
{
    protected $signature = 'kit:remove
        {features* : Features a quitar}
        {--force : No pide confirmación}';

    protected $description = 'Quita features instalados: sus paquetes y el código que agregó el kit';

    public function handle(): int
    {
        $all = [...Kit::available(), ...Kit::optionalAvailable()];
        $byName = [];

        foreach ($all as $feature) {
            $byName[$feature->name] = $feature;
        }

        $requested = array_values(array_unique((array) $this->argument('features')));
        $unknown = array_diff($requested, array_keys($byName));

        if ($unknown !== []) {
            $this->components->error('Feature desconocido: '.implode(', ', $unknown).'.');

            return self::FAILURE;
        }

        $always = array_filter($requested, fn (string $name) => $byName[$name]->always);

        if ($always !== []) {
            $this->components->error(implode(', ', $always).' no se puede quitar: el kit lo instala siempre.');

            return self::FAILURE;
        }

        $manifest = new Manifest($this->laravel->basePath());
        $features = [];

        foreach ($requested as $name) {
            if ($manifest->has($name)) {
                $features[] = $byName[$name];
            } else {
                $this->components->twoColumnDetail($name, Result::Skipped->icon().' no está instalado');
            }
        }

        if ($features === []) {
            return self::SUCCESS;
        }

        $removing = array_map(fn (Feature $feature) => $feature->name, $features);
        $remaining = array_values(array_filter(
            array_map(fn (string $name) => $byName[$name] ?? null, array_keys($manifest->features())),
            fn (?Feature $feature) => $feature && ! in_array($feature->name, $removing, true),
        ));

        foreach ($remaining as $feature) {
            $needs = array_intersect($feature->dependencies, $removing);

            if ($needs !== []) {
                $this->components->error("{$feature->name} depende de ".implode(', ', $needs).'. Quítalo también o déjalo instalado.');

                return self::FAILURE;
            }
        }

        if (! $this->option('force')) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Quitar features desinstala paquetes. Usa --force para confirmarlo sin preguntar.');

                return self::FAILURE;
            }

            if (! confirm('Se quitarán '.implode(', ', $removing).' y sus paquetes. ¿Continuar?', default: false)) {
                return self::FAILURE;
            }
        }

        $this->components->info('kit:remove');

        $context = new Context(basePath: $this->laravel->basePath(), locale: (string) config('app.locale', 'es'));
        $uninstaller = new Uninstaller($context, function (string $label, Result $result) {
            $this->components->twoColumnDetail($label, "{$result->icon()} {$result->value}");
        });

        try {
            $kept = $uninstaller->remove($features, $remaining);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();

        $notes = array_map(fn (string $file) => "{$file} se dejó porque lo modificaste.", $kept);
        $notes[] = 'Se dejan los archivos de config/, las migraciones publicadas y lo que generaron sus comandos. Si ya migraste, crea una migración para borrar sus tablas.';

        $this->components->bulletList($notes);

        return self::SUCCESS;
    }
}
