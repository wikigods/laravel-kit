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
| `admin` | admin-lv, jquery, select2, sweetalert2, toastr, air-datepicker, chart.js | sí |
| `sidebar` | wikigods/laravel-sidebar (necesita `admin`) | sí |
| `frontend` | — (sitio público con Bootstrap y Vue) | no |
| `permission` | spatie/laravel-permission | sí |
| `activity-log` | spatie/laravel-activitylog | sí |
| `breadcrumbs` | diglactic/laravel-breadcrumbs | sí |
| `data-tables` | yajra/laravel-datatables-oracle, datatables.net-bs5 (necesita `admin`) | sí |
| `pdf` | barryvdh/laravel-dompdf | sí |
| `fpdi` | setasign/fpdf, setasign/fpdi | no |
| `excel` | maatwebsite/excel | sí |
| `realtime` | laravel/reverb, laravel-echo, pusher-js | sí |
| `ai` | laravel/ai | no |
| `dev-tools` | barryvdh/laravel-debugbar, laravel/boost | sí |
| `testing` | laravel/dusk | sí |
| `assertions` | wikigods/laravel-assertions | sí |
| `blueprint` | laravel-shift/blueprint | sí |

## Qué hace cada uno

Además de instalar los paquetes:

- **core**: publica `config/purifier.php` con `AutoFormat.AutoParagraph` y `AutoFormat.RemoveEmpty` en `false`.
- **lang**: ejecuta `lang:add` con el idioma del proyecto.
- **auth**: ejecuta `ui:auth` (vistas, controladores y rutas). No toca Vite ni Sass: eso ya lo dejó `kit:setup`.
- **admin**: convierte `app.scss` y `bootstrap.js` del frontend base en los del panel. Cambia el `@import` de Bootstrap por los CSS de AdminLV y agrega a `bootstrap.js` jQuery, AdminLV, SweetAlert2, Toastr, AirDatepicker, `window.select2()` y los formularios `data-submit-once`.
- **sidebar**: ejecuta `sidebar:install` con la plantilla AdminLV, que crea `app/Sidebars/AdminSidebar.php` y `config/sidebar.php`, y agrega la vista `admin/partials/_sidebar.blade.php`. Si ya existen, no los toca.
- **frontend**: crea `resources/sass/site.scss` y `resources/js/site.js` para el sitio público y los agrega a `input` de `vite.config.js`.
- **permission**: publica la configuración y la migración, crea `App\Models\Role` y `App\Models\Permission`, apunta la configuración a esos modelos, agrega `HasRoles` a `User`, registra los alias `role`, `permission` y `role_or_permission`, y crea `PermissionSeeder` y `RoleSeeder` (llamados desde `DatabaseSeeder`).
- **activity-log**: publica la configuración y las migraciones.
- **breadcrumbs**: publica la configuración con la vista `admin.partials._breadcrumbs`, crea esa vista y `routes/breadcrumbs.php`.
- **data-tables**: publica la configuración y agrega DataTables a `bootstrap.js` (después del bloque de `admin`).
- **pdf**, **excel**: publican su configuración.
- **realtime**: crea las claves `REVERB_*` en el `.env`, publica `config/reverb.php` y ejecuta `install:broadcasting --reverb`. El servidor de WebSockets se levanta con `php artisan reverb:start`.
- **testing**: ejecuta `dusk:install`.
- **assertions**: agrega el trait `LaravelAssertions` a `tests/TestCase.php`.

Los paquetes de Composer se instalan con un solo `composer require` (y otro con `--dev`), y los de npm con un solo `pnpm add -D` o `npm install --save-dev`.

El panel usa `app.scss` y `app.js`, que es lo que cargan las vistas de `ui:auth`. El sitio público, si lo agregas, va en `site.scss` y `site.js`.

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
- **sidebar**: agrega el middleware a las rutas del panel, `Route::middleware(['auth', 'sidebar'])`, e incluye la vista en tu layout con `@include('admin.partials._sidebar')`. El menú se define en `app/Sidebars/AdminSidebar.php`.
- **activity-log**: agrega el trait `LogsActivity` a los modelos que quieras registrar.
