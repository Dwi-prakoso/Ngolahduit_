<?php
$isIncome = ($transactionType ?? '') === 'income';
$isExpense = ($transactionType ?? '') === 'expense';
pageTop(
    $isIncome
        ? 'Your income. Your progress.'
        : ($isExpense
            ? 'Where your money goes.'
            : 'Your transactions.'),
    $isIncome
        ? 'Setiap project masuk, selangkah lebih dekat.'
        : ($isExpense
            ? 'Lihat pengeluaran lo, tanpa judgment.'
            : 'Semua uang masuk dan keluar, di satu tempat.'),
    $isIncome ? 'Add income' : ($isExpense ? 'Add expense' : 'Add transaction'),
);
?>
<?php if ($isIncome || $isExpense): ?>
<section class="wide-summary neo-card <?= $isIncome ? 'bg-cyan' : 'bg-pink' ?>">
    <span class="eyebrow">BULAN INI · <?= $isIncome ? 'INCOME' : 'SPENDING' ?></span>
    <h2>
        Rp0
        <?php if ($isIncome): ?>
        <span class="target-baseline">/ target belum diatur</span>
        <?php endif; ?>
    </h2>
    <?php if ($isIncome): ?>
    <div class="progress-track">
        <progress
            value="0"
            max="100"
            aria-label="Income target: belum diatur"
        ></progress>
    </div>
    <div class="progress-copy">
        <b>0% of monthly target</b>
        <span>This week: Rp0 / belum diatur</span>
    </div>
    <?php else: ?>
    <p>
        Available to spend:
        <strong>Rp0</strong>
    </p>
    <?php endif; ?>
</section>
<?php endif; ?>
<div class="filter-bar">
    <input
        type="search"
        aria-label="Cari transaksi"
        data-search
        placeholder="Cari transaksi…"
    />
    <select
        aria-label="Periode transaksi"
        data-period
    >
        <option value="current">Bulan ini</option>
        <option value="all">Semua waktu</option>
    </select>
</div>
<div data-transaction-list data-type="<?= $isIncome ? 'income' : ($isExpense ? 'expense' : '') ?>">
<?php emptyState(
    $isIncome ? 'No income yet.' : 'Nothing here yet.',
    $isIncome
        ? 'Begitu project masuk, catat di sini.'
        : 'Catat uang masuk atau keluar lewat tombol di atas.',
); ?>
</div>
<?php if ($isIncome || $isExpense): ?>
<section class="dashboard-section"><div class="section-title"><h2><?= $isIncome ? 'Sources' : 'Spending by category' ?></h2></div><div data-chart="<?= $isIncome ? 'income' : 'expense' ?>"></div></section>
<?php endif; ?>
