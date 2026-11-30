<?php

namespace Wikigods\LaravelKit\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Factory;
use RuntimeException;
use Wikigods\LaravelKit\Context;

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
     * Runs a pnpm/npm command. pnpm 11 fails when a package has build scripts
     * nobody approved (esbuild, @parcel/watcher, admin-lv): like in the projects,
     * they are added to allowBuilds in pnpm-workspace.yaml as false and the
     * command runs again.
     *
     * @param  array<int, string>  $command
     */
    public function run(Context $context, array $command): void
    {
        try {
            $context->run($command);
        } catch (RuntimeException $exception) {
            $ignored = $this->ignoredBuilds($exception->getMessage());

            if ($ignored === [] || ! $this->denyBuilds($ignored)) {
                throw $exception;
            }

            $context->run($command);
        }

        $this->settleBuilds();
    }

    /**
     * pnpm writes "set this to true or false" in allowBuilds and keeps failing
     * on every command (even "pnpm run build") until it is answered: false.
     */
    public function settleBuilds(): bool
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.'pnpm-workspace.yaml';

        if (! is_file($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $content = (string) preg_replace('/^(\s+[^:\n]+:)[ \t]*set this to true or false[ \t]*$/m', '$1 false', $original);

        if ($content === $original) {
            return false;
        }

        file_put_contents($path, $content);

        return true;
    }

    /**
     * @return array<int, string> package names from "Ignored build scripts: esbuild@0.28.2, ..."
     */
    public function ignoredBuilds(string $output): array
    {
        if (! preg_match('/Ignored build scripts:\s*(.+?)(?:\.\s|\s+Run\s|$)/s', $output, $match)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (string $package) => (string) preg_replace('/(?<=.)@[^@]*$/', '', trim($package)),
            explode(',', $match[1]),
        )));
    }

    /**
     * Sets the packages as "false" in allowBuilds of pnpm-workspace.yaml.
     *
     * @param  array<int, string>  $packages
     */
    public function denyBuilds(array $packages): bool
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.'pnpm-workspace.yaml';
        $content = is_file($path) ? str_replace("\r\n", "\n", (string) file_get_contents($path)) : '';
        $original = $content;

        if (! preg_match('/^allowBuilds:\s*$/m', $content)) {
            $content = rtrim($content).($content === '' ? '' : "\n")."allowBuilds:\n";
        }

        foreach ($packages as $package) {
            $key = preg_quote($package, '/');
            $line = '  '.(str_starts_with($package, '@') ? "'{$package}'" : $package).': false';

            if (preg_match("/^(  ['\"]?{$key}['\"]?:)[ \\t]*(.*)$/m", $content, $existing)) {
                // A placeholder written by pnpm ("set this to true or false") becomes false; a decision stays.
                if (! in_array(trim($existing[2]), ['true', 'false'], true)) {
                    $content = (string) preg_replace("/^(  ['\"]?{$key}['\"]?:).*$/m", '$1 false', $content, 1);
                }

                continue;
            }

            $content = (string) preg_replace('/^allowBuilds:\s*\n/m', "allowBuilds:\n{$line}\n", $content, 1);
        }

        if ($content === $original) {
            return false;
        }

        file_put_contents($path, rtrim($content)."\n");

        return true;
    }

    /**
     * Within the ranges of package.json, or to the latest version (pnpm update
     * --latest / npm install pkg@latest), which rewrites the range.
     *
     * @param  array<int, string>  $packages  empty: every package of the project
     * @return array<int, string>
     */
    public function updateCommand(array $packages, bool $latest = false): array
    {
        if ($this->manager() === 'pnpm') {
            return ['pnpm', 'update', ...($latest ? ['--latest'] : []), ...$packages];
        }

        if ($latest && $packages !== []) {
            return ['npm', 'install', ...array_map(fn (string $package) => "{$package}@latest", $packages)];
        }

        return ['npm', 'update', ...$packages];
    }

    /**
     * @param  array<int, string>  $packages
     * @return array<int, string>
     */
    public function outdatedCommand(array $packages): array
    {
        return [$this->manager(), 'outdated', ...$packages];
    }

    /**
     * The range written in package.json (dependencies or devDependencies).
     */
    public function constraint(string $package): ?string
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.'package.json';
        $json = is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];

        return $json['dependencies'][$package] ?? $json['devDependencies'][$package] ?? null;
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
