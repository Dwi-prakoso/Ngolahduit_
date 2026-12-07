<?php
$navItems = [
    ['index.php', 'Dashboard', 'dashboard'],
    ['income.php', 'Income', 'income'],
    ['spending.php', 'Spending', 'spending'],
    ['transactions.php', 'Transactions', 'list'],
    ['paylater.php', 'PayLater', 'card'],
    ['wishlist.php', 'Wishlist', 'heart'],
    ['settings.php', 'Settings', 'settings'],
]; ?>
<aside class="app-sidebar">
    <a
        href="index.php"
        class="brand-link"
        aria-label="NgolahDuit dashboard"
    >
        <?php brand(); ?>
    </a>
    <nav
        class="nav-list"
        aria-label="Menu utama"
    >
        <?php foreach ($navItems as [$url, $label, $symbol]): ?>
        <a
            href="<?= e(pageUrl($url)) ?>"
            class="nav-link <?= ($activePage ?? '') === $url ? 'active' : '' ?>"
            <?= ($activePage ?? '') === $url ? 'aria-current="page"' : '' ?>
        >
            <?= icon($symbol, 19) . e($label) ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-tip">
            <strong><?= icon('shield', 18) ?> Small steps. Big peace.</strong>
            <p>Uang lo nggak harus banyak. Yang penting, lo tahu arahnya.</p>
        </div>
        <a
            href="<?= e(pageUrl('settings')) ?>"
            class="profile-mini"
        >
            <span class="avatar">?</span>
            <span>
                <strong>Profil kamu</strong>
                <small>Belum diatur</small>
            </span>
            <?= icon('settings', 16) ?>
        </a>
    </div>
</aside>
<header class="mobile-header">
    <button type="button" class="icon-control" data-open-menu aria-label="Buka menu" aria-expanded="false" aria-controls="mobile-menu">☰</button>
    <a
        href="index.php"
        class="brand-link"
    >
        <?php brand(); ?>
    </a>
    <a
        href="<?= e(pageUrl('settings')) ?>"
        class="avatar"
        aria-label="Pengaturan profil"
    >
        <?= icon('settings', 18) ?>
    </a>
</header>
<dialog id="mobile-menu" class="mobile-menu" aria-label="Navigasi utama">
    <div class="section-title"><h2>Menu</h2><button type="button" class="neo-plain" data-close-menu aria-label="Tutup menu">×</button></div>
    <nav aria-label="Semua halaman">
        <?php foreach ($navItems as [$url, $label, $symbol]): ?>
        <a href="<?= e(pageUrl($url)) ?>" class="nav-link <?= ($activePage ?? '') === $url ? 'active' : '' ?>" <?= ($activePage ?? '') === $url ? 'aria-current="page"' : '' ?>><?= icon($symbol,19) ?><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</dialog>
<nav
    class="mobile-nav"
    aria-label="Menu mobile"
>
    <?php foreach (
        array_filter($navItems, function ($item) {
            return !in_array($item[0], ['transactions.php', 'settings.php'], true);
        })
        as [$url, $label, $symbol]
    ): ?>
    <a
        href="<?= e(pageUrl($url)) ?>"
        class="nav-link <?= ($activePage ?? '') === $url ? 'active' : '' ?>"
        <?= ($activePage ?? '') === $url ? 'aria-current="page"' : '' ?>
    >
        <?= icon($symbol, 19) ?>
        <span><?= e($label) ?></span>
    </a>
    <?php endforeach; ?>
</nav>
