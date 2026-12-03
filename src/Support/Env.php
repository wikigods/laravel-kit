<?php

namespace Wikigods\LaravelKit\Support;

/**
 * Reads and writes keys of a .env file without duplicating them.
 */
class Env
{
    private string $content;

    private string $eol;

    public function __construct(private readonly string $path)
    {
        $this->content = is_file($path) ? (string) file_get_contents($path) : '';
        $this->eol = str_contains($this->content, "\r\n") ? "\r\n" : "\n";
    }

    public function has(string $key): bool
    {
        return preg_match($this->pattern($key), $this->content) === 1;
    }

    public function get(string $key): ?string
    {
        if (! preg_match($this->pattern($key), $this->content, $match)) {
            return null;
        }

        return trim($match[1], " \t\"'");
    }

    /**
     * Sets a key: replaces it, uncomments it ("# KEY=") or appends it at the end.
     *
     * @return bool whether the content changed
     */
    public function set(string $key, string $value): bool
    {
        $line = $key.'='.$this->format($value);

        if ($this->has($key)) {
            $unique = $this->removeRepeated($key);

            if ($this->get($key) === $value) {
                return $unique;
            }

            return $this->replace($this->pattern($key), $line);
        }

        $commented = '/^#\s*'.preg_quote($key, '/').'=[^\r\n]*/m';

        if (preg_match($commented, $this->content)) {
            return $this->replace($commented, $line);
        }

        $this->content = rtrim($this->content, "\r\n").($this->content === '' ? '' : $this->eol).$line.$this->eol;

        return true;
    }

    /**
     * @param  array<string, string>  $values
     * @return bool whether any key changed
     */
    public function setMany(array $values): bool
    {
        $changed = false;

        foreach ($values as $key => $value) {
            $changed = $this->set($key, $value) || $changed;
        }

        return $changed;
    }

    public function save(): void
    {
        file_put_contents($this->path, $this->content);
    }

    public function content(): string
    {
        return $this->content;
    }

    /**
     * [^\r\n] and not ".*$": with CRLF line endings "$" leaves the "\r" inside the value.
     */
    private function pattern(string $key): string
    {
        return '/^'.preg_quote($key, '/').'=([^\r\n]*)/m';
    }

    /**
     * Keeps only the first line of a key that is written more than once.
     */
    private function removeRepeated(string $key): bool
    {
        $seen = false;
        $content = (string) preg_replace_callback(
            '/^'.preg_quote($key, '/').'=[^\r\n]*(?:\r?\n|\z)/m',
            function (array $match) use (&$seen) {
                $line = $seen ? '' : $match[0];
                $seen = true;

                return $line;
            },
            $this->content,
        );
        $changed = $content !== $this->content;
        $this->content = $content;

        return $changed;
    }

    private function replace(string $pattern, string $line): bool
    {
        $this->content = (string) preg_replace_callback($pattern, fn () => $line, $this->content, 1);

        return true;
    }

    private function format(string $value): string
    {
        if ($value === '' || preg_match('/^\$\{.+\}$/', $value) || ! preg_match('/[\s#"\'=]/', $value)) {
            return $value;
        }

        return '"'.addcslashes($value, '"').'"';
    }
}
