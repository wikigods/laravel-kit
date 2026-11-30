---
title: Introducción
weight: 1
---

`wikigods/laravel-kit` es un paquete para dejar listo un proyecto Laravel recién instalado: los ajustes que siempre hacemos (idioma, zona horaria, drivers, API, provider base) y los paquetes que usamos en casi todos los proyectos.

No es un esqueleto. Instalas Laravel como siempre y el kit aplica los cambios encima:

```bash
laravel new blog
cd blog
composer require wikigods/laravel-kit --dev
php artisan kit:setup
```

Puedes ejecutar los comandos las veces que quieras: si algo ya está hecho, lo salta. Los archivos que ya modificaste no se sobrescriben a menos que uses `--force`.

Comandos:

| Comando | |
|---|---|
| [kit:setup](uso-basico/kit-setup.md) | Configuración base del proyecto |
| [kit:install](uso-basico/kit-install.md) | Paquetes que usamos en casi todos los proyectos |
| [kit:add](uso-basico/kit-add.md) | Paquetes opcionales, por nombre |
| [kit:new](uso-basico/kit-new.md) | `kit:setup` + `kit:install` |
| [kit:status](uso-basico/kit-status.md) | Qué está instalado |
| [kit:remove](uso-basico/kit-remove.md) | Quita features instalados |
| [kit:update](uso-basico/kit-update.md) | Actualiza los paquetes de Composer y npm |
| [kit:production](uso-basico/kit-production.md) | Código para producción |

> [!IMPORTANT]
> Todo lo que genera el kit queda en tu proyecto. Puedes quitar el paquete cuando termines y la aplicación sigue funcionando igual.

La idea viene de [spatie/laravel-package-tools](https://github.com/spatie/laravel-package-tools): cada grupo de paquetes se describe con una clase y una API fluida. Ver [Crear un feature](avanzado/crear-un-feature.md).
