<?php

namespace Wikigods\LaravelKit;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Wikigods\LaravelKit\Support\Env;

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

    /** @var array<string, string> */
    private array $env = [];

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

    /**
     * File of a class of the project: App\Models\User, Tests\TestCase...
     */
    public function classPath(string $class): string
    {
        $path = str_replace('\\', '/', ltrim($class, '\\'));

        return $this->path((string) preg_replace_callback('/^(App|Tests)\//', fn (array $match) => strtolower($match[0]), $path).'.php');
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
     * Sets a key of .env also for the commands that run next: they inherit the
     * environment of this process, which Laravel does not overwrite with .env.
     */
    public function setEnv(string $key, string $value): void
    {
        if (is_file($path = $this->path('.env'))) {
            $env = new Env($path);
            $env->set($key, $value);
            $env->save();
        }

        $this->env[$key] = $value;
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
        $result = Process::path($this->basePath)->env($this->env)->forever()->run($command);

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
