# Changelog

Todos los cambios importantes de `laravel-kit` se documentan en este archivo.

## Next

## 1.3.0 - 2026-12-02

### Added

- Feature `sidebar` (marcado): [wikigods/laravel-sidebar](https://github.com/wikigods/laravel-sidebar) con la plantilla AdminLV y la vista `admin.partials._sidebar`. Necesita `admin`.
- Feature `assertions` (marcado): [wikigods/laravel-assertions](https://github.com/wikigods/laravel-assertions) en `require-dev`, con su trait en `tests/TestCase.php`.
- Feature opcional `installer` en `kit:add`: [wikigods/laravel-installer](https://github.com/wikigods/LaravelInstaller).
- `Feature::addsTrait()` para clases de `app/` y `tests/`.

### Changed

- La propiedad `Feature::$modelTraits` pasa a llamarse `$traits`.

### Fixed

- `PhpFile::removeTrait()` descolocaba la clase cuando el trait era el único.

## 1.2.1 - 2026-12-02

### Added

- Hook `beforeRemove()` en `Feature`, que se ejecuta en `kit:remove` antes de desinstalar los paquetes.

### Fixed

- `realtime` dejaba `BROADCAST_CONNECTION=reverb` sin las claves `REVERB_*` y cualquier comando de artisan fallaba con `Failed to create broadcaster for connection "reverb"`. Ahora crea las claves antes de activar la conexión y publica `config/reverb.php`.
- `BROADCAST_CONNECTION` quedaba repetido en el `.env` en Windows. `Env::set()` deja una sola línea por clave.
- `kit:install --only=realtime --force` ya no repite `configureEcho()` en `app.js`.
- `kit:remove realtime` devuelve `BROADCAST_CONNECTION` a `log` y quita Echo de `app.js`. Antes la aplicación dejaba de arrancar.

## 1.2.0 - 2026-11-30

### Added

- Comando `kit:update`: actualiza los paquetes de Composer y npm de los features instalados y del frontend base, dentro de sus restricciones. Opciones `--dry-run`, `--latest`, `--all`, `--composer` y `--npm`. Al terminar actualiza `kit.json`.

## 1.1.0 - 2026-11-30

### Added

- Frontend base en `kit:setup`: quita Tailwind e instala Bootstrap 5, Sass, Vue, axios y Font Awesome, con el `vite.config.js` de los proyectos y `resources/sass/app.scss`, `_variables.scss`, `resources/js/app.js` y `bootstrap.js`.
- Feature `frontend` (no marcado): sitio público en `site.scss` y `site.js`, agregados a `vite.config.js`.
- Features opcionales de frontend en `kit:add`: `calendar`, `dropzone`, `editor`, `quill`, `sortable`, `pwa` y `maps`.
- `Feature`: `replacesInFile()`, `appendsToFile()`, `addsViteInput()` y `addsVitePlugin()`. `kit:remove` los deshace.
- Utilidades `Block` y `ViteConfig`.
- Con pnpm 11, los scripts de compilación sin aprobar se agregan a `allowBuilds` en `pnpm-workspace.yaml` como `false`.

### Changed

- `admin` convierte `app.scss` y `bootstrap.js` del frontend base en los del panel (AdminLV, jQuery, Select2, SweetAlert2, Toastr, AirDatepicker).
- `data-tables` depende de `admin` y agrega DataTables a `bootstrap.js`.
- `auth` ejecuta `ui:auth` en vez de `ui bootstrap --auth`, para no pisar Vite ni Sass.
- Los paquetes de npm de los features se instalan en `devDependencies`, como en los proyectos.

## 1.0.1 - 2026-11-30

### Fixed

- `Env` leía el valor con el `\r` final en archivos `.env` con finales de línea de Windows (CRLF). `kit:setup` no reconocía `APP_NAME=Laravel` y la segunda ejecución volvía a escribir.
- Los tests fallaban en Windows: el repositorio fuerza ahora LF en todos los checkouts.

## 1.0.0 - 2026-11-30

### Added

- Comando `kit:setup`: zona horaria, idioma y drivers en `config/app.php` y `.env`, `install:api` con `HasApiTokens`, `$fillable` y `$hidden` tradicionales en `User`, `bootstrap/app.php` (`withExceptions` vacío y `statefulApi()`), `app/Services`, `app/Mixins`, `app/helpers.php`, `AppServiceProvider` base y `storage:link`. Opciones `--locale`, `--faker-locale`, `--name` y `--force`.
- Comando `kit:install` con `--all`, `--only=`, `--except=` y `--force`. Los features instalados se saltan.
- 16 features: `core`, `lang`, `auth`, `admin`, `permission`, `activity-log`, `breadcrumbs`, `data-tables`, `pdf`, `fpdi`, `excel`, `realtime`, `ai`, `dev-tools`, `testing` y `blueprint`.
- Comando `kit:add` para features opcionales: `ban`, `barcode`, `socialite`, `backup`, `csp`, `feed`, `sitemap`, `captcha` y `paratest`.
- Comando `kit:remove`: quita traits, alias de middleware, llamadas a seeders y stubs sin modificar, y desinstala los paquetes que no usa otro feature.
- Comando `kit:status`: estado de `kit:setup` y de cada feature según `kit.json`.
- Comando `kit:new`: `kit:setup` + `kit:install` con las opciones de ambos.
- Comando `kit:production`: agrega `protectDatabase()` (`DB::prohibitDestructiveCommands()`) al `AppServiceProvider`.
- Clase base `Feature` con API fluida para describir paquetes.
- Clases `Installer` y `Uninstaller`: un solo `composer require`/`remove` y un solo `pnpm`/`npm` por ejecución.
- Utilidades `Env`, `PhpFile`, `Composer`, `Npm`, `Manifest`, `Stub` y `Pristine`.
- Documentación con el tema PrettyDocs, publicada en GitHub Pages.
