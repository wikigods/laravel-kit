# Laravel-Kit

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wikigods/laravel-kit.svg?style=flat-square)](https://packagist.org/packages/wikigods/laravel-kit)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Tests](https://img.shields.io/github/actions/workflow/status/wikigods/laravel-kit/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/wikigods/laravel-kit/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/wikigods/laravel-kit.svg?style=flat-square)](https://packagist.org/packages/wikigods/laravel-kit)

| **Laravel** | **laravel-kit** |
|---|---|
| 13.x | ^1.0 |

`wikigods/laravel-kit` es un paquete para dejar listo un proyecto Laravel recién instalado: los ajustes que siempre hacemos a mano (idioma, zona horaria, drivers, API, provider base) y los paquetes que usamos en casi todos los proyectos.

No es un esqueleto. Instalas Laravel como siempre y el kit aplica los cambios encima. Los comandos se pueden ejecutar varias veces: lo que ya está hecho se salta y los archivos que modificaste no se tocan sin `--force`.

## Install

Instala el paquete con Composer como dependencia de desarrollo:

``` bash
composer require wikigods/laravel-kit --dev
```

El service provider se registra automáticamente.

Después aplica la configuración base:

``` bash
php artisan kit:setup
```

Por defecto deja el proyecto en español, con la zona horaria `America/Lima` y Bootstrap 5 + Sass + Vue en lugar de Tailwind. Para otro idioma:

``` bash
php artisan kit:setup --locale=en
```

Y los paquetes:

``` bash
php artisan kit:install
```

Muestra un menú con los features que usamos en casi todos los proyectos ya marcados (panel admin con AdminLV, menú lateral, permisos, breadcrumbs, DataTables, Excel, Reverb...). También acepta `--all`, `--only=` y `--except=`.

Los paquetes que solo se usan en algunos proyectos se instalan por nombre:

``` bash
php artisan kit:add captcha sitemap calendar pwa
```

Otros comandos:

| Comando | |
|---|---|
| `kit:new` | `kit:setup` + `kit:install` en un paso |
| `kit:status` | Qué features están instalados |
| `kit:remove` | Quita features: sus paquetes y el código que agregó el kit |
| `kit:update` | Actualiza los paquetes de Composer y npm (`--dry-run`, `--latest`, `--all`) |
| `kit:production` | Bloquea `migrate:fresh` y demás comandos destructivos en producción |

**Tip: todo lo que genera el kit queda en tu proyecto, así que en producción puedes instalar con `composer install --no-dev`.**

## Documentation

La documentación completa está en [https://wikigods.github.io/laravel-kit/](https://wikigods.github.io/laravel-kit/).

## Testing

``` bash
composer test
```

## Changelog

Revisa el [CHANGELOG](CHANGELOG.md) para ver los cambios de cada versión.

## Credits

- [wikigods](https://github.com/wikigods)
- [All Contributors](../../contributors)

La documentación usa el tema [PrettyDocs](https://github.com/xriley/PrettyDocs-Theme) de Xiaoying Riley.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
