<?php
$pageTitle = 'Settings';
$activePage = 'settings.php';
require __DIR__ . '/includes/header.php';
pageTop('Make it yours.', 'A little setup. A lot more clarity.');
?>
<form id="settings-form" novalidate>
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
    <button type="submit" class="neo-button">Save settings <?= icon('check',16) ?></button>
</section>
</form>
<section class="settings-section">
    <div class="section-title">
        <h2>Kebutuhan rutin</h2>
        <?php actionButton('Add'); ?>
    </div>
    <div data-fixed-list><p>Belum ada kebutuhan rutin. Tambah yang belum dibayar bulan ini.</p></div>
</section>
<section class="settings-section">
    <h2>Your data. Your control.</h2>
    <p>
        Profil dan pengaturan disimpan ke database. Editor transaksi, wishlist, dan kewajiban
        masih berupa demo sementara. Impor dan ekspor belum tersedia.
    </p>
    <div class="settings-actions"><?php
    actionButton('Export JSON', 'download', 'outline');
    actionButton('Import backup', 'upload', 'outline');
    ?></div>
</section>
<section class="settings-section">
    <h2>Danger zone</h2>
    <p>
        Reset menghapus catatan keuangan dan mengembalikan profil di database ke kondisi awal.
        Aksi ini hanya dijalankan setelah konfirmasi.
    </p>
    <?php actionButton('Reset all data', 'trash', 'destructive'); ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
