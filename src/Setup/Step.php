<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\Result;

/**
 * One step of kit:setup. Running it twice must change nothing the second time.
 */
interface Step
{
    /** Label shown in the console. */
    public function name(): string;

    public function run(Context $context): Result;
}
