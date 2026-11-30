<?php
/**
 * A documentation page, laid out like the laravel-modules docs: header with
 * the version selector, sidebar with every page of the version, content with
 * the "Editar en GitHub" link and previous/next links.
 */
$root = str_repeat('../', substr_count($page['url'], '/'));
$link = fn (string $url) => relative($page['url'], $url);
$isCurrent = fn (array $entry) => $entry['url'] === $page['url'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page['title']) ?> | <?= e($config['name']) ?></title>
    <meta name="description" content="<?= e($config['description']) ?>">
    <link rel="shortcut icon" href="<?= $root ?>assets/favicon.ico">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300italic,400italic,600italic,700italic,800italic,400,300,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="<?= $root ?>assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= $root ?>assets/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $root ?>assets/plugins/prism/prism.css">
    <link rel="stylesheet" href="<?= $root ?>assets/plugins/elegant_font/css/style.css">
    <link rel="stylesheet" href="<?= $root ?>assets/css/styles.css">
    <link rel="stylesheet" href="<?= $root ?>assets/css/kit.css">
</head>
<body class="body-<?= e($config['color']) ?>">
<div class="page-wrapper">
    <header id="header" class="header">
        <div class="container">
            <div class="kit-branding">
                <h1 class="logo">
                    <a href="<?= e($config['home']) ?>" class="kit-back" title="Volver al inicio"><i class="fas fa-angle-left"></i></a>
                    <a href="<?= $root ?>index.html">
                        <span aria-hidden="true" class="icon_documents_alt icon"></span>
                        <span class="text-highlight"><?= e($config['name']) ?></span>
                    </a>
                </h1>
                <div class="btn-group kit-version">
                    <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <?= e($version) ?>
                    </button>
                    <ul class="dropdown-menu">
                        <?php foreach ($versions as $item): ?>
                            <li><a class="dropdown-item<?= $item === $version ? ' active' : '' ?>" href="<?= e($link($alternates[$item])) ?>"><?= e($item) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <a class="kit-github" href="<?= e($config['repository']) ?>" target="_blank" title="GitHub"><i class="fab fa-github"></i></a>
            </div>
        </div>
    </header>

    <div class="doc-wrapper">
        <div class="container">
            <div class="row doc-body">
                <div class="col-md-3">
                    <nav id="doc-nav">
                        <ul class="nav doc-menu flex-column">
                            <li>
                                <ul class="nav doc-sub-menu flex-column">
                                    <?php foreach ($tree['root'] as $entry): ?>
                                        <li class="<?= $isCurrent($entry) ? 'active' : '' ?>"><a href="<?= e($link($entry['url'])) ?>"><?= e($entry['title']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                            <?php foreach ($tree['groups'] as $section): ?>
                                <li class="<?= $group && $group['slug'] === $section['slug'] ? 'active' : '' ?>">
                                    <a><?= e($section['title']) ?></a>
                                    <ul class="nav doc-sub-menu flex-column">
                                        <?php foreach ($section['pages'] as $entry): ?>
                                            <li class="<?= $isCurrent($entry) ? 'active' : '' ?>"><a href="<?= e($link($entry['url'])) ?>"><?= e($entry['title']) ?></a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                </div>

                <div class="col-md-9">
                    <div class="content-inner doc-content">
                        <div class="kit-toolbar">
                            <a class="kit-edit" href="<?= e("{$config['repository']}/edit/{$config['branch']}/docs/content/{$page['source']}") ?>" target="_blank">Editar en <i class="fab fa-github"></i></a>
                        </div>

                        <h1 id="<?= e(slug($page['title'])) ?>">
                            <?= e($page['title']) ?> <a href="#<?= e(slug($page['title'])) ?>" class="anchor-link"></a>
                        </h1>

                        <?= $content ?>

                        <nav class="kit-pager">
                            <?php if ($previous): ?>
                                <a href="<?= e($link($previous['url'])) ?>">&larr; <?= e($previous['title']) ?></a>
                            <?php else: ?><span></span><?php endif; ?>
                            <?php if ($next): ?>
                                <a href="<?= e($link($next['url'])) ?>"><?= e($next['title']) ?> &rarr;</a>
                            <?php endif; ?>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer text-center">
    <div class="container">
        <!--/* This template is free as long as you keep the footer attribution link. If you'd like to use the template without the attribution link, you can buy the commercial license via our website: themes.3rdwavemedia.com Thank you for your support. :) */-->
        <small class="copyright">
            <?= e($config['author']) ?>
            | <a href="<?= e($config['repository']) ?>" target="_blank"><?= e($config['name']) ?></a>
            | Designed by <a href="https://themes.3rdwavemedia.com/" target="_blank">Xiaoying Riley</a>
        </small>
    </div>
</footer>

<script src="<?= $root ?>assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= $root ?>assets/plugins/prism/prism.js"></script>
</body>
</html>
