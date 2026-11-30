---
title: kit:remove
weight: 6
---

Quita features instalados:

```bash
php artisan kit:remove permission
```

Pide confirmación antes de desinstalar. En CI o scripts usa `--force`:

```bash
php artisan kit:remove permission excel --force
```

## Qué deshace

- Quita los traits que agregó a los modelos (`HasRoles` en `User`) y sus imports.
- Quita los alias de middleware de `bootstrap/app.php`. Si `$middleware->alias([...])` queda vacío, lo borra.
- Quita las llamadas a sus seeders de `DatabaseSeeder`.
- Borra los archivos que copió (modelos, seeders, vistas) **si siguen como los dejó el kit**. Los que modificaste se quedan.
- Desinstala sus paquetes con `composer remove` y `pnpm remove` / `npm uninstall`. Los paquetes que usa otro feature instalado no se tocan: si quitas `admin` y tienes `auth`, `bootstrap` se queda.

## Qué no deshace

- Los archivos publicados en `config/`.
- Las migraciones publicadas. Si ya migraste, crea una migración que borre sus tablas.
- Lo que generaron sus comandos: las vistas de `ui bootstrap --auth`, `tests/Browser` de Dusk, los archivos de `lang/`...
- Las variables que agregó al `.env`.

> [!WARNING]
> `core` y `lang` no se pueden quitar: el kit los instala siempre.
