<?php

namespace Wikigods\LaravelKit;

use LogicException;

/**
 * A package or group of packages installed and configured as one unit.
 *
 * Each feature describes what it needs with the fluent methods inside
 * configure(); the commands read the public properties and do the work.
 */
abstract class Feature
{
    public string $name = '';

    public string $description = '';

    /** Always installed, it is not offered as a choice. */
    public bool $always = false;

    /** Checked by default in the kit:install menu. */
    public bool $preselected = false;

    /** @var array<string, string> package => version */
    public array $packages = [];

    /** @var array<string, string> package => version */
    public array $devPackages = [];

    /** @var array<string, string> package => version */
    public array $npmPackages = [];

    /** @var array<string, string> package => version */
    public array $npmDevPackages = [];

    /** @var array<int, string> names of other features */
    public array $dependencies = [];

    /** @var array<int, string> */
    public array $publishTags = [];

    /** @var array<int, array{provider: class-string, tag: ?string}> */
    public array $publishProviders = [];

    /** @var array<string, array<string, string>> project file => [search => replace] */
    public array $replacements = [];

    /** @var array<string, array<int, string>> project file => blocks appended once */
    public array $appends = [];

    /** @var array<int, string> entries added to laravel({ input: [...] }) */
    public array $viteInputs = [];

    /** @var array<int, array{import: string, plugin: string}> */
    public array $vitePlugins = [];

    /** Folder inside stubs/features with the files to copy. */
    public ?string $stubs = null;

    /** @var array<int, array{class: string, trait: string}> */
    public array $traits = [];

    /** @var array<string, string> key => value */
    public array $env = [];

    /** @var array<string, class-string> alias => middleware */
    public array $middleware = [];

    /** @var array<int, string> */
    public array $seeders = [];

    /** @var array<int, array{command: string, arguments: array<int, string>}> */
    public array $commands = [];

    /** @var array<int, string> lines shown at the end (what is left to do by hand) */
    public array $notes = [];

    public function __construct()
    {
        $this->configure();

        if ($this->name === '') {
            throw new LogicException(static::class.' must call name() in configure().');
        }
    }

    abstract public function configure(): void;

    /**
     * Runs before the packages are required.
     */
    public function beforeInstall(Context $context): void
    {
        //
    }

    /**
     * Runs after everything else of the feature is done.
     */
    public function afterInstall(Context $context): void
    {
        //
    }

    /**
     * Runs in kit:remove before the packages are uninstalled.
     */
    public function beforeRemove(Context $context): void
    {
        //
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function always(): static
    {
        $this->always = true;

        return $this;
    }

    public function preselected(): static
    {
        $this->preselected = true;

        return $this;
    }

    public function requires(string $package, string $version): static
    {
        $this->packages[$package] = $this->constraint($package, $version);

        return $this;
    }

    public function requiresDev(string $package, string $version): static
    {
        $this->devPackages[$package] = $this->constraint($package, $version);

        return $this;
    }

    public function requiresNpm(string $package, string $version): static
    {
        $this->npmPackages[$package] = $this->constraint($package, $version);

        return $this;
    }

    public function requiresNpmDev(string $package, string $version): static
    {
        $this->npmDevPackages[$package] = $this->constraint($package, $version);

        return $this;
    }

    public function dependsOn(string ...$features): static
    {
        $this->dependencies = $this->merge($this->dependencies, $features);

        return $this;
    }

    public function publishesTags(string ...$tags): static
    {
        $this->publishTags = $this->merge($this->publishTags, $tags);

        return $this;
    }

    /**
     * vendor:publish --provider=... (and --tag=... when given).
     *
     * @param  class-string  $provider
     */
    public function publishesProvider(string $provider, ?string $tag = null): static
    {
        $entry = ['provider' => $provider, 'tag' => $tag];

        if (! in_array($entry, $this->publishProviders, true)) {
            $this->publishProviders[] = $entry;
        }

        return $this;
    }

    /**
     * Literal replacements in a published config file. Literal and not by
     * key because keys like 'AutoFormat.AutoParagraph' contain dots.
     *
     * @param  array<string, string>  $replacements  search => replace
     */
    public function hasConfigOverrides(string $file, array $replacements): static
    {
        return $this->replacesInFile("config/{$file}", $replacements);
    }

    /**
     * Literal replacements in any file of the project. kit:remove undoes them.
     *
     * @param  array<string, string>  $replacements  search => replace
     */
    public function replacesInFile(string $file, array $replacements): static
    {
        $this->replacements[$file] = [...$this->replacements[$file] ?? [], ...$replacements];

        return $this;
    }

    /**
     * A block appended once at the end of a file (imports in resources/js/bootstrap.js...).
     */
    public function appendsToFile(string $file, string $block): static
    {
        if (! in_array($block, $this->appends[$file] ?? [], true)) {
            $this->appends[$file][] = $block;
        }

        return $this;
    }

    public function addsViteInput(string ...$inputs): static
    {
        $this->viteInputs = $this->merge($this->viteInputs, $inputs);

        return $this;
    }

    /**
     * A plugin in vite.config.js: its import line and the call, indented with
     * 8 spaces and without the final comma.
     */
    public function addsVitePlugin(string $import, string $plugin): static
    {
        $this->vitePlugins[] = ['import' => $import, 'plugin' => $plugin];

        return $this;
    }

    public function hasStubs(string $folder): static
    {
        $this->stubs = $folder;

        return $this;
    }

    /**
     * A trait (and its import) in a class of app/ or tests/.
     */
    public function addsTrait(string $class, string $trait): static
    {
        $entry = ['class' => $class, 'trait' => $trait];

        if (! in_array($entry, $this->traits, true)) {
            $this->traits[] = $entry;
        }

        return $this;
    }

    public function addsTraitToModel(string $model, string $trait): static
    {
        return $this->addsTrait($model, $trait);
    }

    /**
     * @param  array<string, string>  $values
     */
    public function appendsToEnv(array $values): static
    {
        $this->env = [...$this->env, ...$values];

        return $this;
    }

    /**
     * @param  array<string, class-string>  $aliases
     */
    public function registersMiddleware(array $aliases): static
    {
        $this->middleware = [...$this->middleware, ...$aliases];

        return $this;
    }

    public function hasSeeder(string ...$seeders): static
    {
        $this->seeders = $this->merge($this->seeders, $seeders);

        return $this;
    }

    /**
     * An artisan command run at the end of the installation. "{locale}" in an
     * argument is replaced by the locale of the project.
     *
     * @param  array<int, string>  $arguments
     */
    public function runsCommand(string $command, array $arguments = []): static
    {
        $this->commands[] = ['command' => $command, 'arguments' => $arguments];

        return $this;
    }

    /**
     * Something left to do by hand, shown when the installation ends.
     */
    public function notes(string ...$lines): static
    {
        $this->notes = $this->merge($this->notes, $lines);

        return $this;
    }

    /**
     * Every package of the feature, for kit.json.
     *
     * @return array<string, string>
     */
    public function allPackages(): array
    {
        return [...$this->packages, ...$this->devPackages, ...$this->npmPackages, ...$this->npmDevPackages];
    }

    /**
     * Rule 3 of the kit: every version is constrained, never "*".
     */
    private function constraint(string $package, string $version): string
    {
        $version = trim($version);

        if ($version === '' || $version === '*') {
            throw new LogicException("The version of {$package} must be constrained (e.g. ^1.0), not \"{$version}\".");
        }

        return $version;
    }

    /**
     * @param  array<int, string>  $current
     * @param  array<int, string>  $new
     * @return array<int, string>
     */
    private function merge(array $current, array $new): array
    {
        return array_values(array_unique([...$current, ...$new]));
    }
}
