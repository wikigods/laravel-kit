<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\Pristine;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;

/**
 * The base AppServiceProvider and the files it uses: PersonalAccessToken
 * and the folder of own translations (lang/app). A provider that is no
 * longer Laravel's default is only replaced with --force.
 */
class PublishProvider implements Step
{
    private const string PROVIDER = 'app/Providers/AppServiceProvider.php';

    public function name(): string
    {
        return 'AppServiceProvider base';
    }

    public function run(Context $context): Result
    {
        $token = Stub::copy('setup/PersonalAccessToken.stub', $context->path('app/Models/PersonalAccessToken.php'), force: $context->force);
        $lang = Stub::copy('setup/lang-app.json.stub', $context->path("lang/app/{$context->locale}.json"));

        $path = $context->path(self::PROVIDER);
        $current = is_file($path) ? Pristine::hash((string) file_get_contents($path)) : null;

        if ($current === Pristine::hash(Stub::render('setup/AppServiceProvider.stub'))) {
            $provider = Result::Unchanged;
        } elseif ($context->force || (new Pristine($context->basePath))->check(self::PROVIDER)) {
            $provider = Stub::copy('setup/AppServiceProvider.stub', $path, force: true);
        } else {
            $provider = Result::Skipped;
        }

        // A provider kept because it was modified is what matters: "⏭ ya existe".
        if ($provider === Result::Skipped) {
            return Result::Skipped;
        }

        return Result::fromChanges($provider->changed(), $token->changed(), $lang->changed());
    }
}
