<?php

namespace Wikigods\LaravelKit\Features\Optional;

use Wikigods\LaravelKit\Feature;

/**
 * Installable app, like safework: the service worker is built with Vite
 * from resources/js/sw.js and Laravel has to serve it at /sw.js.
 */
class PwaFeature extends Feature
{
    public function configure(): void
    {
        $this->name('pwa')
            ->description('App instalable (PWA) con vite-plugin-pwa y un service worker')
            ->requiresNpmDev('vite-plugin-pwa', '^2.0.0')
            ->requiresNpmDev('workbox-window', '^7.4.1')
            ->requiresNpmDev('workbox-build', '^7.4.1')
            ->hasStubs('pwa')
            ->addsVitePlugin("import { VitePWA } from 'vite-plugin-pwa';", self::PLUGIN)
            ->notes(
                'pwa: sirve public/build/sw.js en /sw.js con una ruta (el scope tiene que ser /).',
                'pwa: cambia el nombre, los colores y agrega los íconos en el manifest de vite.config.js.',
            );
    }

    private const string PLUGIN = <<<'JS'
                VitePWA({
                    strategies: 'injectManifest',
                    srcDir: 'resources/js',
                    filename: 'sw.js',
                    injectRegister: false,
                    scope: '/',
                    manifestFilename: 'manifest.webmanifest',
                    manifest: {
                        id: '/',
                        name: 'Laravel',
                        short_name: 'Laravel',
                        lang: 'es',
                        start_url: '/admin',
                        scope: '/',
                        display: 'standalone',
                        background_color: '#ffffff',
                        theme_color: '#343a40',
                        icons: [],
                    },
                    injectManifest: {
                        globPatterns: ['**/*.{js,css,woff2}'],
                        globIgnores: ['sw.js'],
                        rollupFormat: 'iife',
                    },
                })
        JS;
}
