<?php if (empty($standalone)): ?>
            <footer class="footer-note">
                <span><?= icon('shield', 14) ?> NgolahDuit · Preview frontend</span>
                <a href="transactions.php">Semua transaksi</a>
                <a href="onboarding.php">Lihat setup awal</a>
                <span>Made for your peace of mind ✦</span>
            </footer>
        </main>
        <?php endif; ?>
        <?php require __DIR__ . '/transaction-form.php'; ?>
        <?php require __DIR__ . '/modal.php'; ?>
        <?php require __DIR__ . '/toast.php'; ?>
        <noscript><p class="preview-note">Aktifkan JavaScript untuk mencoba form, modal, dan animasi. Navigasi halaman tetap tersedia.</p></noscript>
    </body>
</html>
