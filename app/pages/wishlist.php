<?php
$pageTitle = 'Wishlist';
$activePage = 'wishlist.php';
require __DIR__ . '/../includes/header.php';
pageTop("Things you're chasing.", 'Needs, wants, dan mimpi kecil lo.', 'Add wishlist');
?>
<div
    class="choice-row"
    role="group"
    aria-label="Filter prioritas"
>
    <?php foreach (['All', 'High', 'Medium', 'Low'] as $filter): ?>
    <button
        type="button"
        class="neo-button outline <?= $filter === 'All' ? 'selected' : '' ?>"
        data-priority="<?= e($filter) ?>"
        aria-pressed="<?= $filter === 'All' ? 'true' : 'false' ?>"
    >
        <?= e($filter) ?>
    </button>
    <?php endforeach; ?>
</div>
<div data-wish-list>
<?php emptyState(
    "Nothing you're chasing yet.",
    "Tambahkan barang yang lagi lo incar. Let's give it a plan.",
    'heart',
); ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
