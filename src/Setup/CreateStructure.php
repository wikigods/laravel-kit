<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\Composer;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;

/**
 * app/Services, app/Mixins/EloquentBuilderMixin.php and app/helpers.php
 * registered in composer's autoload.files.
 */
class CreateStructure implements Step
{
    public function name(): string
    {
        return 'Estructura: app/Services, app/Mixins y app/helpers.php';
    }

    public function run(Context $context): Result
    {
        $services = $this->keep($context->path('app/Services'));
        $mixin = Stub::copy('setup/EloquentBuilderMixin.stub', $context->path('app/Mixins/EloquentBuilderMixin.php'), force: $context->force);
        $helpers = Stub::copy('setup/helpers.stub', $context->path('app/helpers.php'), force: $context->force);
        $autoload = (new Composer($context->basePath))->addAutoloadFile('app/helpers.php');

        if ($autoload) {
            $context->run(['composer', 'dump-autoload', '--no-interaction']);
        }

        return Result::fromChanges($services, $mixin->changed(), $helpers->changed(), $autoload);
    }

    /**
     * Creates an empty folder with .gitkeep so git keeps it.
     */
    private function keep(string $directory): bool
    {
        if (is_dir($directory)) {
            return false;
        }

        mkdir($directory, 0755, true);
        touch($directory.DIRECTORY_SEPARATOR.'.gitkeep');

        return true;
    }
}
