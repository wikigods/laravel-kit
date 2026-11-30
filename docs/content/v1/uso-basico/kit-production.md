---
title: kit:production
weight: 7
---

Mientras el proyecto está en desarrollo, aunque ya esté en el servidor, seguimos usando `migrate:fresh --seed`. Por eso `kit:setup` no bloquea esos comandos. Cuando el proyecto pasa a producción de verdad:

```bash
php artisan kit:production
```

Agrega esto a tu `AppServiceProvider`:

```php
public function boot(): void
{
    // ...
    $this->protectDatabase();
}

/**
 * Blocks migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback and db:wipe.
 */
private function protectDatabase(): void
{
    DB::prohibitDestructiveCommands($this->app->isProduction());
}
```

También agrega el `use Illuminate\Support\Facades\DB;` si no está.

A partir de ahí, con `APP_ENV=production`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback` y `db:wipe` se niegan a ejecutarse. En local siguen funcionando.

Si lo ejecutas otra vez y el método ya existe, no cambia nada.
