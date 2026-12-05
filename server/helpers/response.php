<?php

declare(strict_types=1);

function jsonResponse(int $status, bool $success, string $message, $data = null, ?array $errors = null): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }

    $payload = [
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ];

    if ($errors !== null) {
        $payload['errors'] = $errors;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonSuccess($data = null, string $message = 'OK', int $status = 200): void
{
    jsonResponse($status, true, $message, $data);
}

function jsonError(string $message, int $status = 400, ?array $errors = null): void
{
    jsonResponse($status, false, $message, null, $errors);
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            jsonError('Format JSON tidak valid.', 400);
        }
        return $decoded;
    }

    return $_POST;
}

function requireMethod(string ...$allowedMethods): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $normalized = array_map('strtoupper', $allowedMethods);

    if (!in_array($method, $normalized, true)) {
        jsonError('Method tidak diizinkan.', 405, [
            'allowed_methods' => $normalized,
        ]);
    }

    return $method;
}
