<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Result;

/**
 * bootstrap/app.php: withExceptions back to an empty "//" (without the
 * shouldRenderJsonWhen of Laravel 13) and statefulApi() for Sanctum.
 */
class ConfigureBootstrap implements Step
{
    private const string MIDDLEWARE = '->withMiddleware(function (Middleware $middleware): void {';

    private const string EXCEPTIONS = '->withExceptions(function (Exceptions $exceptions): void {';

    public function name(): string
    {
        return 'bootstrap/app.php: withExceptions y statefulApi';
    }

    public function run(Context $context): Result
    {
        $file = new PhpFile($context->path('bootstrap/app.php'));

        $removed = $file->replace(
            '/'.preg_quote(self::EXCEPTIONS, '/').'\s*\$exceptions->shouldRenderJsonWhen\(.*?\n\s*\);\s*\}\)/s',
            self::EXCEPTIONS."\n        //\n    })",
        );
        $import = $file->removeUnusedUse('Illuminate\Http\Request');
        $stateful = $file->addToBlock(self::MIDDLEWARE, '$middleware->statefulApi();');

        $file->save();

        return Result::fromChanges($removed, $import, $stateful);
    }
}
