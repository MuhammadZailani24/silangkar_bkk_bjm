<?php
// Pengiriman notifikasi keluar, tidak melalui webhook Telegram.
require_once __DIR__ . '/../../config/settings.php';

final class TelegramNotifier {
    private static function result(bool $ok, string $reason, int $http = 0, int $curl = 0, int $api = 0): array {
        return ['ok' => $ok, 'reason' => $reason, 'http' => $http, 'curl_errno' => $curl, 'api_error_code' => $api];
    }

    public static function sendText(string $message): array {
        $token = trim((string)app_setting('telegram_bot_token'));
        $chat = trim((string)app_setting('telegram_admin_chat_id'));
        if ($token === '' || $chat === '') return self::result(false, 'konfigurasi_telegram_kosong');
        if (!preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D', $token) || !preg_match('/^-?[0-9]+$/D', $chat)) {
            return self::result(false, 'format_token_atau_chat_id_salah');
        }
        if (!function_exists('curl_init')) return self::result(false, 'ekstensi_php_curl_tidak_aktif');

        // Periksa CA khusus atau bundle HTTPS bawaan XAMPP tanpa menonaktifkan TLS.
        $ca = trim((string)app_setting('telegram_ca_file'));
        if ($ca === '' && trim((string)ini_get('curl.cainfo')) === '') {
            $opensslCa = trim((string)ini_get('openssl.cafile'));
            $ini = php_ini_loaded_file();
            $candidates = [$opensslCa];
            if (DIRECTORY_SEPARATOR === '\\' && $ini) {
                $candidates[] = dirname($ini) . '/extras/ssl/cacert.pem';
            }
            foreach ($candidates as $candidate) {
                if ($candidate !== '' && is_file($candidate) && is_readable($candidate)) { $ca = $candidate; break; }
            }
        }
        if ($ca !== '' && (!is_file($ca) || !is_readable($ca))) return self::result(false, 'berkas_ca_tidak_dapat_dibaca');

        $ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
        if ($ch === false) return self::result(false, 'inisialisasi_curl_gagal');
        try {
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                // Teks biasa: nama kapal/pegawai dengan _, *, [ atau ] tidak merusak format Telegram.
                CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $chat, 'text' => $message], '', '&'),
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_FOLLOWLOCATION => false,
            ];
            if ($ca !== '') $options[CURLOPT_CAINFO] = $ca;
            if (!curl_setopt_array($ch, $options)) return self::result(false, 'konfigurasi_curl_gagal');
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($body === false || $errno) return self::result(false, 'koneksi_https_gagal', $http, $errno);
            $decoded = json_decode($body, true);
            $apiCode = is_array($decoded) ? (int)($decoded['error_code'] ?? 0) : 0;
            if ($http < 200 || $http >= 300 || !is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
                return self::result(false, 'telegram_menolak_pesan', $http, 0, $apiCode);
            }
            return self::result(true, 'terkirim', $http);
        } finally {
            curl_close($ch);
        }
    }

    public static function logResult(int $idReport, array $result): void {
        if (!empty($result['ok'])) return;
        // Tidak mencatat token, Chat ID, isi laporan, URL, atau response mentah Telegram.
        error_log('[SILANGKAR][TELEGRAM] laporan=' . $idReport . ' ' . json_encode($result));
    }
}
