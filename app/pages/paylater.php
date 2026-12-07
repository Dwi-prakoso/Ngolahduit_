<?php
$pageTitle = 'PayLater';
$activePage = 'paylater.php';
require __DIR__ . '/../includes/header.php';
pageTop('Your PayLater.', 'Nggak ada kejutan. Semua kewajiban, kelihatan.', 'Add installment');
?>
<section class="wide-summary neo-card">
    <span class="eyebrow">BELUM DIBAYAR BULAN INI</span>
    <h2>Rp0</h2>
    <p>0 cicilan aktif · Total cicilan aktif per bulan Rp0</p>
</section>
<div data-installment-list>
<?php emptyState(
    'Clean slate.',
    'Belum ada cicilan aktif. Keep it that way, or catat kalau ada.',
    'card',
); ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
