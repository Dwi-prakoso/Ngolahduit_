<?php

declare(strict_types=1);

// Only these page names may be loaded; request values are never used as file paths.
$pages = [
    'dashboard' => 'dashboard.php',
    'onboarding' => 'onboarding.php',
    'income' => 'income.php',
    'spending' => 'spending.php',
    'transactions' => 'transactions.php',
    'paylater' => 'paylater.php',
    'wishlist' => 'wishlist.php',
    'settings' => 'settings.php',
];
$page = $_GET['page'] ?? 'dashboard';
if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="id"><meta charset="utf-8">'
        . '<title>Halaman tidak ditemukan</title><h1>Halaman tidak ditemukan.</h1>'
        . '<p><a href="index.php">Kembali ke aplikasi</a></p></html>';
    return;
}

// Preserve the page identifiers used by the existing frontend state and navigation.
$currentPage = $page === 'dashboard' ? 'index.php' : $page . '.php';
require dirname(__DIR__) . '/app/pages/' . $pages[$page];
