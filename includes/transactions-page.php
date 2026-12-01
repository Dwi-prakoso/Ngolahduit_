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
        aria-label="Cari transaksi, tersedia pada tahap interaksi"
        placeholder="Cari transaksi…"
        disabled
    />
    <select
        aria-label="Periode transaksi, tersedia pada tahap interaksi"
        disabled
    >
        <option>Bulan ini</option>
        <option>Semua waktu</option>
    </select>
</div>
<?php emptyState(
    $isIncome ? 'No income yet.' : 'Nothing here yet.',
    $isIncome
        ? 'Begitu project masuk, catat di sini.'
        : 'Catat uang masuk atau keluar lewat tombol di atas.',
); ?>
<?php if (!$isIncome && !$isExpense): ?>
<section class="settings-section form-preview">
    <div class="section-title">
        <h2>Transaction form</h2>
        <span class="muted caption">Preview komponen</span>
    </div>
    <?php require __DIR__ . '/transaction-form.php'; ?>
</section>
<?php endif; ?>
