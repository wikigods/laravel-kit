<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Wikigods\LaravelKit\Commands\Concerns\InstallsFeatures;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Installer;
use Wikigods\LaravelKit\Kit;
use Wikigods\LaravelKit\Support\Manifest;

use function Laravel\Prompts\multiselect;

class InstallCommand extends Command
{
    use InstallsFeatures;

    protected $signature = 'kit:install
        {--all : Instala todos los features}
        {--only= : Solo estos features, separados por coma}
        {--except= : Todos menos estos, separados por coma}
        {--force : Reinstala los ya instalados y sobrescribe sus archivos}';

    protected $description = 'Instala y configura los paquetes (features) del proyecto';

    public function handle(): int
    {
        $available = Kit::available();
        $names = $this->names($available);

        foreach (['only', 'except'] as $option) {
            $unknown = array_diff($this->list($option), $names);

            if ($unknown !== []) {
                $this->components->error('Feature desconocido: '.implode(', ', $unknown).'. Disponibles: '.implode(', ', $names).'.');

                return self::FAILURE;
            }
        }

        if (! (new Manifest($this->laravel->basePath()))->setupDone()) {
            $this->components->warn('Todavía no se ejecutó kit:setup en este proyecto.');
        }

        $chosen = $this->choose($available);
        $features = Installer::resolve(
            array_values(array_filter($available, fn (Feature $feature) => $feature->always || in_array($feature->name, $chosen, true))),
            $available,
        );

        $this->components->info('kit:install');

        return $this->installFeatures($features);
    }

    /**
     * Names of the optional features to install, from the options or the menu.
     *
     * @param  array<int, Feature>  $available
     * @return array<int, string>
     */
    private function choose(array $available): array
    {
        $optional = array_values(array_filter($available, fn (Feature $feature) => ! $feature->always));
        $names = $this->names($optional);
        $preselected = $this->names(array_values(array_filter($optional, fn (Feature $feature) => $feature->preselected)));

        if ($this->option('only')) {
            return $this->list('only');
        }

        if ($this->option('except')) {
            return array_values(array_diff($names, $this->list('except')));
        }

        if ($this->option('all')) {
            return $names;
        }

        if (! $this->input->isInteractive()) {
            return $preselected;
        }

        $options = [];

        foreach ($optional as $feature) {
            $options[$feature->name] = "{$feature->name} — {$feature->description}";
        }

        return multiselect(
            label: '¿Qué features quieres instalar?',
            options: $options,
            default: $preselected,
            scroll: count($options),
            hint: 'core y lang se instalan siempre.',
        );
    }

    /**
     * @return array<int, string>
     */
    private function list(string $option): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->option($option)))));
    }
}
