<?php

namespace Wikigods\LaravelKit\Support;

/**
 * Appends a block of text to a file (resources/js/bootstrap.js, app.scss...)
 * only once, and takes it out again.
 */
class Block
{
    public static function append(string $path, string $block): bool
    {
        if (! is_file($path)) {
            return false;
        }

        $content = (string) file_get_contents($path);
        $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
        $block = trim(str_replace("\r\n", "\n", $block));

        if (str_contains(str_replace("\r\n", "\n", $content), $block)) {
            return false;
        }

        $content = rtrim($content, "\r\n").$eol.$eol.str_replace("\n", $eol, $block).$eol;
        file_put_contents($path, $content);

        return true;
    }

    public static function remove(string $path, string $block): bool
    {
        if (! is_file($path)) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $eol = str_contains($original, "\r\n") ? "\r\n" : "\n";
        $content = str_replace("\r\n", "\n", $original);
        $block = trim(str_replace("\r\n", "\n", $block));

        if (! str_contains($content, $block)) {
            return false;
        }

        // The block goes with the blank line that separated it.
        $content = str_replace(["\n\n{$block}\n", "\n{$block}\n", $block], ["\n", "\n", ''], $content);
        file_put_contents($path, str_replace("\n", $eol, $content));

        return true;
    }

    /**
     * Literal replacements in a file. Returns whether it changed.
     *
     * @param  array<string, string>  $replacements  search => replace
     */
    public static function replace(string $path, array $replacements): bool
    {
        if (! is_file($path) || $replacements === []) {
            return false;
        }

        $original = (string) file_get_contents($path);
        $eol = str_contains($original, "\r\n") ? "\r\n" : "\n";
        $content = str_replace("\r\n", "\n", $original);
        $normalized = [];

        foreach ($replacements as $search => $replace) {
            $normalized[str_replace("\r\n", "\n", $search)] = str_replace("\r\n", "\n", $replace);
        }

        $new = strtr($content, $normalized);

        if ($new === $content) {
            return false;
        }

        file_put_contents($path, str_replace("\n", $eol, $new));

        return true;
    }
}
