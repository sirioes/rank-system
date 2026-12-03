<?php

declare(strict_types=1);

it('falls back to drivers that need no database tables', function (string $file, string $key, string $variable, string $expected): void {
    $server = $_SERVER[$variable] ?? null;
    $env = $_ENV[$variable] ?? null;
    $process = getenv($variable);
    unset($_SERVER[$variable], $_ENV[$variable]);
    putenv($variable);

    try {
        expect(require config_path($file))->toHaveKey($key, $expected);
    } finally {
        if ($server !== null) {
            $_SERVER[$variable] = $server;
        }
        if ($env !== null) {
            $_ENV[$variable] = $env;
        }
        if ($process !== false) {
            putenv("{$variable}={$process}");
        }
    }
})->with([
    'cache' => ['cache.php', 'default', 'CACHE_STORE', 'file'],
    'session' => ['session.php', 'driver', 'SESSION_DRIVER', 'array'],
    'queue' => ['queue.php', 'default', 'QUEUE_CONNECTION', 'sync'],
    'locale' => ['app.php', 'locale', 'APP_LOCALE', 'id'],
]);
