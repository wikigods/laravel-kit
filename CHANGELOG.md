# Changelog

Todos los cambios importantes de `laravel-kit` se documentan en este archivo.

## Next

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
