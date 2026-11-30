<?php

namespace Wikigods\LaravelKit\Setup;

use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Support\Npm;
use Wikigods\LaravelKit\Support\Pristine;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;

/**
 * Frontend base of every project: Bootstrap 5 with Sass and Vue instead of
 * the Tailwind of Laravel 13, and the Vite config of the projects.
 */
class ConfigureFrontend implements Step
{
    /** @var array<string, string> devDependencies of every project */
    public const array PACKAGES = [
        'sass' => '^1.106.1',
        'esbuild' => '^0.28.2',
        'vue' => '^3.5.44',
        '@vitejs/plugin-vue' => '^6.0.10',
        'bootstrap' => '^5.3.8',
        '@popperjs/core' => '^2.11.8',
        'axios' => '^1.21.0',
        '@fortawesome/fontawesome-free' => '^7.3.1',
    ];

    private const array TAILWIND = ['tailwindcss', '@tailwindcss/vite'];

    /** Files replaced only while they are still the ones of Laravel. */
    private const array REPLACED = ['vite.config.js', 'resources/js/app.js'];

    /** Files created when they do not exist. */
    private const array CREATED = ['resources/js/bootstrap.js', 'resources/sass/app.scss', 'resources/sass/_variables.scss'];

    public function name(): string
    {
        return 'Frontend: Bootstrap, Sass, Vue y vite.config.js';
    }

    public function run(Context $context): Result
    {
        if (! is_file($context->path('package.json'))) {
            return Result::Skipped;
        }

        $npm = new Npm($context->basePath);
        $pristine = new Pristine($context->basePath);
        $changes = [];

        $tailwind = array_values(array_filter(self::TAILWIND, $npm->installed(...)));

        if ($tailwind !== []) {
            $npm->run($context, $npm->removeCommand($tailwind));
            $changes[] = true;
        }

        $missing = $npm->missing(self::PACKAGES);

        if ($missing !== []) {
            $npm->run($context, $npm->addCommand($missing, dev: true));
            $changes[] = true;
        }

        // The Tailwind stylesheet of Laravel goes away; one you already changed stays.
        if ($pristine->check('resources/css/app.css')) {
            unlink($context->path('resources/css/app.css'));
            @rmdir($context->path('resources/css'));
            $changes[] = true;
        }

        foreach (self::REPLACED as $file) {
            if ($this->isKitStub($context, $file)) {
                continue;
            }

            if ($context->force || $pristine->check($file) || ! is_file($context->path($file))) {
                $changes[] = Stub::copy($this->stub($file), $context->path($file), force: true)->changed();
            }
        }

        foreach (self::CREATED as $file) {
            $changes[] = Stub::copy($this->stub($file), $context->path($file), force: $context->force && ! $this->isKitStub($context, $file))->changed();
        }

        return Result::fromChanges(...$changes);
    }

    private function stub(string $file): string
    {
        return "setup/frontend/{$file}.stub";
    }

    private function isKitStub(Context $context, string $file): bool
    {
        $path = $context->path($file);

        return is_file($path) && Pristine::hash((string) file_get_contents($path)) === Pristine::hash(Stub::render($this->stub($file)));
    }
}
