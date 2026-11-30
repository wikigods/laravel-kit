<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Wikigods\LaravelKit\Commands\Concerns\InstallsFeatures;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Installer;
use Wikigods\LaravelKit\Kit;

use function Laravel\Prompts\multiselect;

class AddCommand extends Command
{
    use InstallsFeatures;

    protected $signature = 'kit:add
        {features?* : Features opcionales a instalar (ban, captcha, sitemap...)}
        {--force : Reinstala los ya instalados y sobrescribe sus archivos}';

    protected $description = 'Instala features opcionales por nombre';

    public function handle(): int
    {
        $optional = Kit::optionalAvailable();
        $names = $this->names($optional);
        $requested = array_values(array_unique((array) $this->argument('features')));

        if ($requested === []) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Indica los features a instalar: '.implode(', ', $names).'.');

                return self::FAILURE;
            }

            $requested = $this->choose($optional);
        }

        $unknown = array_diff($requested, $names);

        if ($unknown !== []) {
            $regular = array_intersect($unknown, $this->names(Kit::available()));
            $hint = $regular !== [] ? ' ('.implode(', ', $regular).' se instala con kit:install)' : '';

            $this->components->error('Feature opcional desconocido: '.implode(', ', $unknown).$hint.'. Disponibles: '.implode(', ', $names).'.');

            return self::FAILURE;
        }

        $features = Installer::resolve(
            array_values(array_filter($optional, fn (Feature $feature) => in_array($feature->name, $requested, true))),
            [...Kit::available(), ...$optional],
        );

        $this->components->info('kit:add');

        return $this->installFeatures($features);
    }

    /**
     * @param  array<int, Feature>  $optional
     * @return array<int, string>
     */
    private function choose(array $optional): array
    {
        $options = [];

        foreach ($optional as $feature) {
            $options[$feature->name] = "{$feature->name} — {$feature->description}";
        }

        return multiselect(
            label: '¿Qué features opcionales quieres instalar?',
            options: $options,
            scroll: count($options),
            required: true,
        );
    }
}
