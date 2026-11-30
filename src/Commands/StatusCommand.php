<?php

namespace Wikigods\LaravelKit\Commands;

use Illuminate\Console\Command;
use Wikigods\LaravelKit\Feature;
use Wikigods\LaravelKit\Kit;
use Wikigods\LaravelKit\Support\Manifest;

class StatusCommand extends Command
{
    protected $signature = 'kit:status';

    protected $description = 'Muestra qué features están instalados y cuáles quedan disponibles';

    public function handle(): int
    {
        $manifest = new Manifest($this->laravel->basePath());
        $installed = $manifest->features();

        $this->components->twoColumnDetail(
            'kit:setup',
            $manifest->setupDone() ? '<fg=green>✔ aplicado</>' : '<fg=yellow>pendiente</>',
        );

        $rows = [];

        foreach ([['kit:install', Kit::available()], ['kit:add', Kit::optionalAvailable()]] as [$command, $features]) {
            foreach ($features as $feature) {
                $rows[] = $this->row($feature, $command, $installed[$feature->name] ?? null);
            }
        }

        $this->table(['Feature', 'Comando', 'Estado', 'Paquetes'], $rows);

        $count = count(array_filter($rows, fn (array $row) => str_starts_with($row[2], '✔')));
        $this->components->info("{$count} de ".count($rows).' features instalados.');

        return self::SUCCESS;
    }

    /**
     * @param  array{installed_at: string, packages: array<string, string>}|null  $entry
     * @return array<int, string>
     */
    private function row(Feature $feature, string $command, ?array $entry): array
    {
        $packages = array_keys($entry['packages'] ?? $feature->allPackages());
        $shown = implode(', ', array_slice($packages, 0, 3));
        $more = count($packages) > 3 ? ' +'.(count($packages) - 3) : '';

        return [
            $feature->name,
            $command,
            $entry ? '✔ '.$entry['installed_at'] : ($feature->always ? 'siempre (pendiente)' : 'disponible'),
            ($shown ?: '—').$more,
        ];
    }
}
