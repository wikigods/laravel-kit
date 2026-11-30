# Documentación de Laravel Kit

Sitio estático con el tema [PrettyDocs](https://github.com/xriley/PrettyDocs-Theme) de Xiaoying Riley, con el mismo esquema de [la documentación de laravel-modules](https://nwidart.com/laravel-modules/v6/introduction): páginas en Markdown, separadas por versión y con un menú lateral agrupado.

## Generar y ver

```bash
cd docs
composer install
composer serve      # genera public/ y lo sirve en http://localhost:8080
composer build      # solo genera public/
```

## Escribir páginas

```
docs/content/
└── v1/                       # una carpeta por versión (la más alta es la actual)
    ├── introduccion.md       # páginas sin grupo: arriba del menú (la primera es la portada)
    ├── uso-basico/           # un grupo del menú
    │   ├── _index.md         # título y orden del grupo
    │   └── kit-setup.md
    └── avanzado/
```

Cada página empieza con front matter:

```markdown
---
title: kit:setup
weight: 1            # orden dentro de su grupo
---
```

- Los `##` y `###` tienen ancla (`#`) al pasar el ratón.
- Enlaces entre páginas con su `.md`: `[kit:setup](uso-basico/kit-setup.md)`.
- Avisos con la sintaxis de GitHub: `> [!NOTE]`, `> [!TIP]`, `> [!IMPORTANT]`, `> [!WARNING]`, `> [!CAUTION]`.
- Nueva versión: copia `content/v1` como `content/v2`. El selector de versión aparece solo.

Nombre, color, repositorio y enlace de la flecha del header: [config.php](config.php).

## Publicar en GitHub Pages

El workflow [.github/workflows/docs.yml](../.github/workflows/docs.yml) genera el sitio y lo publica en cada push a `main` que toque `docs/`. Una sola vez, en el repositorio: **Settings → Pages → Source: GitHub Actions**.

## Licencia del tema

PrettyDocs es gratuito **siempre que se mantenga el enlace de atribución del pie de página** (el `<footer>` de `theme/page.php`). Para quitarlo hay que comprar la licencia comercial en [themes.3rdwavemedia.com](https://themes.3rdwavemedia.com/).
