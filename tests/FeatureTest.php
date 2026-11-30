<?php

namespace Wikigods\LaravelKit\Tests;

use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Wikigods\LaravelKit\Feature;

class FeatureTest extends TestCase
{
    #[Test]
    public function it_collects_the_fluent_definition(): void
    {
        $feature = new class extends Feature
        {
            public function configure(): void
            {
                $this->name('permission')
                    ->preselected()
                    ->requires('spatie/laravel-permission', '^8.3')
                    ->requiresDev('laravel/dusk', '^8.7')
                    ->requiresNpm('select2', '^4.1')
                    ->publishesTags('permission-config', 'permission-migrations', 'permission-config')
                    ->addsTraitToModel('App\Models\User', 'Spatie\Permission\Traits\HasRoles')
                    ->addsTraitToModel('App\Models\User', 'Spatie\Permission\Traits\HasRoles')
                    ->registersMiddleware(['role' => 'RoleMiddleware'])
                    ->hasSeeder('RoleSeeder', 'PermissionSeeder')
                    ->runsCommand('lang:add', ['{locale}']);
            }
        };

        $this->assertSame('permission', $feature->name);
        $this->assertTrue($feature->preselected);
        $this->assertFalse($feature->always);
        $this->assertSame(['spatie/laravel-permission' => '^8.3'], $feature->packages);
        $this->assertSame(['laravel/dusk' => '^8.7'], $feature->devPackages);
        $this->assertSame(['select2' => '^4.1'], $feature->npmPackages);
        $this->assertSame(['permission-config', 'permission-migrations'], $feature->publishTags);
        $this->assertCount(1, $feature->modelTraits);
        $this->assertSame(['RoleSeeder', 'PermissionSeeder'], $feature->seeders);
        $this->assertSame('lang:add', $feature->commands[0]['command']);
    }

    #[Test]
    public function it_rejects_unconstrained_versions(): void
    {
        $this->expectException(LogicException::class);

        new class extends Feature
        {
            public function configure(): void
            {
                $this->name('bad')->requires('vendor/package', '*');
            }
        };
    }

    #[Test]
    public function it_requires_a_name(): void
    {
        $this->expectException(LogicException::class);

        new class extends Feature
        {
            public function configure(): void
            {
                //
            }
        };
    }
}
