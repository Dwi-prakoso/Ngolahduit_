<?php
$pageTitle = 'Settings';
$activePage = 'settings.php';
require __DIR__ . '/includes/header.php';
pageTop('Make it yours.', 'A little setup. A lot more clarity.');
?>
<section class="settings-section">
    <h2>Profile</h2>
    <div class="form-row"><?php
    field('Nama / nickname', 'name', 'text', 'Panggil gue…');
    statusField();
    ?></div>
    <?php field('Target finansial utama', 'goal', 'text', 'Misalnya: nabung buat laptop'); ?>
</section>
<section class="settings-section">
    <h2>Goals &amp; safety net</h2>
    <div class="form-row"><?php
    field('Monthly income target · Rupiah', 'monthly-target', 'number', '2000000');
    field('Weekly target · Rupiah', 'weekly-target', 'number', '500000');
    field('Safe money · %', 'safe-percent', 'number', '10');
    field('Warning threshold · Rupiah', 'warning-threshold', 'number', '300000');
    ?></div>
    <p>
        Peringatan muncul saat available spending sama dengan atau di bawah batas ini. Safe money
        mengikuti persentase saldo lo.
    </p>
    <?php previewButton('Save settings', 'check'); ?>
</section>
<section class="settings-section">
    <div class="section-title">
        <h2>Kebutuhan rutin</h2>
        <?php previewButton('Add'); ?>
    </div>
    <p>Belum ada kebutuhan rutin. Tambah yang belum dibayar bulan ini.</p>
</section>
<section class="settings-section">
    <h2>Your data. Your control.</h2>
    <p>Pengelolaan data akan dihubungkan ke backend. Pada preview ini, input tidak disimpan.</p>
    <div class="settings-actions"><?php
    previewButton('Export JSON', 'download', 'outline');
    previewButton('Import backup', 'upload', 'outline');
    ?></div>
</section>
<section class="settings-section">
    <h2>Danger zone</h2>
    <p>Penghapusan data akan tersedia setelah backend terhubung.</p>
    <?php previewButton('Reset all data', 'trash', 'destructive'); ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
