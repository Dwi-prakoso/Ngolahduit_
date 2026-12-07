<?php

function pageUrl(string $page): string
{
    $name = basename($page, '.php');
    return in_array($name, ['index', 'dashboard'], true)
        ? 'index.php' : 'index.php?page=' . rawurlencode($name);
}
// Presentation helpers only: no persistence, financial calculations, or API calls.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function icon($name, $size = 20)
{
    $paths = [
        'wallet' =>
            '<path d="M20 8V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v11H5a3 3 0 0 1-3-3V6"/>' .
            '<path d="M20 12h-5v4h5"/>',
        'dashboard' =>
            '<rect x="3" y="3" width="7" height="7" rx="1"/>' .
            '<rect x="14" y="3" width="7" height="7" rx="1"/>' .
            '<rect x="3" y="14" width="7" height="7" rx="1"/>' .
            '<rect x="14" y="14" width="7" height="7" rx="1"/>',
        'income' => '<path d="M18 6 6 18M6 6v12h12"/>',
        'spending' => '<path d="m6 18 12-12M6 6h12v12"/>',
        'card' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 10h20M6 16h3"/>',
        'heart' =>
            '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 ' .
            '7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
        'settings' =>
            '<path d="m9 3-1 3-3 1 1 3-2 2 2 2-1 3 3 1 1 3h6l1-3 3-1-1-3 2-2-2-2 ' .
            '1-3-3-1-1-3Z"/><circle cx="12" cy="12" r="3"/>',
        'shield' => '<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/>',
        'target' =>
            '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/>' .
            '<circle cx="12" cy="12" r="1"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'calendar' =>
            '<rect x="3" y="5" width="18" height="16" rx="2"/>' .
            '<path d="M7 3v4M17 3v4M3 11h18"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'sliders' =>
            '<path d="M4 5h16M4 12h16M4 19h16"/><circle cx="8" cy="5" r="2"/>' .
            '<circle cx="16" cy="12" r="2"/><circle cx="10" cy="19" r="2"/>',
        'star' => '<path d="m12 3 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1Z"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',
        'upload' => '<path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/>',
        'trash' => '<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/>',
    ];
    return '<svg width="' .
        (int) $size .
        '" height="' .
        (int) $size .
        '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" ' .
        'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
        ($paths[$name] ?? $paths['wallet']) .
        '</svg>';
}

function brand()
{
    echo '<span class="brand"><span class="brand-icon">' .
        icon('wallet', 23) .
        '</span>money tracker<span class="brand-dot">.</span></span>';
}

function actionButton($text, $symbol = 'plus', $variant = '')
{
    $actions = [
        'Add transaction' => 'transaction', 'Add income' => 'income',
        'Add expense' => 'expense', 'Add installment' => 'installment',
        'Add wishlist' => 'wishlist', 'Add' => 'fixed',
        'Add another' => 'fixed', 'Tambah cicilan' => 'installment',
        'Save settings' => 'settings', 'Reset all data' => 'reset',
    ];
    $action = $actions[$text] ?? null;
    echo '<button type="button" class="neo-button ' .
        e($variant) .
        '" ' . ($action ? 'data-action="' . e($action) . '"' :
            'disabled title="Tersedia setelah backend terhubung"') . '>' .
        icon($symbol, 16) .
        e($text) .
        '</button>';
}

function pageTop($title, $subtitle, $action = null)
{
    echo '<header class="page-top"><div><h1>' .
        e($title) .
        '</h1><p>' .
        e($subtitle) .
        '</p></div><div class="page-top-right">';
    if ($action) {
        actionButton($action);
    }
    echo '</div></header>';
}

function emptyState($title, $copy, $symbol = 'wallet')
{
    echo '<div class="empty-state">' .
        icon($symbol, 30) .
        '<h3>' .
        e($title) .
        '</h3><p>' .
        e($copy) .
        '</p></div>';
}

function field($label, $name, $type = 'text', $placeholder = '', $value = '')
{
    echo '<div class="field"><label for="' .
        e($name) .
        '">' .
        e($label) .
        '</label><input id="' .
        e($name) .
        '" name="' .
        e($name) .
        '" type="' .
        e($type) .
        '" placeholder="' .
        e($placeholder) .
        '" value="' .
        e($value) .
        '"' .
        ($type === 'number' ? ' min="0" step="1"' : '') .
        '></div>';
}

function statusField($id = 'status')
{
    echo '<div class="field"><label for="' .
        e($id) .
        '">Status</label><select id="' .
        e($id) .
        '" name="status"><option>Mahasiswa</option>' .
        '<option>Mahasiswa + Freelance</option><option>Freelancer</option><option>Lainnya</option>' .
        '</select></div>';
}
