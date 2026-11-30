<?php

namespace Wikigods\LaravelKit;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * What every setup step needs: the project path and the chosen options.
 */
final class Context
{
    public const string TIMEZONE = 'America/Lima';

    /** Faker locale for each language when --faker-locale is not given. */
    private const array FAKER = [
        'es' => 'es_PE',
        'en' => 'en_US',
        'pt' => 'pt_BR',
    ];

    public function __construct(
        public readonly string $basePath,
        public readonly string $locale = 'es',
        private readonly ?string $fakerLocale = null,
        public readonly ?string $name = null,
        public readonly bool $force = false,
    ) {}

    public function path(string $relative = ''): string
    {
        return rtrim($this->basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative), DIRECTORY_SEPARATOR);
    }

    public function fakerLocale(): string
    {
        if ($this->fakerLocale) {
            return $this->fakerLocale;
        }

        if (str_contains($this->locale, '_')) {
            return $this->locale;
        }

        return self::FAKER[$this->locale] ?? $this->locale.'_'.strtoupper($this->locale);
    }

    /**
     * Runs "php artisan ..." in the project and fails loudly if it does not succeed.
     *
     * @param  array<int, string>  $arguments
     */
    public function artisan(array $arguments): ProcessResult
    {
        return $this->run([PHP_BINARY, 'artisan', ...$arguments]);
    }

    /**
     * @param  array<int, string>  $command
     */
    public function run(array $command): ProcessResult
    {
        $result = Process::path($this->basePath)->forever()->run($command);

        if ($result->failed()) {
            $shown = implode(' ', array_slice($command, $command[0] === PHP_BINARY ? 1 : 0));

            throw new RuntimeException("\"{$shown}\" falló:\n".$this->tail($result->errorOutput() ?: $result->output()));
        }

        return $result;
    }

    /**
     * The last lines of a command output, without colours or progress bars.
     */
    private function tail(string $output, int $lines = 12): string
    {
        $output = (string) preg_replace('/\e\[[\d;]*[A-Za-z]/', '', $output);
        $rows = array_filter(array_map('trim', preg_split('/\R/', $output)), fn (string $row) => $row !== '');

        return implode("\n", array_slice(array_values($rows), -$lines));
    }
}
