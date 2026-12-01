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
            href="<?= e($url) ?>"
            class="nav-link <?= ($activePage ?? '') === $url ? 'active' : '' ?>"
            <?= ($activePage ?? '') === $url ? 'aria-current="page"' : '' ?>
        >
            <?= icon($symbol, 19) . e($label) ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-tip">
            <?= icon('shield', 23) ?>
            <strong>Small steps. Big peace.</strong>
            Uang lo nggak harus banyak.
            <br />
            Yang penting, lo tahu arahnya.
        </div>
        <a
            href="settings.php"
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
    <a
        href="index.php"
        class="brand-link"
    >
        <?php brand(); ?>
    </a>
    <a
        href="settings.php"
        class="avatar"
        aria-label="Pengaturan profil"
    >
        <?= icon('settings', 18) ?>
    </a>
</header>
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
        href="<?= e($url) ?>"
        class="nav-link <?= ($activePage ?? '') === $url ? 'active' : '' ?>"
        <?= ($activePage ?? '') === $url ? 'aria-current="page"' : '' ?>
    >
        <?= icon($symbol, 19) ?>
        <span><?= e($label) ?></span>
    </a>
    <?php endforeach; ?>
</nav>
