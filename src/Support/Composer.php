<?php

namespace Wikigods\LaravelKit\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Factory;

/**
 * Requires composer packages and edits the project's composer.json.
 */
class Composer
{
    public function __construct(
        private readonly string $basePath,
        private readonly Factory $process = new Factory,
    ) {}

    /**
     * Packages from the list that are not in composer.json yet.
     *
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

    public function installed(string $package): bool
    {
        $json = $this->read();

        return isset($json['require'][$package]) || isset($json['require-dev'][$package]);
    }

    /**
     * One single "composer require" for all the packages.
     *
     * @param  array<string, string>  $packages  package => version
     * @return array<int, string>
     */
    public function requireCommand(array $packages, bool $dev = false): array
    {
        $command = ['composer', 'require'];

        foreach ($packages as $package => $version) {
            $command[] = "{$package}:{$version}";
        }

        if ($dev) {
            $command[] = '--dev';
        }

        $command[] = '--no-interaction';

        return $command;
    }

    /**
     * Within the constraints of composer.json ("composer update"), or to the
     * latest version, rewriting the constraint ("composer require" without version).
     *
     * @param  array<int, string>  $packages  empty: every package of the project
     * @return array<int, string>
     */
    public function updateCommand(array $packages, bool $latest = false): array
    {
        if ($latest && $packages !== []) {
            return ['composer', 'require', ...$packages, '--with-all-dependencies', '--no-interaction'];
        }

        return ['composer', 'update', ...$packages, '--with-all-dependencies', '--no-interaction'];
    }

    /**
     * @param  array<int, string>  $packages  empty: every direct dependency
     * @return array<int, string>
     */
    public function outdatedCommand(array $packages): array
    {
        return ['composer', 'outdated', ...($packages === [] ? ['--direct'] : $packages)];
    }

    /**
     * Every package of require and require-dev, without php and the extensions.
     *
     * @return array<int, string>
     */
    public function directPackages(): array
    {
        $json = $this->read();

        return array_values(array_filter(
            array_keys([...$json['require'] ?? [], ...$json['require-dev'] ?? []]),
            fn (string $package) => $package !== 'php' && ! str_starts_with($package, 'ext-'),
        ));
    }

    /**
     * The constraint written in composer.json (require or require-dev).
     */
    public function constraint(string $package): ?string
    {
        $json = $this->read();

        return $json['require'][$package] ?? $json['require-dev'][$package] ?? null;
    }

    /**
     * One single "composer remove" for the packages that are installed.
     *
     * @param  array<int, string>  $packages
     * @return array<int, string>
     */
    public function removeCommand(array $packages, bool $dev = false): array
    {
        return ['composer', 'remove', ...$packages, ...($dev ? ['--dev'] : []), '--no-interaction'];
    }

    /**
     * @param  array<string, string>  $packages  package => version
     * @param  callable(string, string)|null  $output
     */
    public function require(array $packages, bool $dev = false, ?callable $output = null): ?ProcessResult
    {
        $packages = $this->missing($packages);

        if ($packages === []) {
            return null;
        }

        return $this->process
            ->path($this->basePath)
            ->forever()
            ->run($this->requireCommand($packages, $dev), $output);
    }

    /**
     * Registers a file in autoload.files (e.g. app/helpers.php).
     */
    public function addAutoloadFile(string $file): bool
    {
        $json = $this->read();
        $files = $json['autoload']['files'] ?? [];

        if (in_array($file, $files, true)) {
            return false;
        }

        $files[] = $file;
        $json['autoload']['files'] = $files;
        $this->write($json);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        $path = $this->path();

        return is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function write(array $json): void
    {
        // Keeps the line endings the file already had.
        $original = is_file($this->path()) ? (string) file_get_contents($this->path()) : '';
        $eol = str_contains($original, "\r\n") ? "\r\n" : "\n";
        $content = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

        file_put_contents($this->path(), str_replace("\n", $eol, $content));
    }

    private function path(): string
    {
        return $this->basePath.DIRECTORY_SEPARATOR.'composer.json';
    }
}
