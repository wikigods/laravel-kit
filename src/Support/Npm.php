<?php

namespace Wikigods\LaravelKit\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Factory;

/**
 * Adds npm packages with the project's package manager (pnpm or npm).
 */
class Npm
{
    public function __construct(
        private readonly string $basePath,
        private readonly Factory $process = new Factory,
    ) {}

    /**
     * pnpm when the project has its lockfile, npm otherwise.
     */
    public function manager(): string
    {
        return is_file($this->basePath.DIRECTORY_SEPARATOR.'pnpm-lock.yaml') ? 'pnpm' : 'npm';
    }

    public function installed(string $package): bool
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.'package.json';
        $json = is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];

        return isset($json['dependencies'][$package]) || isset($json['devDependencies'][$package]);
    }

    /**
     * @param  array<string, string>  $packages  package => version
     * @return array<string, string>
     */
    public function missing(array $packages): array
    {
        return array_filter(
            $packages,
            fn (string $version, string $package) => ! $this->installed($package),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @param  array<string, string>  $packages  package => version
     * @return array<int, string>
     */
    public function addCommand(array $packages, bool $dev = false): array
    {
        $manager = $this->manager();
        $command = $manager === 'pnpm' ? ['pnpm', 'add'] : ['npm', 'install'];

        if ($dev) {
            $command[] = $manager === 'pnpm' ? '-D' : '--save-dev';
        }

        foreach ($packages as $package => $version) {
            $command[] = "{$package}@{$version}";
        }

        return $command;
    }

    /**
     * @param  array<int, string>  $packages
     * @return array<int, string>
     */
    public function removeCommand(array $packages): array
    {
        return [...($this->manager() === 'pnpm' ? ['pnpm', 'remove'] : ['npm', 'uninstall']), ...$packages];
    }

    /**
     * @param  array<string, string>  $packages  package => version
     * @param  callable(string, string)|null  $output
     */
    public function add(array $packages, bool $dev = false, ?callable $output = null): ?ProcessResult
    {
        $packages = $this->missing($packages);

        if ($packages === []) {
            return null;
        }

        return $this->process
            ->path($this->basePath)
            ->forever()
            ->run($this->addCommand($packages, $dev), $output);
    }
}
