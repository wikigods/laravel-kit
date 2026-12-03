---
title: kit:add
weight: 3
---

Hay paquetes que solo usamos en algunos proyectos. No salen en `kit:install`; se instalan por nombre:

```bash
php artisan kit:add captcha sitemap
```

Sin nombres muestra un menú para elegirlos.

| Feature | Paquete | Al instalar |
|---|---|---|
| `ban` | mchev/banhammer | Publica la configuración y las migraciones |
| `barcode` | milon/barcode | — |
| `socialite` | laravel/socialite | Agrega el proveedor `github` a `config/services.php` y sus variables al `.env` |
| `backup` | spatie/laravel-backup | Publica la configuración |
| `csp` | spatie/laravel-csp | Publica la configuración |
| `feed` | spatie/laravel-feed | Publica la configuración |
| `sitemap` | spatie/laravel-sitemap | Publica la configuración |
| `captcha` | anhskohbo/no-captcha | Publica la configuración y agrega `NOCAPTCHA_SECRET` y `NOCAPTCHA_SITEKEY` al `.env` |
| `installer` | wikigods/laravel-installer | Publica la configuración, agrega `INSTALLER_TOKEN` e `INSTALLER_UPDATER_ENABLED` al `.env` y `/storage/installed` al `.gitignore` |
| `paratest` | brianium/paratest | Se instala en `require-dev` |

### Frontend

| Feature | Paquete | Al instalar |
|---|---|---|
| `calendar` | fullcalendar | — |
| `dropzone` | dropzone | Importa `dropzone.css` en `bootstrap.js` |
| `editor` | ckeditor5 | — |
| `quill` | quill | — |
| `sortable` | sortablejs | — |
| `pwa` | vite-plugin-pwa, workbox-window, workbox-build | Agrega `VitePWA` a `vite.config.js` y crea `resources/js/sw.js` |
| `maps` | @googlemaps/js-api-loader | Agrega `VITE_GOOGLE_MAPS_KEY` al `.env` |

Igual que `kit:install`, los que ya están instalados se saltan. Usa `--force` para reinstalarlos.

Las variables del `.env` solo se agregan si no existen, así que no se pisan los valores que ya pusiste.

## Al terminar

- **ban**: agrega el trait `Bannable` a los modelos que se puedan banear.
- **installer**: abre `/install`. En un servidor público define `INSTALLER_TOKEN` en el `.env` y entra con `/install?token=...`; sin token, cualquiera puede usar el instalador hasta que la aplicación esté instalada.
- **backup**: programa `backup:run` y `backup:clean` en `routes/console.php`.
- **socialite**: agrega en `config/services.php` los proveedores que uses además de GitHub.
- **pwa**: sirve `public/build/sw.js` en `/sw.js` con una ruta y completa el nombre, colores e íconos del manifest en `vite.config.js`.
