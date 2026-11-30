<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Throwable;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Kit;
use Wikigods\LaravelKit\Setup\ConfigureFrontend;
use Wikigods\LaravelKit\Support\Composer;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Npm;
use Wikigods\LaravelKit\Support\Result;

class UpdateCommand extends Command
{
    protected $signature = 'kit:update
        {--latest : Sube también de versión mayor y reescribe la restricción}
        {--all : Todos los paquetes del proyecto, no solo los del kit}
        {--dry-run : Solo muestra los paquetes desactualizados}
        {--composer : Solo Composer}
        {--npm : Solo npm/pnpm}';

    protected $description = 'Actualiza los paquetes de Composer y npm de los features instalados';

    public function handle(): int
    {
        $basePath = $this->laravel->basePath();
        $manifest = new Manifest($basePath);
        $composer = new Composer($basePath);
        $npm = new Npm($basePath);
        $context = new Context(basePath: $basePath, locale: (string) config('app.locale', 'es'));

        [$composerPackages, $npmPackages] = $this->packages($manifest, $composer, $npm);

        $runComposer = ! $this->option('npm') || $this->option('composer');
        $runNpm = (! $this->option('composer') || $this->option('npm')) && is_file($context->path('package.json'));
        $all = (bool) $this->option('all');

        $this->components->info($this->option('dry-run') ? 'kit:update --dry-run' : 'kit:update');

        if (! $all && $composerPackages === [] && $npmPackages === []) {
            $this->components->info('No hay paquetes del kit instalados. Usa --all para actualizar todo el proyecto.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $runComposer && $this->show($composer->outdatedCommand($all ? [] : $composerPackages), $basePath, $all || $composerPackages !== []);
            $runNpm && $this->show($npm->outdatedCommand($all ? [] : $npmPackages), $basePath, $all || $npmPackages !== []);

            return self::SUCCESS;
        }

        $latest = (bool) $this->option('latest');

        // --all: every direct package of the project; otherwise only the ones of the kit.
        $composerTargets = $all ? $composer->directPackages() : $composerPackages;
        $npmTargets = $all ? [] : $npmPackages;

        try {
            if ($runComposer && $composerTargets !== []) {
                $context->run($composer->updateCommand($all && ! $latest ? [] : $composerTargets, $latest));
                $this->report('composer', $all ? 'todo el proyecto' : implode(', ', $composerTargets));
            }

            if ($runNpm && ($all || $npmTargets !== [])) {
                $npm->run($context, $npm->updateCommand($npmTargets, $latest));
                $this->report($npm->manager(), $all ? 'todo el proyecto' : implode(', ', $npmTargets));
            }
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->refreshManifest($manifest, $composer, $npm);

        $this->components->info($latest
            ? 'Listo. Con --latest puede haber cambios de versión mayor: revisa el changelog de cada paquete.'
            : 'Listo.');

        return self::SUCCESS;
    }

    private function report(string $tool, string $what): void
    {
        $this->components->twoColumnDetail("{$tool}: {$what}", Result::Updated->icon().' '.Result::Updated->value);
    }

    /**
     * Packages of the installed features (and of the frontend base) that are in
     * composer.json / package.json.
     *
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function packages(Manifest $manifest, Composer $composer, Npm $npm): array
    {
        $composerPackages = [];
        $npmPackages = $manifest->setupDone() ? array_keys(ConfigureFrontend::PACKAGES) : [];

        foreach ($this->installed($manifest) as $feature) {
            $composerPackages = [...$composerPackages, ...array_keys($feature->packages), ...array_keys($feature->devPackages)];
            $npmPackages = [...$npmPackages, ...array_keys($feature->npmPackages), ...array_keys($feature->npmDevPackages)];
        }

        return [
            array_values(array_filter(array_unique($composerPackages), $composer->installed(...))),
            array_values(array_filter(array_unique($npmPackages), $npm->installed(...))),
        ];
    }

    /**
     * @return array<int, Feature>
     */
    private function installed(Manifest $manifest): array
    {
        return array_values(array_filter(
            [...Kit::available(), ...Kit::optionalAvailable()],
            fn (Feature $feature) => $manifest->has($feature->name),
        ));
    }

    /**
     * kit.json keeps the constraints that ended up in composer.json and package.json.
     */
    private function refreshManifest(Manifest $manifest, Composer $composer, Npm $npm): void
    {
        foreach ($this->installed($manifest) as $feature) {
            $packages = [];

            foreach (array_keys($feature->packages + $feature->devPackages) as $package) {
                $packages[$package] = $composer->constraint($package) ?? $feature->allPackages()[$package];
            }

            foreach (array_keys($feature->npmPackages + $feature->npmDevPackages) as $package) {
                $packages[$package] = $npm->constraint($package) ?? $feature->allPackages()[$package];
            }

            $manifest->add($feature->name, $packages);
        }

        $manifest->save();
    }

    /**
     * "outdated" exits with an error code when something is outdated: its output is shown as it is.
     *
     * @param  array<int, string>  $command
     */
    private function show(array $command, string $basePath, bool $run): void
    {
        if (! $run) {
            return;
        }

        $this->components->twoColumnDetail(implode(' ', $command));
        $result = Process::path($basePath)->run($command);
        $output = trim($result->output()."\n".$result->errorOutput());

        $this->line($output !== '' ? $output : '  Todo al día.');
        $this->newLine();
    }
}
