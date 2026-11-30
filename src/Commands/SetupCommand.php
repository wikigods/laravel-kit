<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Throwable;
use Wikigods\LaravelKit\Context;
use Wikigods\LaravelKit\Setup\ConfigureApp;
use Wikigods\LaravelKit\Setup\ConfigureBootstrap;
use Wikigods\LaravelKit\Setup\ConfigureEnv;
use Wikigods\LaravelKit\Setup\ConfigureFrontend;
use Wikigods\LaravelKit\Setup\ConfigureUser;
use Wikigods\LaravelKit\Setup\CreateStructure;
use Wikigods\LaravelKit\Setup\InstallApi;
use Wikigods\LaravelKit\Setup\LinkStorage;
use Wikigods\LaravelKit\Setup\PublishProvider;
use Wikigods\LaravelKit\Setup\Step;
use Wikigods\LaravelKit\Support\Manifest;

class SetupCommand extends Command
{
    protected $signature = 'kit:setup
        {--locale=es : Idioma por defecto (es, en, pt...)}
        {--faker-locale= : Idioma de Faker (por defecto se deduce: es → es_PE)}
        {--name= : APP_NAME (por defecto, el nombre de la carpeta)}
        {--force : Sobrescribe archivos existentes}';

    protected $description = 'Aplica los ajustes base comunes a todos los proyectos';

    /**
     * Steps in order: install:api goes before bootstrap/app.php because it edits that file too.
     *
     * @return array<int, class-string<Step>>
     */
    public static function steps(): array
    {
        return [
            ConfigureApp::class,
            ConfigureEnv::class,
            InstallApi::class,
            ConfigureUser::class,
            ConfigureBootstrap::class,
            CreateStructure::class,
            PublishProvider::class,
            ConfigureFrontend::class,
            LinkStorage::class,
        ];
    }

    public function handle(): int
    {
        $locale = (string) $this->option('locale');

        if (! preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $locale)) {
            $this->components->error("Idioma no válido: \"{$locale}\". Usa un código como es, en o pt_BR.");

            return self::FAILURE;
        }

        $context = new Context(
            basePath: $this->laravel->basePath(),
            locale: $locale,
            fakerLocale: $this->option('faker-locale') ?: null,
            name: $this->option('name') ?: null,
            force: (bool) $this->option('force'),
        );

        $this->components->info('kit:setup');

        foreach (static::steps() as $class) {
            $step = new $class;

            try {
                $result = $step->run($context);
            } catch (Throwable $exception) {
                $this->components->twoColumnDetail($step->name(), '<fg=red>✘ error</>');
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }

            $this->components->twoColumnDetail($step->name(), "{$result->icon()} {$result->value}");
        }

        $manifest = new Manifest($context->basePath);
        $manifest->markSetup();
        $manifest->save();

        $this->newLine();
        $this->components->info('Listo. Siguiente: php artisan kit:install (y php artisan migrate).');

        return self::SUCCESS;
    }
}
