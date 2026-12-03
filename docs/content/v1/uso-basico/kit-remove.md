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
- Quita los bloques que agregó a `bootstrap.js` y deshace los reemplazos en archivos: si quitas `admin`, `app.scss` vuelve a importar Bootstrap.
- Quita sus entradas y plugins de `vite.config.js`.
- Borra los archivos que copió (modelos, seeders, vistas) **si siguen como los dejó el kit**. Los que modificaste se quedan.
- Desinstala sus paquetes con `composer remove` y `pnpm remove` / `npm uninstall`. Los paquetes que usa otro feature instalado no se tocan: por ejemplo, los paquetes base del frontend nunca se tocan.

## Qué no deshace

- Los archivos publicados en `config/`.
- Las migraciones publicadas. Si ya migraste, crea una migración que borre sus tablas.
- Lo que generaron sus comandos: las vistas de `ui:auth`, `tests/Browser` de Dusk, los archivos de `lang/`...
- Las variables que agregó al `.env`. La excepción es `realtime`: `BROADCAST_CONNECTION` vuelve a `log`, porque sin Reverb la aplicación no arrancaría.

> [!WARNING]
> `core` y `lang` no se pueden quitar: el kit los instala siempre.
