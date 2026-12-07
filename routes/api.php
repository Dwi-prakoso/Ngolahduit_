<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/server/helpers/error_handler.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/server/controllers/OnboardingController.php';
require_once dirname(__DIR__) . '/server/controllers/SettingsController.php';
require_once dirname(__DIR__) . '/server/controllers/CategoryController.php';
require_once dirname(__DIR__) . '/server/controllers/TransactionController.php';
require_once dirname(__DIR__) . '/server/controllers/InstallmentController.php';
require_once dirname(__DIR__) . '/server/controllers/WishlistController.php';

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

if ($path === '/transactions') {
    $controller = new TransactionController($pdo);
    if ($method === 'GET') {
        $controller->index();
    }
    if ($method === 'POST') {
        $controller->store();
    }
    requireMethod('GET', 'POST');
}

if (preg_match('#^/transactions/(\d+)$#', $path, $matches) === 1) {
    $id = (int) $matches[1];
    $controller = new TransactionController($pdo);
    if ($method === 'GET') {
        $controller->show($id);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $controller->update($id);
    }
    if ($method === 'DELETE') {
        $controller->destroy($id);
    }
    requireMethod('GET', 'PUT', 'PATCH', 'DELETE');
}

if ($path === '/summary') {
    requireMethod('GET');
    (new TransactionController($pdo))->summary();
}

if ($path === '/charts') {
    requireMethod('GET');
    (new TransactionController($pdo))->charts();
}

if ($path === '/installments') {
    $controller = new InstallmentController($pdo);
    if ($method === 'GET') {
        $controller->index();
    }
    if ($method === 'POST') {
        $controller->store();
    }
    requireMethod('GET', 'POST');
}

if (preg_match('#^/installments/(\d+)/pay$#', $path, $matches) === 1) {
    requireMethod('POST');
    (new InstallmentController($pdo))->pay((int) $matches[1]);
}

if (preg_match('#^/installments/(\d+)$#', $path, $matches) === 1) {
    $id = (int) $matches[1];
    $controller = new InstallmentController($pdo);
    if ($method === 'GET') {
        $controller->show($id);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $controller->update($id);
    }
    if ($method === 'DELETE') {
        $controller->destroy($id);
    }
    requireMethod('GET', 'PUT', 'PATCH', 'DELETE');
}

if ($path === '/wishlists') {
    $controller = new WishlistController($pdo);
    if ($method === 'GET') {
        $controller->index();
    }
    if ($method === 'POST') {
        $controller->store();
    }
    requireMethod('GET', 'POST');
}

if (preg_match('#^/wishlists/(\d+)/purchase$#', $path, $matches) === 1) {
    requireMethod('POST');
    (new WishlistController($pdo))->purchase((int) $matches[1]);
}

if (preg_match('#^/wishlists/(\d+)$#', $path, $matches) === 1) {
    $id = (int) $matches[1];
    $controller = new WishlistController($pdo);
    if ($method === 'GET') {
        $controller->show($id);
    }
    if ($method === 'PUT' || $method === 'PATCH') {
        $controller->update($id);
    }
    if ($method === 'DELETE') {
        $controller->destroy($id);
    }
    requireMethod('GET', 'PUT', 'PATCH', 'DELETE');
}

jsonError('Endpoint tidak ditemukan.', 404);
