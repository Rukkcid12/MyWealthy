<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/**
 * Force-load APP_KEY from .env into PHP env BEFORE Laravel boots.
 * Ini menghentikan MissingAppKeyException walaupun layer config-nya lagi ngaco.
 */
$envFile = dirname(__DIR__) . '/.env';
if (is_readable($envFile)) {
    $raw = file_get_contents($envFile);
    if (preg_match('/^APP_KEY=(.+)$/m', $raw, $m)) {
        $val = trim($m[1], " \t\n\r\0\x0B\"'");
        if ($val !== '') {
            $_ENV['APP_KEY']    = $val;
            $_SERVER['APP_KEY'] = $val;
            putenv('APP_KEY=' . $val);
        }
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
