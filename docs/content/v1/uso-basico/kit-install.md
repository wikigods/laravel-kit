---
title: kit:install
weight: 2
---

Instala los paquetes del proyecto. Cada grupo de paquetes es un *feature*.

```bash
php artisan kit:install
```

Sin opciones muestra un menú con los features que usamos en casi todos los proyectos ya marcados. También puedes indicarlos directamente:

```bash
php artisan kit:install --all
php artisan kit:install --only=permission,excel
php artisan kit:install --except=realtime,testing
```

Con `--no-interaction` y sin opciones instala los que vienen marcados.

## Features

| Feature | Paquetes | Marcado |
|---|---|---|
| `core` | mews/purifier, intervention/image | siempre |
| `lang` | laravel-lang/common | siempre |
| `auth` | laravel/ui | sí |
| `admin` | admin-lv, bootstrap, jquery, select2, sweetalert2, toastr, chart.js, vue | sí |
| `permission` | spatie/laravel-permission | sí |
| `activity-log` | spatie/laravel-activitylog | sí |
| `breadcrumbs` | diglactic/laravel-breadcrumbs | sí |
| `data-tables` | yajra/laravel-datatables-oracle, datatables.net-bs5 | sí |
| `pdf` | barryvdh/laravel-dompdf | sí |
| `fpdi` | setasign/fpdf, setasign/fpdi | no |
| `excel` | maatwebsite/excel | sí |
| `realtime` | laravel/reverb, laravel-echo, pusher-js | sí |
| `ai` | laravel/ai | no |
| `dev-tools` | barryvdh/laravel-debugbar, laravel/boost | sí |
| `testing` | laravel/dusk | sí |
| `blueprint` | laravel-shift/blueprint | sí |

## Qué hace cada uno

Además de instalar los paquetes:

- **core**: publica `config/purifier.php` con `AutoFormat.AutoParagraph` y `AutoFormat.RemoveEmpty` en `false`.
- **lang**: ejecuta `lang:add` con el idioma del proyecto.
- **auth**: ejecuta `ui bootstrap --auth`.
- **permission**: publica la configuración y la migración, crea `App\Models\Role` y `App\Models\Permission`, apunta la configuración a esos modelos, agrega `HasRoles` a `User`, registra los alias `role`, `permission` y `role_or_permission`, y crea `PermissionSeeder` y `RoleSeeder` (llamados desde `DatabaseSeeder`).
- **activity-log**: publica la configuración y las migraciones.
- **breadcrumbs**: publica la configuración con la vista `admin.partials._breadcrumbs`, crea esa vista y `routes/breadcrumbs.php`.
- **data-tables**, **pdf**, **excel**: publican su configuración.
- **realtime**: ejecuta `install:broadcasting --reverb`.
- **testing**: ejecuta `dusk:install`.

Los paquetes de Composer se instalan con un solo `composer require` (y otro con `--dev`), y los de npm con un solo `pnpm add` o `npm install`.

## Ejecutarlo de nuevo

Los features instalados quedan registrados en `kit.json` y la próxima vez se saltan:

```text
core ............................................ ⏭ ya instalado
lang ............................................ ⏭ ya instalado
permission ...................................... ⏭ ya instalado
```

Para reinstalarlos usa `--force`. También sobrescribe los archivos que crea el feature, como los modelos `Role` y `Permission`.

> [!NOTE]
> El comando no ejecuta las migraciones. Cuando termine:
>
> `php artisan migrate`

## Al terminar

Algunos features necesitan un paso más que no se puede automatizar, y se muestra al final:

- **dev-tools**: `php artisan boost:install`, para elegir tu editor y agentes.
- **activity-log**: agrega el trait `LogsActivity` a los modelos que quieras registrar.
