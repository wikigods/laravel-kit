---
title: Utilidades
weight: 2
---

Las clases de `Wikigods\LaravelKit\Support` son las que modifican los archivos. Todas devuelven `true` si cambiaron algo, así que ejecutarlas dos veces no duplica nada.

## Env

```php
use Wikigods\LaravelKit\Support\Env;

$env = new Env(base_path('.env'));
$env->set('SESSION_DRIVER', 'file');
$env->save();
```

Si la variable existe la reemplaza, si está comentada (`# DB_DATABASE=`) la descomenta y si no existe la agrega al final.

## PhpFile

```php
use Wikigods\LaravelKit\Support\PhpFile;

$provider = new PhpFile(app_path('Providers/AppServiceProvider.php'));
$provider->addUse('Illuminate\Support\Facades\DB');
$provider->addBootCall('$this->protectDatabase();');
$provider->addMethod('protectDatabase', $code);
$provider->save();
```

También tiene `addTrait()`, `addProperty()`, `addToBlock()`, `addMiddlewareAliases()` y `removeUnusedUse()`, y sus inversos para `kit:remove`: `removeTrait()`, `removeMiddlewareAliases()` y `removeStatement()`.

## Composer y Npm

Ejecutan un solo `composer require` (o `pnpm add` / `npm install`) con los paquetes que faltan. `Npm::run()` resuelve el error de pnpm 11 con los scripts de compilación sin aprobar.

## Block y ViteConfig

`Block` agrega o quita un bloque de texto de un archivo (`bootstrap.js`, `app.scss`) sin duplicarlo, y hace reemplazos literales. `ViteConfig` agrega o quita entradas de `input` y plugins de `vite.config.js`.

## Manifest

Lee y escribe `kit.json`, donde se guarda cuándo se ejecutó `kit:setup` y qué features están instalados.

## Stub

Copia un stub reemplazando los placeholders `{{ namespace }}`, `{{ model }}`, etc. Si el archivo ya existe no lo toca, salvo con `force`.

## Pristine

Compara un archivo con el que trae Laravel 13 para saber si se puede reemplazar sin perder cambios.
