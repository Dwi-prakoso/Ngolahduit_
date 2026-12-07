<?php
require_once __DIR__ . '/ui.php';

// Version the complete module graph, so a refresh cannot mix old and new state code.
$frontendImports = [];
$publicDirectory = dirname(__DIR__, 2) . '/public';
$frontendDirectory = $publicDirectory . '/assets/js';
$frontendFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    $frontendDirectory, FilesystemIterator::SKIP_DOTS,
));
foreach ($frontendFiles as $frontendFile) {
    if (!$frontendFile->isFile() || $frontendFile->getExtension() !== 'js') continue;
    $relativePath = substr($frontendFile->getPathname(), strlen($frontendDirectory) + 1);
    $modulePath = './assets/js/' . str_replace('\\', '/', $relativePath);
    $moduleVersion = substr(hash_file('sha256', $frontendFile->getPathname()), 0, 12);
    $frontendImports[$modulePath] = $modulePath . '?v=' . $moduleVersion;
}
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        />
        <meta
            name="description"
            content="NgolahDuit — kelola pemasukan, pengeluaran, cicilan, dan wishlist."
        />
        <title>NgolahDuit</title>
        <link
            rel="icon"
            type="image/svg+xml"
            sizes="any"
            href="assets/images/favicon.svg?v=<?= substr(
                hash_file('sha256', $publicDirectory . '/assets/images/favicon.svg'), 0, 12,
            ) ?>"
        />
        <link
            rel="preconnect"
            href="https://fonts.googleapis.com"
        />
        <link
            rel="preconnect"
            href="https://fonts.gstatic.com"
            crossorigin
        />
        <link
            href="<?= 'https://fonts.googleapis.com/css2' .
                '?family=DM+Sans:wght@400;500;600;700' .
                '&family=Space+Grotesk:wght@400;500;600;700' .
                '&display=swap' ?>"
            rel="stylesheet"
        />
        <link
            rel="stylesheet"
            href="assets/css/style.css?v=<?= substr(
                hash_file('sha256', $publicDirectory . '/assets/css/style.css'), 0, 12,
            ) ?>"
        />
        <link
            rel="stylesheet"
            href="assets/css/responsive.css"
        />
        <link rel="stylesheet" href="assets/css/animations.css" />
        <script type="importmap">
            <?= json_encode(
                ['imports' => $frontendImports],
                JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
            ) ?>
        </script>
        <script type="module" src="<?= e($frontendImports['./assets/js/app.js']) ?>"></script>
    </head>
    <body data-page="<?= e($currentPage ?? 'index.php') ?>">
        <a
            class="skip-link"
            href="#main-content"
        >
            Lewati ke konten
        </a>
        <?php if (empty($standalone)): ?>
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main
            class="app-main"
            id="main-content"
        >
            <?php endif; ?>
