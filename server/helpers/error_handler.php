<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/response.php';

function registerGlobalErrorHandler(): void
{
    $isDebug = strtolower((string) envValue('APP_DEBUG', 'false')) === 'true';

    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    set_exception_handler(static function (Throwable $e) use ($isDebug): void {
        $errors = null;
        if ($isDebug) {
            $errors = [
                'exception' => get_class($e),
                'detail' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];
        }

        jsonError('Terjadi kesalahan pada server.', 500, $errors);
    });
}
