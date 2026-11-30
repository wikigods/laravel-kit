<?php

namespace Wikigods\LaravelKit\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Wikigods\LaravelKit\KitServiceProvider;

abstract class TestCase extends Orchestra
{
    /** Temporary folder that plays the role of a Laravel project. */
    protected string $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kit-'.uniqid();
        mkdir($this->project, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->project);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [KitServiceProvider::class];
    }

    /**
     * Copies a fixture into the temporary project and returns its path.
     */
    protected function fixture(string $fixture, string $target): string
    {
        $path = $this->project.DIRECTORY_SEPARATOR.$target;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        copy(__DIR__.'/Fixtures/'.$fixture, $path);

        return $path;
    }

    private function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        foreach (array_diff(scandir($directory), ['.', '..']) as $item) {
            $path = $directory.DIRECTORY_SEPARATOR.$item;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
