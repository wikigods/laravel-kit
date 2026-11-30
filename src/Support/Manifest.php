<?php

namespace Wikigods\LaravelKit\Support;

/**
 * The project's kit.json: when kit:setup ran and which features are installed.
 */
class Manifest
{
    public const string FILE = 'kit.json';

    /** @var array{setup: ?string, features: array<string, array{installed_at: string, packages: array<string, string>}>} */
    private array $data = ['setup' => null, 'features' => []];

    public function __construct(private readonly string $basePath)
    {
        $path = $this->path();

        if (is_file($path)) {
            $this->data = [...$this->data, ...(array) json_decode((string) file_get_contents($path), true)];
        }
    }

    public function setupDone(): bool
    {
        return $this->data['setup'] !== null;
    }

    public function markSetup(): void
    {
        $this->data['setup'] ??= $this->now();
    }

    public function has(string $feature): bool
    {
        return isset($this->data['features'][$feature]);
    }

    /**
     * @param  array<string, string>  $packages  package => version
     */
    public function add(string $feature, array $packages = []): void
    {
        $this->data['features'][$feature] = [
            'installed_at' => $this->data['features'][$feature]['installed_at'] ?? $this->now(),
            'packages' => $packages,
        ];

        ksort($this->data['features']);
    }

    public function remove(string $feature): void
    {
        unset($this->data['features'][$feature]);
    }

    /**
     * @return array<string, array{installed_at: string, packages: array<string, string>}>
     */
    public function features(): array
    {
        return $this->data['features'];
    }

    public function save(): void
    {
        file_put_contents(
            $this->path(),
            json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
        );
    }

    private function path(): string
    {
        return $this->basePath.DIRECTORY_SEPARATOR.self::FILE;
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
