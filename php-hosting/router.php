<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

if ($path === '/') {
    require __DIR__ . '/index.php';
    return true;
}

$phpFile = __DIR__ . '/' . trim($path, '/') . '.php';
if (is_file($phpFile)) {
    require $phpFile;
    return true;
}

return false;
