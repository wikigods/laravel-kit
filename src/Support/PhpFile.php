<?php

namespace Wikigods\LaravelKit\Support;

use RuntimeException;

/**
 * Small, idempotent edits on a PHP class file: imports, traits,
 * methods and calls inside boot(). Every method returns whether
 * the content changed, so a second run changes nothing.
 */
class PhpFile
{
    private string $content;

    private string $eol;

    public function __construct(private readonly string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("The file {$path} does not exist.");
        }

        $this->content = (string) file_get_contents($path);
        $this->eol = str_contains($this->content, "\r\n") ? "\r\n" : "\n";
        $this->content = str_replace("\r\n", "\n", $this->content);
    }

    /**
     * Adds "use Foo\Bar;" after the last import (or after the namespace).
     */
    public function addUse(string $class): bool
    {
        $class = ltrim($class, '\\');

        if (preg_match('/^use '.preg_quote($class, '/').'(\s+as\s+\w+)?;$/m', $this->content)) {
            return false;
        }

        $line = "use {$class};";
        $header = $this->header();

        if (preg_match_all('/^use [^;]+;$/m', $header, $matches, PREG_OFFSET_CAPTURE)) {
            $last = end($matches[0]);
            $position = $last[1] + strlen($last[0]);
            $this->insert($position, "\n".$line);
            $this->sortImports();

            return true;
        }

        if (preg_match('/^namespace [^;]+;$/m', $header, $match, PREG_OFFSET_CAPTURE)) {
            $this->insert($match[0][1] + strlen($match[0][0]), "\n\n".$line);

            return true;
        }

        throw new RuntimeException("No namespace found in {$this->path}.");
    }

    /**
     * Adds a trait to the class (and its import), keeping the list sorted.
     */
    public function addTrait(string $trait): bool
    {
        $short = $this->shortName($trait);
        $changed = $this->addUse($trait);
        [$start, $end] = $this->classBody();
        $body = substr($this->content, $start, $end - $start);

        if (preg_match('/^([ \t]+)use ([^;]+);$/m', $body, $match, PREG_OFFSET_CAPTURE)) {
            $traits = array_map('trim', explode(',', $match[2][0]));

            if (in_array($short, $traits, true)) {
                return $changed;
            }

            $traits[] = $short;
            sort($traits);
            $line = $match[1][0].'use '.implode(', ', $traits).';';
            $this->content = substr_replace($this->content, $line, $start + $match[0][1], strlen($match[0][0]));

            return true;
        }

        $this->insert($start, "\n    use {$short};\n");

        return true;
    }

    /**
     * Takes a trait out of the class (the "use" line goes away when it was
     * the only one) and removes its import if nothing else uses it.
     */
    public function removeTrait(string $trait): bool
    {
        $short = $this->shortName($trait);
        [$start, $end] = $this->classBody();
        $body = substr($this->content, $start, $end - $start);

        if (! preg_match('/^([ \t]+)use ([^;]+);\n/m', $body, $match, PREG_OFFSET_CAPTURE)) {
            return false;
        }

        $traits = array_map('trim', explode(',', $match[2][0]));

        if (! in_array($short, $traits, true)) {
            return false;
        }

        $traits = array_values(array_diff($traits, [$short]));
        $line = $traits === [] ? '' : $match[1][0].'use '.implode(', ', $traits).";\n";

        // The blank line that followed a "use" line that disappears goes with it.
        $length = strlen($match[0][0]);

        if ($line === '' && substr($body, $match[0][1] + $length, 1) === "\n") {
            $length++;
        }

        $this->content = substr_replace($this->content, $line, $start + $match[0][1], $length);
        $this->removeUnusedUse($trait);

        return true;
    }

    /**
     * Removes the aliases from $middleware->alias([...]) (and the whole call
     * when it is left empty), plus the imports nothing else uses.
     *
     * @param  array<string, class-string>  $aliases
     */
    public function removeMiddlewareAliases(array $aliases): bool
    {
        $changed = false;

        foreach ($aliases as $alias => $class) {
            $pattern = '/^\s*[\'"]'.preg_quote($alias, '/').'[\'"]\s*=>\s*[^,\n]+,?\n/m';
            $changed = $this->replace($pattern, '') || $changed;
            $this->removeUnusedUse($class);
        }

        if ($changed) {
            $this->replace('/^\s*\$middleware->alias\(\[\s*\]\);\n/m', '');

            // A withMiddleware closure left without statements goes back to "//".
            $this->replace('/(->withMiddleware\(function \(Middleware \$middleware\): void \{)\s*\}\)/', "$1\n        //\n    })");
        }

        return $changed;
    }

    /**
     * Removes the line that contains exactly this statement.
     */
    public function removeStatement(string $statement): bool
    {
        return $this->replace('/^[ \t]*'.preg_quote($statement, '/').'[ \t]*\n/m', '');
    }

    public function hasProperty(string $name): bool
    {
        return preg_match('/^\s+(public|protected|private)\s+(static\s+)?(\??[\w\\\\|]+\s+)?\$'.preg_quote($name, '/').'\b/m', $this->content) === 1;
    }

    /**
     * Adds a property after the trait imports of the class (or at its start).
     *
     * @param  string  $code  the whole property with its docblock, indented with 4 spaces
     */
    public function addProperty(string $name, string $code): bool
    {
        if ($this->hasProperty($name)) {
            return false;
        }

        [$start, $end] = $this->classBody();
        $body = substr($this->content, $start, $end - $start);
        $code = "\n".rtrim(str_replace("\r\n", "\n", $code))."\n";

        // After the last property already added, or else after the trait line.
        $anchor = null;

        if (preg_match_all('/^\s+(public|protected|private)\s[^(]*?\$\w+[^;(]*;\n/m', $body, $matches, PREG_OFFSET_CAPTURE)) {
            $last = end($matches[0]);
            $anchor = $last[1] + strlen($last[0]);
        } elseif (preg_match('/^\s+use [^;]+;\n/m', $body, $match, PREG_OFFSET_CAPTURE)) {
            $anchor = $match[0][1] + strlen($match[0][0]);
        }

        if ($anchor === null) {
            $this->insert($start, $code);
        } else {
            $this->insert($start + $anchor, $code);
        }

        return true;
    }

    /**
     * Removes a PHP attribute line such as #[Fillable([...])] and returns its
     * argument (the text inside the parentheses), or null when it is not there.
     */
    public function pullAttribute(string $attribute): ?string
    {
        $pattern = '/^#\['.preg_quote($attribute, '/').'\((.*)\)\]\n/m';

        if (! preg_match($pattern, $this->content, $match)) {
            return null;
        }

        $this->content = (string) preg_replace($pattern, '', $this->content, 1);

        return $match[1];
    }

    public function hasMethod(string $name): bool
    {
        return preg_match('/function\s+'.preg_quote($name, '/').'\s*\(/', $this->content) === 1;
    }

    /**
     * Appends a method at the end of the class if it does not exist yet.
     *
     * @param  string  $code  the whole method, indented with 4 spaces
     */
    public function addMethod(string $name, string $code): bool
    {
        if ($this->hasMethod($name)) {
            return false;
        }

        [, $end] = $this->classBody();
        $before = rtrim(substr($this->content, 0, $end));
        $this->content = $before."\n\n".rtrim(str_replace("\r\n", "\n", $code))."\n".substr($this->content, $end);

        return true;
    }

    /**
     * Adds a statement at the end of boot(), replacing the "//" placeholder.
     */
    public function addBootCall(string $statement): bool
    {
        return $this->addCallTo('boot', $statement);
    }

    /**
     * Adds a statement at the end of a method body, replacing the "//" placeholder.
     */
    public function addCallTo(string $method, string $statement): bool
    {
        return $this->addToBody($this->methodBody($method), $statement);
    }

    /**
     * Adds a statement at the end of the block that opens with $opening
     * (literal text ending in "{"), e.g. the closure of ->withMiddleware().
     */
    public function addToBlock(string $opening, string $statement): bool
    {
        $position = strpos($this->content, $opening);

        if ($position === false || ! str_ends_with($opening, '{')) {
            throw new RuntimeException("The block \"{$opening}\" was not found in {$this->path}.");
        }

        $open = $position + strlen($opening) - 1;

        return $this->addToBody([$open + 1, $this->closingBrace($open)], $statement);
    }

    /**
     * Middleware aliases in bootstrap/app.php, written like in the projects:
     * imported classes and 'alias' => Class::class inside $middleware->alias([...]).
     *
     * @param  array<string, class-string>  $aliases
     */
    public function addMiddlewareAliases(array $aliases, string $opening = '->withMiddleware(function (Middleware $middleware): void {'): bool
    {
        $changed = false;
        $entries = [];

        foreach ($aliases as $alias => $class) {
            $changed = $this->addUse($class) || $changed;

            if (! preg_match('/[\'"]'.preg_quote($alias, '/').'[\'"]\s*=>/', $this->content)) {
                $entries[] = "'{$alias}' => {$this->shortName($class)}::class,";
            }
        }

        if ($entries === []) {
            return $changed;
        }

        $call = strpos($this->content, '$middleware->alias([');

        if ($call === false) {
            $lines = implode("\n", array_map(fn ($entry) => "            {$entry}", $entries));

            return $this->addToBlock($opening, "\$middleware->alias([\n{$lines}\n        ]);") || $changed;
        }

        // Before the "]" that closes the existing alias([...]).
        $open = strpos($this->content, '[', $call);
        $depth = 0;

        for ($i = $open, $length = strlen($this->content); $i < $length; $i++) {
            if ($this->content[$i] === '[') {
                $depth++;
            } elseif ($this->content[$i] === ']' && --$depth === 0) {
                break;
            }
        }

        $before = rtrim(substr($this->content, 0, $i));
        $before .= str_ends_with($before, ',') || str_ends_with($before, '[') ? '' : ',';
        $lines = implode('', array_map(fn ($entry) => "\n            {$entry}", $entries));
        $this->content = $before.$lines."\n        ".substr($this->content, $i);

        return true;
    }

    /**
     * Replaces the first match of a regular expression.
     */
    public function replace(string $pattern, string $replacement): bool
    {
        $new = (string) preg_replace($pattern, $replacement, $this->content, 1);

        if ($new === $this->content) {
            return false;
        }

        $this->content = $new;

        return true;
    }

    /**
     * Removes "use Foo\Bar;" when the short name is no longer used in the file.
     */
    public function removeUnusedUse(string $class): bool
    {
        $line = '/^use '.preg_quote(ltrim($class, '\\'), '/').';\n/m';
        $without = (string) preg_replace($line, '', $this->content, 1);

        if ($without === $this->content || preg_match('/\b'.preg_quote($this->shortName($class), '/').'\b/', $without)) {
            return false;
        }

        $this->content = $without;

        return true;
    }

    /**
     * @param  array{0: int, 1: int}  $offsets
     */
    private function addToBody(array $offsets, string $statement): bool
    {
        [$start, $end] = $offsets;
        $body = substr($this->content, $start, $end - $start);

        if (str_contains($body, $statement)) {
            return false;
        }

        $indent = '        ';

        if (trim($body) === '//') {
            $new = "\n{$indent}{$statement}\n    ";
        } else {
            $new = rtrim($body)."\n{$indent}{$statement}\n    ";
        }

        $this->content = substr_replace($this->content, $new, $start, $end - $start);

        return true;
    }

    public function contains(string $text): bool
    {
        return str_contains($this->content, $text);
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
     * Everything before the class declaration (namespace and imports).
     */
    private function header(): string
    {
        if (preg_match('/^(final\s+|abstract\s+|readonly\s+)*class\s/m', $this->content, $match, PREG_OFFSET_CAPTURE)) {
            return substr($this->content, 0, $match[0][1]);
        }

        return $this->content;
    }

    private function sortImports(): void
    {
        $header = $this->header();

        if (! preg_match('/(?:^use [^;]+;\n?)+/m', $header, $match, PREG_OFFSET_CAPTURE)) {
            return;
        }

        $original = $match[0][0];
        $lines = array_values(array_unique(array_filter(explode("\n", trim($original)))));
        usort($lines, fn ($a, $b) => strcasecmp($a, $b));
        $block = implode("\n", $lines).(str_ends_with($original, "\n") ? "\n" : '');

        $this->content = substr_replace($this->content, $block, $match[0][1], strlen($original));
    }

    /**
     * Offsets of the class body: just after "{" and the position of the final "}".
     *
     * @return array{0: int, 1: int}
     */
    private function classBody(): array
    {
        $header = strlen($this->header());
        $open = strpos($this->content, '{', $header);

        if ($open === false) {
            throw new RuntimeException("No class found in {$this->path}.");
        }

        return [$open + 1, $this->closingBrace($open)];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function methodBody(string $method): array
    {
        if (! preg_match('/function\s+'.preg_quote($method, '/').'\s*\([^)]*\)[^{]*\{/', $this->content, $match, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("The method {$method}() was not found in {$this->path}.");
        }

        $open = $match[0][1] + strlen($match[0][0]) - 1;

        return [$open + 1, $this->closingBrace($open)];
    }

    private function closingBrace(int $open): int
    {
        $depth = 0;
        $length = strlen($this->content);

        for ($i = $open; $i < $length; $i++) {
            $char = $this->content[$i];

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    return $i;
                }
            }
        }

        throw new RuntimeException("Unbalanced braces in {$this->path}.");
    }

    private function insert(int $position, string $text): void
    {
        $this->content = substr_replace($this->content, $text, $position, 0);
    }

    private function shortName(string $class): string
    {
        $parts = explode('\\', $class);

        return end($parts);
    }
}
