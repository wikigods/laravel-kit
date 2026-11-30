<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\Result;

/**
 * storage:link, needed by FILESYSTEM_DISK=public.
 */
class LinkStorage implements Step
{
    public function name(): string
    {
        return 'storage:link';
    }

    public function run(Context $context): Result
    {
        $link = $context->path('public/storage');

        // On Windows the link can be a junction that is_link() does not see.
        if (is_link($link) || file_exists($link)) {
            return Result::Skipped;
        }

        $context->artisan(['storage:link']);

        return Result::Created;
    }
}
