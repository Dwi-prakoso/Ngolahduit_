<?php
$pageTitle = 'Dashboard';
$activePage = 'index.php';
require __DIR__ . '/../includes/header.php';
pageTop('Hey, welcome back 👋', 'A little clarity for your money today.', 'Add transaction');
?>
<div class="dashboard-grid">
    <section
        class="money-hero neo-card"
        aria-labelledby="money-title"
    >
        <div class="hero-top">
            <span
                class="eyebrow"
                id="money-title"
            >
                YOUR MONEY
            </span>
            <span class="status-pill">Belum ada data</span>
        </div>
        <div class="hero-money-text"><h2 class="hero-balance">Rp0</h2></div>
        <img
            src="assets/images/money-wallet.png"
            class="hero-wallet"
            alt=""
            width="108"
            height="108"
        />
        <div class="hero-bottom">
            <div>
                <small>Available to spend</small>
                <strong>Rp0</strong>
            </div>
            <a
                href="<?= e(pageUrl('settings')) ?>"
                class="icon-control"
                aria-label="Atur safe money"
            >
                <?= icon('sliders', 18) ?>
            </a>
        </div>
    </section>
    <section class="target-card neo-card">
        <div class="section-title">
            <h2>Income target</h2>
            <span class="target-icon"><?= icon('target', 23) ?></span>
        </div>
        <span class="muted caption">Target bulanan</span>
        <div class="target-number">
            Rp0
            <span class="target-baseline">/ belum diatur</span>
        </div>
        <div class="progress-track">
            <progress
                value="0"
                max="100"
                aria-label="Income target: belum diatur"
            ></progress>
        </div>
        <div class="progress-copy">
            <b>0% reached</b>
            <span>You got this ↗</span>
        </div>
        <div class="target-foot">
            Atur target income lo di <a href="<?= e(pageUrl('settings')) ?>">Settings</a>.
        </div>
    </section>
    <div class="stats-grid">
        <?php foreach (
            [
                ['income.php', 'INCOME', 'income', 'bg-cyan', 'Masuk bulan ini'],
                ['spending.php', 'SPENDING', 'spending', 'bg-pink', 'Keluar bulan ini'],
                ['paylater.php', 'PAYLATER', 'card', 'bg-yellow', 'Belum dibayar bulan ini'],
            ]
            as [$url, $label, $symbol, $color, $copy]
        ): ?>
        <a
            href="<?= e(pageUrl($url)) ?>"
            class="stat-card neo-card"
        >
            <div class="stat-head">
                <span class="eyebrow"><?= e($label) ?></span>
                <span class="stat-icon <?= e($color) ?>"><?= icon($symbol, 18) ?></span>
            </div>
            <strong>Rp0</strong>
            <small><?= e($copy) ?></small>
        </a>
        <?php endforeach; ?>
    </div>
    <section class="financial-note">
        <span class="note-icon"><?= icon('shield', 28) ?></span>
        <div>
            <strong>A fresh start. Kenali uang lo dulu.</strong>
            <p>Ringkasan kondisi keuangan akan tersedia setelah data terhubung.</p>
        </div>
    </section>
    <section class="dashboard-section">
        <div class="section-title">
            <h2>Recent transactions</h2>
            <a
                href="<?= e(pageUrl('transactions')) ?>"
                class="text-link"
            >
                View all ↗
            </a>
        </div>
        <?php emptyState('A fresh start.', 'Begitu uang masuk atau keluar, catat di sini.'); ?>
    </section>
    <section class="dashboard-section">
        <div class="section-title">
            <h2>Your wishlist <?= icon('heart', 17) ?></h2>
            <a
                href="<?= e(pageUrl('wishlist')) ?>"
                class="text-link"
            >
                View all ↗
            </a>
        </div>
        <?php emptyState(
            "Nothing you're chasing yet.",
            'Tambahkan barang yang lagi lo incar.',
            'heart',
        ); ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
