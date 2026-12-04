<?php
// Jalankan lewat terminal server: php tools/tes_telegram.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/Helpers/TelegramNotifier.php';
$result = TelegramNotifier::sendText('✅ TES NOTIFIKASI SILANGKAR: Koneksi server PHP ke Telegram berhasil.');
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($result['ok'] ? 0 : 1);
