<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use RuntimeException;
use Wikigods\LaravelKit\Support\Result;

/**
 * config/app.php: timezone (fixed in the file since Laravel 11, it does not
 * read .env) and the default locale and faker locale.
 */
class ConfigureApp implements Step
{
    public function name(): string
    {
        return 'config/app.php: zona horaria e idioma';
    }

    public function run(Context $context): Result
    {
        $path = $context->path('config/app.php');

        if (! is_file($path)) {
            throw new RuntimeException('config/app.php does not exist.');
        }

        $original = (string) file_get_contents($path);

        $content = $this->set($original, "'timezone'\s*=>\s*", Context::TIMEZONE);
        $content = $this->set($content, "'locale'\s*=>\s*env\('APP_LOCALE',\s*", $context->locale);
        $content = $this->set($content, "'faker_locale'\s*=>\s*env\('APP_FAKER_LOCALE',\s*", $context->fakerLocale());

        if ($content === $original) {
            return Result::Unchanged;
        }

        file_put_contents($path, $content);

        return Result::Updated;
    }

    /**
     * Replaces the quoted value that follows $prefix.
     */
    private function set(string $content, string $prefix, string $value): string
    {
        return (string) preg_replace_callback(
            "/({$prefix})'[^']*'/",
            fn (array $match) => $match[1]."'{$value}'",
            $content,
            1,
        );
    }
}
