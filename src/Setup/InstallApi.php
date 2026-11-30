<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Result;

/**
 * API preinstalled: install:api (Sanctum, routes/api.php, migration) and
 * the HasApiTokens trait in User, which install:api leaves to do by hand.
 */
class InstallApi implements Step
{
    public function name(): string
    {
        return 'API: install:api y HasApiTokens en User';
    }

    public function run(Context $context): Result
    {
        $installed = false;

        if (! is_file($context->path('routes/api.php'))) {
            $context->artisan(['install:api', '--without-migration-prompt', '--no-interaction']);
            $installed = true;
        }

        $user = new PhpFile($context->path('app/Models/User.php'));
        $traitAdded = $user->addTrait('Laravel\Sanctum\HasApiTokens');
        $user->save();

        return Result::fromChanges($installed, $traitAdded);
    }
}
