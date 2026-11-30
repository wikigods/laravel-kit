<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class PermissionFeature extends Feature
{
    public function configure(): void
    {
        $this->name('permission')
            ->description('Roles y permisos con spatie/laravel-permission')
            ->preselected()
            ->requires('spatie/laravel-permission', '^8.3')
            ->publishesTags('permission-config', 'permission-migrations')
            ->hasConfigOverrides('permission.php', [
                'use Spatie\Permission\Models\Permission;' => 'use App\Models\Permission;',
                'use Spatie\Permission\Models\Role;' => 'use App\Models\Role;',
            ])
            ->hasStubs('permission')
            ->addsTraitToModel('App\Models\User', 'Spatie\Permission\Traits\HasRoles')
            ->registersMiddleware([
                'role' => 'Spatie\Permission\Middleware\RoleMiddleware',
                'permission' => 'Spatie\Permission\Middleware\PermissionMiddleware',
                'role_or_permission' => 'Spatie\Permission\Middleware\RoleOrPermissionMiddleware',
            ])
            ->hasSeeder('PermissionSeeder', 'RoleSeeder');
    }
}
