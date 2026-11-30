<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Illuminate\Support\Str;
use Wikigods\LaravelKit\Support\Env;
use Wikigods\LaravelKit\Support\Result;

/**
 * .env and .env.example: name, language and the drivers used in every project.
 */
class ConfigureEnv implements Step
{
    public function name(): string
    {
        return '.env y .env.example: idioma y drivers';
    }

    public function run(Context $context): Result
    {
        $changes = [];

        foreach (['.env', '.env.example'] as $file) {
            $path = $context->path($file);

            if (! is_file($path)) {
                continue;
            }

            $env = new Env($path);
            $changes[] = $env->setMany($this->values($context, $env));
            $env->save();
        }

        return Result::fromChanges(...$changes);
    }

    /**
     * @return array<string, string>
     */
    private function values(Context $context, Env $env): array
    {
        $values = [
            'APP_LOCALE' => $context->locale,
            'APP_FAKER_LOCALE' => $context->fakerLocale(),
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'QUEUE_CONNECTION' => 'database',
            'FILESYSTEM_DISK' => 'public',
        ];

        // Only the default "Laravel" is replaced; a name already chosen is kept.
        if ($context->name !== null) {
            $values = ['APP_NAME' => $context->name, ...$values];
        } elseif (in_array($env->get('APP_NAME'), [null, 'Laravel'], true)) {
            $values = ['APP_NAME' => Str::studly(basename($context->basePath)), ...$values];
        }

        return $values;
    }
}
