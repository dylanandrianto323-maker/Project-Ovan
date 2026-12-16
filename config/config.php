<?php
declare(strict_types=1);

define('APP_NAME', 'HELMET.ID');
define('BASE_URL', getenv('HELMET_BASE_URL') ?: '');
define('DB_HOST', getenv('HELMET_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('HELMET_DB_NAME') ?: 'helmet_store');
define('DB_USER', getenv('HELMET_DB_USER') ?: 'root');
define('DB_PASS', getenv('HELMET_DB_PASS') ?: '');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';
