<?php

namespace Wikigods\LaravelKit\Support;

/**
 * Tells whether a project file is still the one Laravel ships, so the kit
 * can replace it safely. A modified file is never replaced without --force.
 */
class Pristine
{
    /** @var array<string, array<int, string>> */
    private array $hashes;

    /**
     * @param  array<string, array<int, string>>|null  $hashes  relative path => hashes
     */
    public function __construct(private readonly string $basePath, ?array $hashes = null)
    {
        $this->hashes = $hashes ?? require dirname(__DIR__, 2).'/resources/pristine/hashes.php';
    }

    public function check(string $relative): bool
    {
        $path = $this->basePath.DIRECTORY_SEPARATOR.$relative;

        if (! is_file($path)) {
            return false;
        }

        return in_array(static::hash((string) file_get_contents($path)), $this->hashes[$relative] ?? [], true);
    }

    public static function hash(string $content): string
    {
        return hash('sha256', trim(str_replace("\r\n", "\n", $content)));
    }
}
