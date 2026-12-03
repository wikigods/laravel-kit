---
title: Crear un feature
weight: 1
---

Un feature es una clase que extiende `Wikigods\LaravelKit\Feature`. En `configure()` describes qué instala y qué cambia:

```php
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
                'use Spatie\Permission\Models\Role;' => 'use App\Models\Role;',
            ])
            ->hasStubs('permission')
            ->addsTraitToModel('App\Models\User', 'Spatie\Permission\Traits\HasRoles')
            ->registersMiddleware([
                'role' => 'Spatie\Permission\Middleware\RoleMiddleware',
            ])
            ->hasSeeder('PermissionSeeder', 'RoleSeeder');
    }
}
```

Para que aparezca en `kit:install`, agrégalo a `Kit::features()`.

## Métodos

| Método | |
|---|---|
| `name()` | Nombre en kebab-case. Obligatorio |
| `description()` | Texto que se muestra en el menú |
| `always()` | Se instala siempre |
| `preselected()` | Viene marcado en el menú |
| `requires($paquete, $version)` | Paquete de Composer |
| `requiresDev($paquete, $version)` | Paquete de Composer en `require-dev` |
| `requiresNpm($paquete, $version)` | Paquete de npm |
| `requiresNpmDev($paquete, $version)` | Paquete de npm en `devDependencies` |
| `dependsOn(...$features)` | Otros features que se instalan antes |
| `publishesTags(...$tags)` | `vendor:publish --tag=` |
| `publishesProvider($provider, $tag)` | `vendor:publish --provider=` (y `--tag=` si se indica) |
| `hasConfigOverrides($archivo, $reemplazos)` | Reemplazos literales en un archivo de `config/` |
| `replacesInFile($archivo, $reemplazos)` | Reemplazos literales en cualquier archivo del proyecto |
| `appendsToFile($archivo, $bloque)` | Agrega un bloque al final de un archivo, una sola vez |
| `addsViteInput(...$entradas)` | Entradas en `laravel({ input: [...] })` |
| `addsVitePlugin($import, $plugin)` | Plugin en `vite.config.js` con su import |
| `hasStubs($carpeta)` | Copia `stubs/features/{carpeta}` al proyecto |
| `addsTraitToModel($modelo, $trait)` | Trait que agrega a un modelo |
| `addsTrait($clase, $trait)` | Lo mismo en cualquier clase de `app/` o `tests/` |
| `appendsToEnv($variables)` | Variables para el `.env` (solo las que faltan) |
| `registersMiddleware($alias)` | Alias de middleware en `bootstrap/app.php` |
| `hasSeeder(...$seeders)` | Seeders que se llaman desde `DatabaseSeeder` |
| `runsCommand($comando, $argumentos)` | Comando de artisan. `{locale}` se cambia por el idioma del proyecto |
| `notes(...$lineas)` | Pasos manuales que se muestran al terminar |

Las versiones tienen que llevar restricción. `requires('vendor/paquete', '*')` lanza una excepción.

`hasConfigOverrides()` reemplaza texto y no claves porque hay configuraciones con puntos en el nombre de la clave:

```php
->hasConfigOverrides('purifier.php', [
    "'AutoFormat.AutoParagraph' => true," => "'AutoFormat.AutoParagraph' => false,",
])
```

Todo lo que hacen estos métodos lo deshace `kit:remove`.

## Stubs

La carpeta de `hasStubs()` refleja la estructura del proyecto. Cada archivo termina en `.stub`:

```text
stubs/features/permission/
  ├── app/Models/Role.php.stub
  ├── app/Models/Permission.php.stub
  ├── database/seeders/PermissionSeeder.php.stub
  ├── database/seeders/RoleSeeder.php.stub
```

Si el archivo ya existe en el proyecto no se toca, salvo con `--force`.

## Hooks

Para lo que no cubren los métodos anteriores, sobrescribe `beforeInstall()`, `afterInstall()` o `beforeRemove()` (este último lo ejecuta `kit:remove` antes de desinstalar los paquetes). Reciben el `Context` con la ruta del proyecto y las opciones:

```php
use Wikigods\LaravelKit\Context;

public function afterInstall(Context $context): void
{
    $context->artisan(['migrate', '--force']);
}
```
