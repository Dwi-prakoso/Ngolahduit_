<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/server/helpers/error_handler.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/server/controllers/OnboardingController.php';
require_once dirname(__DIR__) . '/server/controllers/SettingsController.php';
require_once dirname(__DIR__) . '/server/controllers/CategoryController.php';

registerGlobalErrorHandler();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$rawRoute = $_GET['route'] ?? ($_SERVER['PATH_INFO'] ?? '');
$path = '/' . trim((string) $rawRoute, '/');
$pdo = getDbConnection();

if ($path === '/onboarding') {
    $controller = new OnboardingController($pdo);
    if ($method === 'GET') {
        $controller->status();
    }
    if ($method === 'POST') {
        $controller->complete();
    }
    requireMethod('GET', 'POST');
}

if ($path === '/settings') {
    $controller = new SettingsController($pdo);
    if ($method === 'GET') {
        $controller->index();
    }
    if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
        $controller->update();
    }
    requireMethod('GET', 'PUT', 'PATCH', 'POST');
}

if ($path === '/settings/reset') {
    requireMethod('POST');
    (new SettingsController($pdo))->reset();
}

if ($path === '/fixed-expenses') {
    $controller = new SettingsController($pdo);
    if ($method === 'GET') {
        $controller->indexFixed();
    }
    if ($method === 'POST') {
        $controller->storeFixed();
    }
    requireMethod('GET', 'POST');
}

if (preg_match('#^/fixed-expenses/(\d+)$#', $path, $matches) === 1) {
    $id = (int) $matches[1];
    $controller = new SettingsController($pdo);
    if ($method === 'PUT' || $method === 'PATCH') {
        $controller->updateFixed($id);
    }
    if ($method === 'DELETE') {
        $controller->deleteFixed($id);
    }
    requireMethod('PUT', 'PATCH', 'DELETE');
}

if ($path === '/categories') {
    $controller = new CategoryController($pdo);
    if ($method === 'GET') {
        $controller->index();
    }
    if ($method === 'POST') {
        $controller->store();
    }
    requireMethod('GET', 'POST');
}

if (preg_match('#^/categories/(\d+)$#', $path, $matches) === 1) {
    requireMethod('DELETE');
    (new CategoryController($pdo))->destroy((int) $matches[1]);
}

jsonError('Endpoint tidak ditemukan.', 404);
