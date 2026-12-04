<?php
require_once __DIR__ . '/settings.php';
$host = app_setting('db_host', 'localhost');
$port = (int)app_setting('db_port', 3306);
$dbname = app_setting('db_name', 'silangkar');
$user = app_setting('db_user', 'root'); // legacy local XAMPP only
$pass = app_setting('db_password', '');
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('[SILANGKAR] Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Koneksi database tidak tersedia. Hubungi administrator.');
}
