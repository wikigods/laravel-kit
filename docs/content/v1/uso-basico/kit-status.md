---
title: kit:status
weight: 5
---

Muestra si ya se aplicó `kit:setup` y el estado de cada feature, a partir de `kit.json`:

```bash
php artisan kit:status
```

```text
kit:setup .................................................. ✔ aplicado

+--------------+-------------+---------------------+-----------------------------------------+
| Feature      | Comando     | Estado              | Paquetes                                |
+--------------+-------------+---------------------+-----------------------------------------+
| core         | kit:install | ✔ 2026-11-30 10:05  | mews/purifier, intervention/image       |
| admin        | kit:install | disponible          | admin-lv, bootstrap, @popperjs/core +11 |
| captcha      | kit:add     | disponible          | anhskohbo/no-captcha                    |
+--------------+-------------+---------------------+-----------------------------------------+
```

La columna *Comando* indica con qué comando se instala cada feature.

## kit.json

Es el archivo donde el kit guarda lo que hizo. Súbelo al repositorio:

```json
{
    "setup": "2026-11-30 10:00:00",
    "features": {
        "core": {
            "installed_at": "2026-11-30 10:05:00",
            "packages": {
                "mews/purifier": "^3.4",
                "intervention/image": "^4.4"
            }
        }
    }
}
```
