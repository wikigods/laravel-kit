---
title: kit:update
weight: 7
---

Actualiza los paquetes de Composer y npm de los features instalados, además de los del frontend base:

```bash
php artisan kit:update
```

Por defecto respeta las restricciones de `composer.json` y `package.json`: `^8.3` sube hasta la última 8.x. Es lo seguro.

## Opciones

| Opción | |
|---|---|
| `--dry-run` | Solo muestra qué paquetes están desactualizados (`composer outdated`, `pnpm outdated`) |
| `--latest` | Sube también de versión mayor y reescribe la restricción (`^8.3` → `^9.0`) |
| `--all` | Todos los paquetes del proyecto, no solo los del kit |
| `--composer` | Solo Composer |
| `--npm` | Solo npm / pnpm |

Antes de actualizar, revisa qué cambia:

```bash
php artisan kit:update --dry-run
```

Para pasar todo el proyecto a las últimas versiones:

```bash
php artisan kit:update --all --latest
```

> [!WARNING]
> Con `--latest` puede haber cambios de versión mayor. Revisa el changelog de cada paquete y ejecuta los tests antes de subir los cambios.

## Qué ejecuta

| | Composer | pnpm | npm |
|---|---|---|---|
| Por defecto | `composer update paquetes -W` | `pnpm update paquetes` | `npm update paquetes` |
| `--latest` | `composer require paquetes -W` | `pnpm update --latest paquetes` | `npm install paquete@latest` |
| `--all` | `composer update -W` | `pnpm update` | `npm update` |

Al terminar, `kit.json` guarda las nuevas restricciones de cada feature.
