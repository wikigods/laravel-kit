---
title: Instalación
weight: 3
---

Instala el paquete como dependencia de desarrollo:

```bash
composer require wikigods/laravel-kit --dev
```

El service provider se registra solo. Para ver los comandos disponibles:

```bash
php artisan list kit
```

Después ejecuta [kit:setup](uso-basico/kit-setup.md).

> [!NOTE]
> Va en `require-dev` porque solo se usa mientras configuras el proyecto. En producción puedes instalar con `composer install --no-dev` sin problema.
