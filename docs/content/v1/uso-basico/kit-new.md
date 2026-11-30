---
title: kit:new
weight: 4
---

Ejecuta `kit:setup` y después `kit:install` en un solo paso:

```bash
php artisan kit:new
```

Acepta las opciones de los dos comandos:

```bash
php artisan kit:new --locale=en --name="Safe Work" --only=permission,excel
```

| Opción | Pasa a |
|---|---|
| `--locale=`, `--faker-locale=`, `--name=` | `kit:setup` |
| `--all`, `--only=`, `--except=` | `kit:install` |
| `--force` | los dos |

Si `kit:setup` falla, `kit:install` no se ejecuta.
