<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

define('APP_ROOT', dirname(__DIR__));

$config = require APP_ROOT . '/config.php';

require_once APP_ROOT . '/includes/helpers.php';
require_once APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/migrations.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/layout.php';

run_schema_migrations();
