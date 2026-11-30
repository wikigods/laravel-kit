<?php

namespace Wikigods\LaravelKit\Support;

use RuntimeException;

/**
 * Renders the package stubs, replacing {{ placeholders }}.
 */
class Stub
{
    /**
     * Absolute path of a stub inside the package's stubs/ folder.
     */
    public static function path(string $stub): string
    {
        return dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'stubs'.DIRECTORY_SEPARATOR.ltrim($stub, '/\\');
    }

    /**
     * @param  array<string, string>  $replacements  placeholder => value
     */
    public static function render(string $stub, array $replacements = []): string
    {
        $path = is_file($stub) ? $stub : static::path($stub);

        if (! is_file($path)) {
            throw new RuntimeException("The stub {$stub} does not exist.");
        }

        $content = (string) file_get_contents($path);

        foreach ($replacements as $key => $value) {
            $content = (string) preg_replace('/\{\{\s*'.preg_quote($key, '/').'\s*\}\}/', $value, $content);
        }

        return $content;
    }

    /**
     * Writes a stub to the project. An existing file is kept unless $force
     * is true (rule 7: "⏭ ya existe").
     *
     * @param  array<string, string>  $replacements
     */
    public static function copy(string $stub, string $target, array $replacements = [], bool $force = false): Result
    {
        $exists = is_file($target);

        if ($exists && ! $force) {
            return Result::Skipped;
        }

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0755, true);
        }

        file_put_contents($target, static::render($stub, $replacements));

        return $exists ? Result::Overwritten : Result::Created;
    }
}
