<?php

namespace Wikigods\LaravelKit;

use Closure;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Wikigods\LaravelKit\Support\Block;
use Wikigods\LaravelKit\Support\Composer;
use Wikigods\LaravelKit\Support\Env;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Npm;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Support\ViteConfig;

/**
 * Installs a list of features: one composer require (prod and dev), one npm
 * add, then publishes, stubs and file changes of each feature in order.
 */
class Installer
{
    /** @var Closure(string, Result): void */
    private Closure $report;

    /**
     * @param  (Closure(string, Result): void)|null  $report  called once per step with its label and result
     */
    public function __construct(private readonly Context $context, ?Closure $report = null)
    {
        $this->report = $report ?? fn () => null;
    }

    /**
     * Adds the features they depend on, in an order where dependencies come first.
     *
     * @param  array<int, Feature>  $features
     * @param  array<int, Feature>  $available
     * @return array<int, Feature>
     */
    public static function resolve(array $features, array $available): array
    {
        $byName = [];

        foreach ($available as $feature) {
            $byName[$feature->name] = $feature;
        }

        $resolved = [];

        $visit = function (Feature $feature, array $path = []) use (&$visit, &$resolved, $byName): void {
            if (isset($resolved[$feature->name]) || in_array($feature->name, $path, true)) {
                return;
            }

            foreach ($feature->dependencies as $dependency) {
                if (isset($byName[$dependency])) {
                    $visit($byName[$dependency], [...$path, $feature->name]);
                }
            }

            $resolved[$feature->name] = $feature;
        };

        foreach ($features as $feature) {
            $visit($feature);
        }

        return array_values($resolved);
    }

    /**
     * @param  array<int, Feature>  $features
     * @return array<int, string> notes of the features, to show at the end
     */
    public function install(array $features): array
    {
        foreach ($features as $feature) {
            $feature->beforeInstall($this->context);
        }

        $this->requirePackages($features);

        $manifest = new Manifest($this->context->basePath);
        $notes = [];

        foreach ($features as $feature) {
            $wasInstalled = $manifest->has($feature->name);
            $changes = [
                $this->publish($feature),
                $this->replaceInFiles($feature),
                $this->copyStubs($feature),
                $this->appendBlocks($feature),
                $this->configureVite($feature),
                $this->addTraits($feature),
                $this->appendEnv($feature),
                $this->registerMiddleware($feature),
                $this->registerSeeders($feature),
                $this->runCommands($feature),
            ];

            $feature->afterInstall($this->context);
            $manifest->add($feature->name, $feature->allPackages());
            $notes = [...$notes, ...$feature->notes];

            ($this->report)($feature->name, $wasInstalled ? Result::fromChanges(...$changes) : Result::Installed);
        }

        $manifest->save();

        return array_values(array_unique($notes));
    }

    /**
     * @param  array<int, Feature>  $features
     */
    private function requirePackages(array $features): void
    {
        $composer = new Composer($this->context->basePath);
        $npm = new Npm($this->context->basePath);

        $groups = [
            'composer require' => [$composer->missing($this->merge($features, 'packages')), fn ($packages) => $composer->requireCommand($packages)],
            'composer require --dev' => [$composer->missing($this->merge($features, 'devPackages')), fn ($packages) => $composer->requireCommand($packages, dev: true)],
            $npm->manager().' (dependencies)' => [$npm->missing($this->merge($features, 'npmPackages')), fn ($packages) => $npm->addCommand($packages)],
            $npm->manager().' (devDependencies)' => [$npm->missing($this->merge($features, 'npmDevPackages')), fn ($packages) => $npm->addCommand($packages, dev: true)],
        ];

        foreach ($groups as $label => [$packages, $command]) {
            if ($packages === []) {
                continue;
            }

            // pnpm/npm go through Npm::run, which handles the build scripts of pnpm 11.
            str_starts_with($label, 'composer')
                ? $this->context->run($command($packages))
                : $npm->run($this->context, $command($packages));
            ($this->report)($label.': '.implode(', ', array_keys($packages)), Result::Installed);
        }
    }

    /**
     * @param  array<int, Feature>  $features
     * @return array<string, string>
     */
    private function merge(array $features, string $property): array
    {
        $packages = [];

        foreach ($features as $feature) {
            $packages = [...$packages, ...$feature->{$property}];
        }

        return $packages;
    }

    /**
     * vendor:publish never overwrites an existing file (no --force), so it is safe to repeat.
     */
    private function publish(Feature $feature): bool
    {
        foreach ($feature->publishTags as $tag) {
            $this->context->artisan(['vendor:publish', "--tag={$tag}", '--no-interaction']);
        }

        foreach ($feature->publishProviders as ['provider' => $provider, 'tag' => $tag]) {
            $this->context->artisan(array_filter(['vendor:publish', "--provider={$provider}", $tag ? "--tag={$tag}" : null, '--no-interaction']));
        }

        // vendor:publish does not tell whether it copied something.
        return false;
    }

    private function replaceInFiles(Feature $feature): bool
    {
        $changed = false;

        foreach ($feature->replacements as $file => $replacements) {
            $changed = Block::replace($this->context->path($file), $replacements) || $changed;
        }

        return $changed;
    }

    /**
     * Runs after copyStubs, so a block can go into a file the feature itself creates.
     */
    private function appendBlocks(Feature $feature): bool
    {
        $changed = false;

        foreach ($feature->appends as $file => $blocks) {
            foreach ($blocks as $block) {
                $changed = Block::append($this->context->path($file), $block) || $changed;
            }
        }

        return $changed;
    }

    private function configureVite(Feature $feature): bool
    {
        if ($feature->viteInputs === [] && $feature->vitePlugins === []) {
            return false;
        }

        $vite = new ViteConfig($this->context->path('vite.config.js'));

        if (! $vite->exists()) {
            return false;
        }

        $changed = false;

        foreach ($feature->viteInputs as $input) {
            $changed = $vite->addInput($input) || $changed;
        }

        foreach ($feature->vitePlugins as ['import' => $import, 'plugin' => $plugin]) {
            $changed = $vite->addPlugin($import, $plugin) || $changed;
        }

        $vite->save();

        return $changed;
    }

    /**
     * stubs/features/{folder}/ mirrors the project: app/Models/Role.php.stub → app/Models/Role.php.
     */
    private function copyStubs(Feature $feature): bool
    {
        if ($feature->stubs === null) {
            return false;
        }

        $folder = Stub::path("features/{$feature->stubs}");
        $changed = false;

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1));
            $target = $this->context->path(preg_replace('/\.stub$/', '', $relative));

            $changed = Stub::copy($file->getPathname(), $target, force: $this->context->force)->changed() || $changed;
        }

        return $changed;
    }

    private function addTraits(Feature $feature): bool
    {
        $changed = false;

        foreach ($feature->modelTraits as ['model' => $model, 'trait' => $trait]) {
            $path = $this->context->path(str_replace('\\', '/', preg_replace('/^App\\\\/', 'app/', $model)).'.php');

            if (! is_file($path)) {
                continue;
            }

            $file = new PhpFile($path);
            $changed = $file->addTrait($trait) || $changed;
            $file->save();
        }

        return $changed;
    }

    /**
     * Only keys that are missing: a value already set by the developer is kept.
     */
    private function appendEnv(Feature $feature): bool
    {
        $changed = false;

        foreach (['.env', '.env.example'] as $file) {
            $path = $this->context->path($file);

            if ($feature->env === [] || ! is_file($path)) {
                continue;
            }

            $env = new Env($path);

            foreach ($feature->env as $key => $value) {
                if (! $env->has($key)) {
                    $changed = $env->set($key, $value) || $changed;
                }
            }

            $env->save();
        }

        return $changed;
    }

    private function registerMiddleware(Feature $feature): bool
    {
        if ($feature->middleware === []) {
            return false;
        }

        $file = new PhpFile($this->context->path('bootstrap/app.php'));
        $changed = $file->addMiddlewareAliases($feature->middleware);
        $file->save();

        return $changed;
    }

    private function registerSeeders(Feature $feature): bool
    {
        $path = $this->context->path('database/seeders/DatabaseSeeder.php');

        if ($feature->seeders === [] || ! is_file($path)) {
            return false;
        }

        $file = new PhpFile($path);
        $changed = false;

        foreach ($feature->seeders as $seeder) {
            $changed = $file->addCallTo('run', "\$this->call({$seeder}::class);") || $changed;
        }

        $file->save();

        return $changed;
    }

    private function runCommands(Feature $feature): bool
    {
        foreach ($feature->commands as ['command' => $command, 'arguments' => $arguments]) {
            $arguments = array_map(fn (string $argument) => str_replace('{locale}', $this->context->locale, $argument), $arguments);

            $this->context->artisan([$command, ...$arguments, '--no-interaction']);
        }

        return false;
    }
}
