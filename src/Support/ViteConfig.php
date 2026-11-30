<?php

namespace Wikigods\LaravelKit\Support;

/**
 * Small, idempotent edits on vite.config.js: entries of laravel({ input: [...] })
 * and plugins with their import.
 */
class ViteConfig
{
    private string $content;

    private string $eol;

    public function __construct(private readonly string $path)
    {
        $content = is_file($path) ? (string) file_get_contents($path) : '';
        $this->eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
        $this->content = str_replace("\r\n", "\n", $content);
    }

    public function exists(): bool
    {
        return $this->content !== '';
    }

    public function addInput(string $input): bool
    {
        $range = $this->arrayRange('input:');

        if ($range === null || $this->hasInput($input)) {
            return false;
        }

        [$open, $close] = $range;
        $before = rtrim(substr($this->content, 0, $close));
        $before .= str_ends_with($before, ',') || str_ends_with($before, '[') ? '' : ',';
        $indent = $this->indentOf($open);

        $this->content = $before."\n{$indent}    '{$input}',\n{$indent}".substr($this->content, $close);

        return true;
    }

    public function removeInput(string $input): bool
    {
        return $this->replace('/^[ \t]*[\'"]'.preg_quote($input, '/').'[\'"],?\n/m', '');
    }

    public function hasInput(string $input): bool
    {
        return preg_match('/[\'"]'.preg_quote($input, '/').'[\'"]/', $this->content) === 1;
    }

    /**
     * Adds the import at the top and the plugin at the end of plugins: [...].
     *
     * @param  string  $plugin  the call, indented with 8 spaces, without the final comma
     */
    public function addPlugin(string $import, string $plugin): bool
    {
        if (str_contains($this->content, $import) || $this->arrayRange('plugins:') === null) {
            return false;
        }

        preg_match_all('/^import .+;$/m', $this->content, $imports, PREG_OFFSET_CAPTURE);
        $last = end($imports[0]);
        $position = $last ? $last[1] + strlen($last[0]) : 0;
        $this->content = substr_replace($this->content, ($position ? "\n" : '').$import.($position ? '' : "\n"), $position, 0);

        [, $close] = $this->arrayRange('plugins:');
        $before = rtrim(substr($this->content, 0, $close));
        $before .= str_ends_with($before, ',') || str_ends_with($before, '[') ? '' : ',';
        $plugin = rtrim(str_replace("\r\n", "\n", $plugin));

        $this->content = $before."\n".$plugin.",\n    ".substr($this->content, $close);

        return true;
    }

    public function removePlugin(string $import, string $plugin): bool
    {
        $plugin = rtrim(str_replace("\r\n", "\n", $plugin));
        $changed = $this->replace('/^'.preg_quote($import, '/').'\n/m', '');

        if (str_contains($this->content, $plugin.",\n")) {
            $this->content = str_replace($plugin.",\n", '', $this->content);
            $changed = true;
        }

        return $changed;
    }

    public function content(): string
    {
        return str_replace("\n", $this->eol, $this->content);
    }

    public function save(): void
    {
        file_put_contents($this->path, $this->content());
    }

    /**
     * Offsets of the "[" and its closing "]" after a key such as "input:".
     *
     * @return array{0: int, 1: int}|null
     */
    private function arrayRange(string $key): ?array
    {
        $at = strpos($this->content, $key);

        if ($at === false || ($open = strpos($this->content, '[', $at)) === false) {
            return null;
        }

        $depth = 0;

        for ($i = $open, $length = strlen($this->content); $i < $length; $i++) {
            if ($this->content[$i] === '[') {
                $depth++;
            } elseif ($this->content[$i] === ']' && --$depth === 0) {
                return [$open, $i];
            }
        }

        return null;
    }

    private function indentOf(int $offset): string
    {
        $lineStart = strrpos(substr($this->content, 0, $offset), "\n");
        $line = substr($this->content, $lineStart === false ? 0 : $lineStart + 1);

        return (string) preg_replace('/^([ \t]*).*/s', '$1', $line);
    }

    private function replace(string $pattern, string $replacement): bool
    {
        $new = (string) preg_replace($pattern, $replacement, $this->content, 1);

        if ($new === $this->content) {
            return false;
        }

        $this->content = $new;

        return true;
    }
}
