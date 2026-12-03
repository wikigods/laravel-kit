<?php

namespace Wikigods\LaravelKit;

use Closure;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Wikigods\LaravelKit\Support\Block;
use Wikigods\LaravelKit\Support\Composer;
use Wikigods\LaravelKit\Support\Manifest;
use Wikigods\LaravelKit\Support\Npm;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Pristine;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;
use Wikigods\LaravelKit\Support\ViteConfig;

/**
 * Removes installed features: first the code the kit added (traits,
 * middleware aliases, seeder calls, untouched stubs), then the packages
 * no other installed feature uses.
 */
class Uninstaller
{
    /** @var Closure(string, Result): void */
    private Closure $report;

    /**
     * @param  (Closure(string, Result): void)|null  $report
     */
    public function __construct(private readonly Context $context, ?Closure $report = null)
    {
        $this->report = $report ?? fn () => null;
    }

    /**
     * @param  array<int, Feature>  $features  the features to remove
     * @param  array<int, Feature>  $remaining  the installed features that stay
     * @return array<int, string> files that were kept because they were modified
     */
    public function remove(array $features, array $remaining): array
    {
        $kept = [];

        foreach ($features as $feature) {
            $feature->beforeRemove($this->context);
            $this->removeTraits($feature);
            $this->removeMiddleware($feature);
            $this->removeSeeders($feature);
            $this->removeBlocks($feature);
            $this->undoReplacements($feature);
            $this->removeFromVite($feature);
            $kept = [...$kept, ...$this->removeStubs($feature)];
        }

        $this->removePackages($features, $remaining);

        $manifest = new Manifest($this->context->basePath);

        foreach ($features as $feature) {
            $manifest->remove($feature->name);
            ($this->report)($feature->name, Result::Removed);
        }

        $manifest->save();

        return $kept;
    }

    private function removeBlocks(Feature $feature): void
    {
        foreach ($feature->appends as $file => $blocks) {
            foreach ($blocks as $block) {
                Block::remove($this->context->path($file), $block);
            }
        }
    }

    /**
     * The replacements go back: what the feature wrote becomes what was there.
     */
    private function undoReplacements(Feature $feature): void
    {
        foreach ($feature->replacements as $file => $replacements) {
            Block::replace($this->context->path($file), array_flip($replacements));
        }
    }

    private function removeFromVite(Feature $feature): void
    {
        $vite = new ViteConfig($this->context->path('vite.config.js'));

        if (! $vite->exists() || ($feature->viteInputs === [] && $feature->vitePlugins === [])) {
            return;
        }

        foreach ($feature->viteInputs as $input) {
            $vite->removeInput($input);
        }

        foreach ($feature->vitePlugins as ['import' => $import, 'plugin' => $plugin]) {
            $vite->removePlugin($import, $plugin);
        }

        $vite->save();
    }

    private function removeTraits(Feature $feature): void
    {
        foreach ($feature->modelTraits as ['model' => $model, 'trait' => $trait]) {
            $path = $this->context->path(str_replace('\\', '/', preg_replace('/^App\\\\/', 'app/', $model)).'.php');

            if (is_file($path)) {
                $file = new PhpFile($path);
                $file->removeTrait($trait);
                $file->save();
            }
        }
    }

    private function removeMiddleware(Feature $feature): void
    {
        $path = $this->context->path('bootstrap/app.php');

        if ($feature->middleware !== [] && is_file($path)) {
            $file = new PhpFile($path);
            $file->removeMiddlewareAliases($feature->middleware);
            $file->save();
        }
    }

    private function removeSeeders(Feature $feature): void
    {
        $path = $this->context->path('database/seeders/DatabaseSeeder.php');

        if ($feature->seeders === [] || ! is_file($path)) {
            return;
        }

        $file = new PhpFile($path);

        foreach ($feature->seeders as $seeder) {
            $file->removeStatement("\$this->call({$seeder}::class);");
        }

        $file->save();
    }

    /**
     * Deletes the files copied from the stubs that are still as the kit left
     * them. A file the developer changed is kept.
     *
     * @return array<int, string> relative paths that were kept
     */
    private function removeStubs(Feature $feature): array
    {
        if ($feature->stubs === null) {
            return [];
        }

        $folder = Stub::path("features/{$feature->stubs}");
        $kept = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            $relative = preg_replace('/\.stub$/', '', str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1)));
            $target = $this->context->path($relative);

            if (! is_file($target)) {
                continue;
            }

            if (Pristine::hash((string) file_get_contents($target)) === Pristine::hash(Stub::render($file->getPathname()))) {
                unlink($target);
            } else {
                $kept[] = $relative;
            }
        }

        return $kept;
    }

    /**
     * @param  array<int, Feature>  $features
     * @param  array<int, Feature>  $remaining
     */
    private function removePackages(array $features, array $remaining): void
    {
        $composer = new Composer($this->context->basePath);
        $npm = new Npm($this->context->basePath);
        $used = [];

        foreach ($remaining as $feature) {
            $used = [...$used, ...array_keys($feature->allPackages())];
        }

        $collect = function (string $property, callable $installed) use ($features, $used): array {
            $packages = [];

            foreach ($features as $feature) {
                $packages = [...$packages, ...array_keys($feature->{$property})];
            }

            return array_values(array_filter(array_unique($packages), fn (string $package) => ! in_array($package, $used, true) && $installed($package)));
        };

        $groups = [
            'composer remove' => [$collect('packages', $composer->installed(...)), fn ($packages) => $composer->removeCommand($packages)],
            'composer remove --dev' => [$collect('devPackages', $composer->installed(...)), fn ($packages) => $composer->removeCommand($packages, dev: true)],
            $npm->manager().' remove' => [
                array_values(array_unique([...$collect('npmPackages', $npm->installed(...)), ...$collect('npmDevPackages', $npm->installed(...))])),
                fn ($packages) => $npm->removeCommand($packages),
            ],
        ];

        foreach ($groups as $label => [$packages, $command]) {
            if ($packages === []) {
                continue;
            }

            // pnpm/npm go through Npm::run, which handles the build scripts of pnpm 11.
            str_starts_with($label, 'composer')
                ? $this->context->run($command($packages))
                : $npm->run($this->context, $command($packages));
            ($this->report)($label.': '.implode(', ', $packages), Result::Removed);
        }
    }
}
