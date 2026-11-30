---
title: kit:setup
weight: 1
---

Aplica la configuración base del proyecto.

```bash
php artisan kit:setup
```

Por defecto deja el proyecto en español (`es`, Faker en `es_PE`) y con la zona horaria `America/Lima`. Para otro idioma:

```bash
php artisan kit:setup --locale=en
```

Opciones disponibles:

| Opción | Descripción |
|---|---|
| `--locale=es` | Idioma por defecto |
| `--faker-locale=` | Idioma de Faker. Si no se indica: `es` → `es_PE`, `en` → `en_US`, `pt` → `pt_BR` |
| `--name=` | Valor de `APP_NAME`. Si no se indica y sigue siendo `Laravel`, usa el nombre de la carpeta |
| `--force` | Sobrescribe los archivos que ya existen |

## Cambios que aplica

### config/app.php

`timezone`, `locale` y `faker_locale`. La zona horaria se cambia en el archivo porque Laravel 13 no la lee del `.env`.

### .env y .env.example

```ini
APP_LOCALE=es
APP_FAKER_LOCALE=es_PE
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public
```

> [!WARNING]
> Con la cola en `database` necesitas un worker corriendo (`php artisan queue:work`). En local ya lo levanta `composer run dev`. Si tu servidor no tiene worker, usa `QUEUE_CONNECTION=sync`.

### API

Ejecuta `php artisan install:api` y agrega `HasApiTokens` al modelo `User`.

### Modelo User

Cambia los atributos `#[Fillable]` y `#[Hidden]` por las propiedades de siempre:

```php
protected $fillable = [
    'name',
    'email',
    'password',
];

protected $hidden = [
    'password',
    'remember_token',
];
```

### bootstrap/app.php

Deja `withExceptions` vacío y agrega `statefulApi()`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->statefulApi();
})
->withExceptions(function (Exceptions $exceptions): void {
    //
})->create();
```

### Archivos nuevos

```text
app/
  ├── Mixins/EloquentBuilderMixin.php
  ├── Models/PersonalAccessToken.php
  ├── Services/
  ├── helpers.php
lang/
  ├── app/es.json
```

`app/helpers.php` se registra en `autoload.files` de `composer.json`.

### AppServiceProvider

```php
public function boot(): void
{
    $this->registerSanctum();
    $this->registerPaginator();
    $this->registerResourceVerbs();
    $this->registerUrlForceScheme();
    $this->registerMixins();
    $this->registerTranslations();
    $this->registerPasswordDefaults();
}
```

Solo se reemplaza si es el que viene con Laravel. Si ya lo modificaste, el kit lo deja como está.

### storage:link

Crea el enlace `public/storage`.
