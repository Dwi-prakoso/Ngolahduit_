<?php
$pageTitle = 'Setup awal';
$standalone = true;
require __DIR__ . '/../includes/header.php';
?>
<header class="welcome-header">
    <a
        href="index.php"
        class="brand-link"
    >
        <?php brand(); ?>
    </a>
    <span class="local-label"><?= icon('shield', 15) ?> YOUR MONEY. YOUR RULES.</span>
</header>
<main id="main-content">
    <section class="welcome-stage">
        <span class="eyebrow">YOUR MONEY. YOUR RULES.</span>
        <div
            class="sticker sticker-star"
            aria-hidden="true"
        >
            <?= icon('star', 37) ?>
        </div>
        <img
            class="welcome-image"
            src="assets/images/money-wallet.png"
            alt="Dompet hijau dengan koin dan kartu pink"
            width="185"
            height="185"
        />
        <h1>
            Atur Budget lu atau
            <br />
            <span class="marker">lu yang diatur budget</span>
        </h1>
        <p class="welcome-copy">
            Apalagi lu WNI
            <br />
            DESIL 10 LAGI WKWK T_T
        </p>
        <a
            href="#setup-profile"
            class="neo-button start-button"
        >
            Start Setup
        </a>
        <div class="welcome-note">
            <?= icon('shield', 15) ?> Setup disimpan setelah lo selesai.
        </div>
        <div
            class="sticker sticker-heart"
            aria-hidden="true"
        >
            <?= icon('heart', 34) ?>
        </div>
    </section>
    <div class="welcome-steps">
        <div class="welcome-step">
            <b class="step-no">01</b>
            <div>
                <strong>Know your money</strong>
                <span>Saldo lo, jelas di depan mata.</span>
            </div>
        </div>
        <div class="welcome-step">
            <b class="step-no">02</b>
            <div>
                <strong>Stay on top of it</strong>
                <span>Cicilan &amp; kebutuhan nggak kelupaan.</span>
            </div>
        </div>
        <div class="welcome-step">
            <b class="step-no">03</b>
            <div>
                <strong>Spend with confidence</strong>
                <span>Tahu kapan gas, kapan nahan.</span>
            </div>
        </div>
    </div>
    <div class="setup-main">
        <nav
            class="setup-index"
            aria-label="Langkah setup"
        >
            <a href="#setup-profile">Profil</a>
            <a href="#setup-balance">Saldo</a>
            <a href="#setup-goal">Target</a>
            <a href="#setup-fixed">Kebutuhan</a>
            <a href="#setup-paylater">PayLater</a>
            <a href="#setup-safety">Safety net</a>
            <a href="#setup-summary">Ringkasan</a>
        </nav>
        <section
            class="setup-panel"
            id="setup-profile"
        >
            <span class="eyebrow">LET'S MAKE IT PERSONAL · 01 / 07</span>
            <h2>Hey! What’s your name?</h2>
            <p class="setup-subtitle">Kenalan dulu. Ini bukan bikin akun, kok.</p>
            <?php
            field('Nama / nickname', 'setup-name', 'text', 'Panggil gue…');
            statusField('setup-status');
            field(
                'Target finansial utama (opsional)',
                'setup-goal-name',
                'text',
                'Misalnya: nabung buat laptop',
            );
            ?>
            <div class="setup-footer">
                <a
                    href="#main-content"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-balance"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-balance"
        >
            <span class="eyebrow">YOUR STARTING POINT · 02 / 07</span>
            <h2>How much do you have?</h2>
            <p class="setup-subtitle">Total uang yang bisa lo akses saat ini.</p>
            <?php field('Saldo awal · Rupiah', 'opening-balance', 'number', '0'); ?>
            <p class="info-note">
                Gabungkan saldo rekening, cash, dan e-wallet lo. Nggak perlu rincian satu-satu.
            </p>
            <div class="setup-footer">
                <a
                    href="#setup-profile"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-goal"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-goal"
        >
            <span class="eyebrow">GIVE IT A DIRECTION · 03 / 07</span>
            <h2>Let's set your income goal.</h2>
            <p class="setup-subtitle">Income nggak tetap? Target tetap bisa jelas.</p>
            <?php
            field('Monthly target · Rupiah', 'setup-monthly', 'number', '2000000');
            field('Weekly target · Rupiah', 'setup-weekly', 'number', '500000');
            ?>
            <p class="info-note">Target mingguan bisa disesuaikan dengan rencana lo.</p>
            <div class="setup-footer">
                <a
                    href="#setup-balance"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-fixed"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-fixed"
        >
            <span class="eyebrow">THE ESSENTIALS · 04 / 07</span>
            <h2>The non-negotiables.</h2>
            <p class="setup-subtitle">Kebutuhan rutin yang belum dibayar bulan ini.</p>
            <div class="form-row"><?php
            field('Kebutuhan', 'fixed-name', 'text', 'Makan / transport / internet');
            field('Per bulan · Rupiah', 'fixed-amount', 'number', '200000');
            ?></div>
            <?php actionButton('Add another', 'plus', 'outline'); ?>
            <p class="info-note">
                Boleh dilewati kalau belum ada. Kebutuhan yang sudah dibayar tidak dikurangi lagi.
            </p>
            <div class="setup-footer">
                <a
                    href="#setup-goal"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-paylater"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-paylater"
        >
            <span class="eyebrow">NO SURPRISES · 05 / 07</span>
            <h2>Any active PayLater?</h2>
            <p class="setup-subtitle">Biar cicilan lo nggak jadi kejutan.</p>
            <fieldset class="preview-fields">
                <legend>Punya cicilan aktif?</legend>
                <div class="choice-row">
                    <label class="choice-option">
                        <input
                            type="radio"
                            name="has-paylater"
                            value="yes"
                        />
                        Yes, ada
                    </label>
                    <label class="choice-option">
                        <input
                            type="radio"
                            name="has-paylater"
                            value="no"
                            checked
                        />
                        No, clean slate ✨
                    </label>
                </div>
            </fieldset>
            <?php
            field('Nama cicilan', 'installment-name', 'text', 'Misalnya: HP');
            field('Cicilan per bulan · Rupiah', 'installment-amount', 'number', '350000');
            ?>
            <div class="form-row"><?php
            field('Sisa bulan', 'installment-months', 'number', '3');
            field('Jatuh tempo berikutnya', 'installment-due', 'date');
            ?></div>
            <?php actionButton('Tambah cicilan', 'plus', 'outline'); ?>
            <div class="setup-footer">
                <a
                    href="#setup-fixed"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-safety"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-safety"
        >
            <span class="eyebrow">MAKE SOME ROOM · 06 / 07</span>
            <h2>Keep a little safety net.</h2>
            <p class="setup-subtitle">Ini buffer lo. Bukan uang yang harus langsung dipakai.</p>
            <?php field('Safe money · persen', 'setup-safe-percent', 'number', '10'); ?>
            <?php field('Warning threshold · Rupiah', 'setup-warning-threshold', 'number', 'Contoh: 100000'); ?>
            <p class="info-note" id="setup-warning-help">
                Tentukan batas minimum Available to spend lo. Pop-up muncul pada pengeluaran
                pertama saat dana di bawah batas ini, dan saat mulai negatif.
                Bisa diubah nanti di Settings.
            </p>
            <div class="setup-summary neo-card">
                <span class="eyebrow">YOUR SAFETY NET</span>
                <h3>Rp0</h3>
                <p>Nilai akan dihitung setelah data terhubung.</p>
            </div>
            <div class="setup-footer">
                <a
                    href="#setup-paylater"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="#setup-summary"
                    class="neo-button"
                >
                    Continue
                </a>
            </div>
        </section>
        <section
            class="setup-panel"
            id="setup-summary"
        >
            <span class="eyebrow">READY WHEN YOU ARE · 07 / 07</span>
            <h2>You're set!</h2>
            <p class="setup-subtitle">Uang lo punya arah. Let's keep it that way.</p>
            <div class="setup-summary neo-card">
                <?php foreach (
                    [
                        'Current money',
                        'Monthly target',
                        'PayLater / bulan',
                        'Safe money',
                        'Warning threshold',
                        'Available to spend',
                    ]
                    as $label
                ): ?>
                <div class="summary-line">
                    <span><?= e($label) ?></span>
                    <strong>—</strong>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="info-note">Ini preview ringkasan. Input belum disimpan atau dihitung.</p>
            <div class="setup-footer">
                <a
                    href="#setup-safety"
                    class="neo-plain"
                >
                    Back
                </a>
                <a
                    href="index.php"
                    class="neo-button"
                >
                    Lihat Dashboard
                </a>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
