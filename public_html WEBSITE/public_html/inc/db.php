<?php
require_once __DIR__ . '/config.php';

$sqliteFile = __DIR__ . '/website.sqlite';

try {
    // 1. Try MySQL first (Production / XAMPP)
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (Throwable $e) {
    // 2. Seamless local fallback to SQLite database if MySQL server is not running
    if (file_exists($sqliteFile)) {
        try {
            $pdo = new PDO('sqlite:' . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (Throwable $sqle) {
            http_response_code(500);
            exit('Database connection error. Please check inc/config.php');
        }
    } else {
        http_response_code(500);
        exit('Database connection error. Please check inc/config.php');
    }
}
