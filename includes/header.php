<?php require_once __DIR__ . '/ui.php'; ?>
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
        <title><?= e($pageTitle ?? 'Dashboard') ?> · NgolahDuit</title>
        <link
            rel="icon"
            type="image/png"
            href="assets/images/money-wallet.png"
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
            href="assets/css/style.css"
        />
        <link
            rel="stylesheet"
            href="assets/css/responsive.css"
        />
    </head>
    <body>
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
            <div
                class="preview-note"
                role="note"
            >
                Preview tampilan · Data belum terhubung. Perubahan form tidak disimpan.
            </div>
            <?php endif; ?>
