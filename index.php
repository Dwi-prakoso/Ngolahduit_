<?php

declare(strict_types=1);

// Compatibility entry point for existing XAMPP bookmarks. Serve public/ directly
// when configuring a virtual host or starting the PHP development server.
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: public/index.php' . ($query !== '' ? '?' . $query : ''), true, 302);
exit;
