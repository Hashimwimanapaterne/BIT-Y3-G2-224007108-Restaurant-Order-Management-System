<?php

define('DB_HOST', getenv('RESTAURANT_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('RESTAURANT_DB_NAME') ?: 'restaurant_order_management');
define('DB_USER', getenv('RESTAURANT_DB_USER') ?: 'root');
define('DB_PASS', getenv('RESTAURANT_DB_PASS') ?: 'root');
define('DB_CHARSET', 'utf8mb4');

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    return $pdo;
}
