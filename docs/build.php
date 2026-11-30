<?php

/*
 * Builds the documentation site: content/{version}/*.md → public/{version}/*.html
 * with the PrettyDocs theme. Run it with "composer build" inside docs/.
 *
 * Content conventions (the same ones Spatie uses in its packages):
 *   - Every page has front matter with "title" and "weight" (order).
 *   - A sub-folder is a group of the sidebar; its _index.md gives its title and weight.
 *   - GitHub alerts (> [!NOTE], [!TIP], [!WARNING], [!CAUTION]) become callouts.
 */

require __DIR__.'/vendor/autoload.php';

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

$config = require __DIR__.'/config.php';
$contentPath = __DIR__.'/content';
$publicPath = __DIR__.'/public';

$environment = new Environment(['html_input' => 'allow', 'allow_unsafe_links' => false]);
$environment->addExtension(new CommonMarkCoreExtension);
$environment->addExtension(new GithubFlavoredMarkdownExtension);
$environment->addExtension(new FrontMatterExtension);
$converter = new MarkdownConverter($environment);

/*
|--------------------------------------------------------------------------
| Read the content
|--------------------------------------------------------------------------
*/

/**
 * @return array{matter: array<string, mixed>, html: string}
 */
function parse(MarkdownConverter $converter, string $file): array
{
    $result = $converter->convert((string) file_get_contents($file));
    $matter = $result instanceof RenderedContentWithFrontMatter ? (array) $result->getFrontMatter() : [];

    return ['matter' => $matter, 'html' => $result->getContent()];
}

function sortByWeight(array $items): array
{
    usort($items, fn ($a, $b) => [$a['weight'], $a['title']] <=> [$b['weight'], $b['title']]);

    return $items;
}

/**
 * Pages of a folder (without _index.md), sorted by weight.
 */
function pages(MarkdownConverter $converter, string $directory, string $version, string $group = ''): array
{
    $pages = [];

    foreach (glob($directory.'/*.md') as $file) {
        if (basename($file) === '_index.md') {
            continue;
        }

        $parsed = parse($converter, $file);
        $slug = basename($file, '.md');
        $path = ltrim("{$group}/{$slug}", '/');

        $pages[] = [
            'title' => $parsed['matter']['title'] ?? ucfirst(str_replace('-', ' ', $slug)),
            'weight' => $parsed['matter']['weight'] ?? 99,
            'icon' => $parsed['matter']['icon'] ?? null,
            'path' => $path,
            'url' => "{$version}/{$path}.html",
            'source' => "{$version}/{$path}.md",
            'file' => $file,
            'html' => $parsed['html'],
        ];
    }

    return sortByWeight($pages);
}

$versions = array_map('basename', glob($contentPath.'/*', GLOB_ONLYDIR));
usort($versions, fn ($a, $b) => version_compare(ltrim($b, 'v'), ltrim($a, 'v')));

if ($versions === []) {
    exit("No hay versiones en docs/content.\n");
}

$latest = $versions[0];
$site = [];

foreach ($versions as $version) {
    $directory = "{$contentPath}/{$version}";
    $groups = [];

    foreach (glob($directory.'/*', GLOB_ONLYDIR) as $folder) {
        $index = is_file("{$folder}/_index.md") ? parse($converter, "{$folder}/_index.md")['matter'] : [];
        $slug = basename($folder);

        $groups[] = [
            'title' => $index['title'] ?? ucfirst(str_replace('-', ' ', $slug)),
            'weight' => $index['weight'] ?? 99,
            'slug' => $slug,
            'pages' => pages($converter, $folder, $version, $slug),
        ];
    }

    $site[$version] = [
        'root' => pages($converter, $directory, $version),
        'groups' => sortByWeight($groups),
    ];
}

/*
|--------------------------------------------------------------------------
| Helpers for the templates
|--------------------------------------------------------------------------
*/

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Relative link from one page to another, so the site works in any folder
 * (GitHub Pages, a sub-folder of a server or opened from disk).
 */
function relative(string $from, string $to): string
{
    $depth = substr_count($from, '/');

    return str_repeat('../', $depth).$to;
}

function slug(string $text): string
{
    $text = strtolower(trim(strip_tags(html_entity_decode($text))));
    $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);

    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');
}

/**
 * Small touches on the HTML of a page: links between pages, GitHub alerts as
 * callouts, tables and anchors on the headings (like the laravel-modules docs).
 */
function decorate(string $html): string
{
    // Links between pages: "kit-setup.md#x" → "kit-setup.html#x".
    $html = preg_replace('/href="(?!https?:)([^"#]+)\.md(#[^"]*)?"/', 'href="$1.html$2"', $html);

    $callouts = [
        'NOTE' => ['info', 'fas fa-info-circle', 'Nota'],
        'TIP' => ['success', 'fas fa-thumbs-up', 'Consejo'],
        'IMPORTANT' => ['success', 'fas fa-thumbs-up', 'Importante'],
        'WARNING' => ['warning', 'fas fa-exclamation-circle', 'Atención'],
        'CAUTION' => ['danger', 'fas fa-exclamation-triangle', 'Cuidado'],
    ];

    $html = preg_replace_callback('/<blockquote>\s*<p>\[!(\w+)\]\s*(.*?)<\/blockquote>/s', function ($match) use ($callouts) {
        [$type, $icon, $title] = $callouts[strtoupper($match[1])] ?? $callouts['NOTE'];

        return '<div class="callout-block callout-'.$type.'"><div class="icon-holder"><i class="'.$icon.'"></i></div>'
            .'<div class="content"><h4 class="callout-title">'.$title.'</h4><p>'.$match[2].'</div></div>';
    }, $html);

    $html = str_replace('<table>', '<div class="table-responsive"><table class="table table-bordered">', $html);
    $html = str_replace('</table>', '</table></div>', $html);
    $html = str_replace('<pre><code>', '<pre><code class="language-none">', $html);

    $used = [];

    return (string) preg_replace_callback('/<h([23])>(.*?)<\/h\1>/s', function ($match) use (&$used) {
        $id = slug($match[2]) ?: 'seccion';

        for ($base = $id, $i = 2; isset($used[$id]); $i++) {
            $id = "{$base}-{$i}";
        }

        $used[$id] = true;

        return "<h{$match[1]} id=\"{$id}\">{$match[2]}<a href=\"#{$id}\" class=\"anchor-link\"></a></h{$match[1]}>";
    }, $html);
}

function render(string $template, array $data): string
{
    extract($data);
    ob_start();
    require __DIR__."/theme/{$template}.php";

    return (string) ob_get_clean();
}

function write(string $path, string $content): void
{
    global $written;

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    if (file_put_contents($path, $content) === false) {
        fwrite(STDERR, "✘ No se pudo escribir {$path}\n");
        exit(1);
    }

    $written[] = $path;
}

function copyDirectory(string $from, string $to): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $to.DIRECTORY_SEPARATOR.substr($item->getPathname(), strlen($from) + 1);
        $item->isDir() ? (is_dir($target) || mkdir($target, 0755, true)) : copy($item->getPathname(), $target);
    }
}

/**
 * Removes the pages of a previous build that no longer exist (a renamed or
 * deleted .md). The folder itself is kept, so a running server keeps serving it.
 *
 * @param  array<int, string>  $written
 */
function removeStalePages(string $directory, array $written): void
{
    if (! is_dir($directory)) {
        return;
    }

    $written = array_map(fn ($path) => realpath($path), $written);

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $item) {
        if ($item->getExtension() === 'html' && ! in_array($item->getRealPath(), $written, true)) {
            unlink($item->getPathname());
        }
    }
}

/*
|--------------------------------------------------------------------------
| Write the site
|--------------------------------------------------------------------------
*/

copyDirectory(__DIR__.'/theme/assets', $publicPath.'/assets');

$count = 0;
$written = [];

foreach ($site as $version => $tree) {
    // Reading order: pages without group first, then each group.
    $ordered = $tree['root'];

    foreach ($tree['groups'] as $group) {
        array_push($ordered, ...$group['pages']);
    }

    foreach ($ordered as $position => $page) {
        $group = null;

        foreach ($tree['groups'] as $candidate) {
            if (str_starts_with($page['path'], $candidate['slug'].'/')) {
                $group = $candidate;
            }
        }

        // The same page in every version, for the version selector.
        $alternates = [];

        foreach ($site as $other => $otherTree) {
            $match = null;

            foreach ([...$otherTree['root'], ...array_merge(...array_column($otherTree['groups'], 'pages') ?: [[]])] as $candidate) {
                if ($candidate['path'] === $page['path']) {
                    $match = $candidate['url'];
                }
            }

            $first = $otherTree['root'][0] ?? ($otherTree['groups'][0]['pages'][0] ?? null);
            $alternates[$other] = $match ?? $first['url'];
        }

        write("{$publicPath}/{$page['url']}", render('page', [
            'config' => $config,
            'page' => $page,
            'content' => decorate($page['html']),
            'tree' => $tree,
            'group' => $group,
            'version' => $version,
            'versions' => $versions,
            'latest' => $latest,
            'alternates' => $alternates,
            'previous' => $ordered[$position - 1] ?? null,
            'next' => $ordered[$position + 1] ?? null,
        ]));

        $count++;
    }

    // /v1/ opens the first page of the version.
    $first = $ordered[0];
    write("{$publicPath}/{$version}/index.html", render('redirect', ['to' => basename($first['url'])]));
}

// The root opens the first page of the latest version, like /laravel-modules does.
$start = $site[$latest]['root'][0] ?? $site[$latest]['groups'][0]['pages'][0];
write("{$publicPath}/index.html", render('redirect', ['to' => $start['url']]));

removeStalePages($publicPath, $written);

echo "✔ {$count} páginas generadas en docs/public (versiones: ".implode(', ', $versions).").\n";
