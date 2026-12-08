<?php
require_once __DIR__ . '/settings.php';
date_default_timezone_set('Asia/Makassar');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!preg_match('/^[a-zA-Z0-9.:-]+$/D', $host)) { http_response_code(400); exit; }
$is_ngrok = strpos($host, 'ngrok') !== false;
$base = rtrim((string)app_setting('base_url', ''), '/');
define('BASE_URL', $base ?: (($https || $is_ngrok ? 'https://' : 'http://') . $host . '/silangkar/public'));
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true, 'secure'=>$https || $is_ngrok || strpos(BASE_URL, 'https://') === 0, 'samesite'=>'Lax', 'path'=>'/']);
    session_start();
}
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../src/Helpers/SchemaPatch.php';
try { SchemaPatch::ensure($pdo); }
catch (Throwable $e) {
    error_log('[SILANGKAR] Database patch: ' . $e->getMessage());
    http_response_code(503); exit('Struktur database belum siap. Minta administrator memeriksa auto patch.');
}
if (!empty($_SESSION['id_user'])) {
    $stmt = $pdo->prepare("SELECT u.session_token, u.role, u.id_wilayah, u.nama_lengkap, u.username, w.nama_wilayah FROM users u LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah WHERE u.id_user = ? AND u.deleted_at IS NULL");
    $stmt->execute([$_SESSION['id_user']]);
    $account = $stmt->fetch();
    if (!$account || empty($account->session_token) || empty($_SESSION['session_token']) || !hash_equals($account->session_token, $_SESSION['session_token'])) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['error'] = 'Sesi Anda berakhir. Silakan login kembali.';
        header('Location: ' . BASE_URL . '/login'); exit;
    }
    foreach (['role','id_wilayah','nama_lengkap','username','nama_wilayah'] as $field) $_SESSION[$field] = $account->$field;
}
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_input(): string {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function require_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Gunakan metode POST.'); }
    if (!is_string($_POST['_csrf'] ?? null) || !hash_equals(csrf_token(), $_POST['_csrf'])) {
        http_response_code(403); exit('Sesi formulir tidak valid. Muat ulang halaman.');
    }
}
