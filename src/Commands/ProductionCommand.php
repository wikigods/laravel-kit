<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Throwable;
use Wikigods\LaravelKit\Support\PhpFile;
use Wikigods\LaravelKit\Support\Result;
use Wikigods\LaravelKit\Support\Stub;

/**
 * Adds to AppServiceProvider the code that only belongs to a project really
 * in production. Until then the server can keep running migrate:fresh --seed.
 */
class ProductionCommand extends Command
{
    protected $signature = 'kit:production';

    protected $description = 'Agrega al AppServiceProvider el código para producción (bloquea comandos destructivos)';

    public function handle(): int
    {
        $path = $this->laravel->basePath('app/Providers/AppServiceProvider.php');

        try {
            $provider = new PhpFile($path);
            $changes = [
                $provider->addUse('Illuminate\Support\Facades\DB'),
                $provider->addBootCall('$this->protectDatabase();'),
                $provider->addMethod('protectDatabase', Stub::render('production/protect-database.stub')),
            ];
            $provider->save();
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $result = in_array(true, $changes, true) ? Result::Updated : Result::Skipped;

        $this->components->info('kit:production');
        $this->components->twoColumnDetail('AppServiceProvider: protectDatabase()', "{$result->icon()} {$result->value}");

        if ($result->changed()) {
            $this->newLine();
            $this->components->bulletList([
                'Con APP_ENV=production ya no se ejecutan migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback ni db:wipe.',
            ]);
        }

        return self::SUCCESS;
    }
}
