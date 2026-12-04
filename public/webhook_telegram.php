<?php
// File: public/webhook_telegram.php

// Mencegah script mati di tengah jalan saat mengirim file besar berurutan
ignore_user_abort(true);
set_time_limit(0); 

require_once __DIR__ . '/../config/settings.php';
$token_bot = (string)app_setting('telegram_bot_token');
$secret = (string)app_setting('telegram_webhook_secret');
$adminChat = (string)app_setting('telegram_admin_chat_id');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $secret === '' || $token_bot === '' || $adminChat === ''
    || !hash_equals($secret, (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) {
    http_response_code(403); exit;
}
$update = json_decode(file_get_contents('php://input'), true);
$chat = $update['message']['chat']['id'] ?? $update['callback_query']['message']['chat']['id'] ?? '';
if ((string)$chat !== $adminChat) { http_response_code(403); exit; }

// ========================================================================
// SANGAT PENTING: FAST-CLOSE CONNECTION (ANTI-TIMEOUT)
// Beritahu Telegram bahwa pesan sudah diterima (HTTP 200 OK) secepat mungkin,
// agar Telegram tidak memutus koneksi saat bot sedang sibuk upload file besar.
// ========================================================================
ob_start();
echo "OK";
header('Connection: close');
header('Content-Length: ' . ob_get_length());
ob_end_flush();
ob_flush();
flush();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
// ========================================================================

// 1. KONEKSI DATABASE
require_once __DIR__ . '/../config/database.php'; 
global $pdo; 

// ========================================================================
// SISTEM ANTI-LOOPING / ANTI-SPAM TELEGRAM
// ========================================================================
if (isset($update["update_id"])) {
    $update_id = $update["update_id"];
    $cacheDir = __DIR__ . '/../storage/telegram/';
    if (!is_dir($cacheDir)) mkdir($cacheDir, 0750, true);
    $file_cache = $cacheDir . 'processed_updates.txt';
    $processed = file_exists($file_cache) ? file($file_cache, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    
    if (in_array((string)$update_id, $processed)) {
        exit;
    }
    file_put_contents($file_cache, $update_id . PHP_EOL, FILE_APPEND);
    
    if (count($processed) > 100) {
        $processed = array_slice($processed, -100);
        file_put_contents($file_cache, implode(PHP_EOL, $processed) . PHP_EOL);
    }
}
// ========================================================================


// ========================================================================
// BAGIAN A: MENERIMA PESAN TEKS BIASA DARI USER
// ========================================================================
if (isset($update["message"])) {
    $chat_id = $update["message"]["chat"]["id"];
    $pesan_masuk = trim(preg_replace('/\s+/', ' ', strtolower($update["message"]["text"] ?? '')));

    if ($pesan_masuk === '/start') {
        $balasan = "Halo! Saya Asisten Cerdas SILANGKAR. 🚢\n\nUntuk mencari file pegawai secara interaktif, ketik:\n*cek file [nama pegawai]*\n\nContoh:\n`cek file zailani`\n`cek file abdul ahmad`";
        kirimPesan($chat_id, $balasan, $token_bot);
    } 
    elseif (preg_match('/^cek file (.*?)$/i', $pesan_masuk, $matches)) {
        $input_pegawai = trim($matches[1]);
        $pegawai_like  = '%' . str_replace(' ', '%', $input_pegawai) . '%';

        try {
            $stmtUser = $pdo->prepare("SELECT id_user, nama_lengkap FROM users WHERE LOWER(nama_lengkap) LIKE LOWER(:pegawai) LIMIT 1");
            $stmtUser->execute([':pegawai' => $pegawai_like]);
            $user = $stmtUser->fetch(PDO::FETCH_OBJ);

            if ($user) {
                $stmtCat = $pdo->prepare("SELECT DISTINCT kategori_laporan FROM reports_master WHERE id_user = ?");
                $stmtCat->execute([$user->id_user]);
                $categories = $stmtCat->fetchAll(PDO::FETCH_OBJ);

                if (count($categories) > 0) {
                    $keyboard = [];
                    foreach ($categories as $cat) {
                        $keyboard[] = [['text' => "📂 " . $cat->kategori_laporan, 'callback_data' => "cat_" . $user->id_user . "_" . $cat->kategori_laporan]];
                    }
                    $pesan = "👤 Pegawai: *" . $user->nama_lengkap . "*\n\nSilakan pilih Kategori Laporan yang ingin dicari:";
                    kirimKeyboard($chat_id, $pesan, $keyboard, $token_bot);
                } else {
                    kirimPesan($chat_id, "👤 Pegawai *" . $user->nama_lengkap . "* ditemukan, tapi belum pernah mengunggah laporan apapun.", $token_bot);
                }
            } else {
                kirimPesan($chat_id, "📭 Pegawai dengan nama *" . ucwords($input_pegawai) . "* tidak ditemukan di database.", $token_bot);
            }
        } catch (PDOException $e) {
            kirimPesan($chat_id, "❌ Terjadi kesalahan database.", $token_bot);
        }
    } 
    else {
        kirimPesan($chat_id, "❌ Perintah tidak dikenali.\nKetik: `cek file [nama pegawai]`", $token_bot);
    }
}

// ========================================================================
// BAGIAN B: MENERIMA KLIK DARI TOMBOL INLINE (CALLBACK QUERY)
// ========================================================================
elseif (isset($update["callback_query"])) {
    $callback_query = $update["callback_query"];
    $chat_id = $callback_query["message"]["chat"]["id"];
    $data_klik = $callback_query["data"];
    
    eksekusiCurl("https://api.telegram.org/bot" . $token_bot . "/answerCallbackQuery", ['callback_query_id' => $callback_query["id"]]);

    try {
        if (strpos($data_klik, 'cat_') === 0) {
            list($prefix, $id_user, $kategori) = explode('_', $data_klik, 3);
            
            $stmtSub = $pdo->prepare("SELECT DISTINCT sub_kategori FROM reports_master WHERE id_user = ? AND kategori_laporan = ?");
            $stmtSub->execute([$id_user, $kategori]);
            $subs = $stmtSub->fetchAll(PDO::FETCH_OBJ);

            $keyboard = [];
            foreach ($subs as $sub) {
                $keyboard[] = [['text' => "📍 " . $sub->sub_kategori, 'callback_data' => "sub_" . $id_user . "_" . $kategori . "_" . $sub->sub_kategori]];
            }
            
            kirimKeyboard($chat_id, "Kategori Terpilih: *" . $kategori . "*\n\nSilakan pilih Lokasi Pemeriksaan:", $keyboard, $token_bot);
        }
        
        elseif (strpos($data_klik, 'sub_') === 0) {
            list($prefix, $id_user, $kategori, $sub_kategori) = explode('_', $data_klik, 4);
            
            $stmtRep = $pdo->prepare("SELECT id_report, waktu_upload, nama_kapal FROM reports_master WHERE id_user = ? AND kategori_laporan = ? AND sub_kategori = ? ORDER BY waktu_upload DESC LIMIT 10");
            $stmtRep->execute([$id_user, $kategori, $sub_kategori]);
            $reports = $stmtRep->fetchAll(PDO::FETCH_OBJ);

            $keyboard = [];
            foreach ($reports as $rep) {
                $tgl = date('d-m-Y', strtotime($rep->waktu_upload));
                $nama_kapal = $rep->nama_kapal ?: 'Tanpa Kapal';
                $teks_tombol = "📅 " . $tgl . " (" . $nama_kapal . ")";
                
                $keyboard[] = [['text' => $teks_tombol, 'callback_data' => "get_" . $rep->id_report]];
            }
            
            kirimKeyboard($chat_id, "Filter: *" . $kategori . " - " . $sub_kategori . "*\n\nSilakan pilih Laporan (Tanggal & Kapal) yang ingin diunduh filenya:", $keyboard, $token_bot);
        }

        elseif (strpos($data_klik, 'get_') === 0) {
            $id_report = str_replace('get_', '', $data_klik);
            
            $stmtFiles = $pdo->prepare("SELECT jenis_syarat, nama_file_asli, nama_file_sistem FROM report_files WHERE id_report = ?");
            $stmtFiles->execute([$id_report]);
            $files = $stmtFiles->fetchAll(PDO::FETCH_OBJ);

            $jumlah_total = count($files);

            if ($jumlah_total > 0) {
                kirimPesan($chat_id, "⏳ Menyiapkan *$jumlah_total dokumen* dari server...\n_(Harap tunggu, sistem mengirim file satu per satu...)_", $token_bot);
                
                $berhasil_dikirim = 0;

                foreach ($files as $file) {
                    $path_file = __DIR__ . '/uploads/reports/' . $file->nama_file_sistem; 
                    
                    if (file_exists($path_file)) {
                        // PERBAIKAN FATAL: Hilangkan karakter khusus pada nama file yang bikin Markdown Error
                        $nama_asli_aman = str_replace(['_', '*', '[', ']', '(', ')', '`'], ' ', $file->nama_file_asli);$caption = "📄 *" . $file->jenis_syarat . "*\n(" . $nama_asli_aman . ")";
                        
                        // Kirim dokumen dan periksa status balasan API Telegram
                        $hasil = kirimDokumen($chat_id,$path_file, $caption,$token_bot);
                        
                        // Validasi Nyata: Hanya hitung jika Telegram menjawab "ok": true
                        if (isset($hasil['ok']) && $hasil['ok'] === true) {$berhasil_dikirim++;
                        } else {
                            // Tulis pesan error ke Telegram jika file ditolak API
                            $alasan = isset($hasil['description']) ?$hasil['description'] : 'Error tidak diketahui';
                            kirimPesan($chat_id, "❌ Gagal mengirim: *$nama_asli_aman*\nAlasan: $alasan", $token_bot);
                        }
                        
                        // Jeda 3 detik agar sangat aman dari Flood Control
                        usleep(3000000); 
                    } else {
                        kirimPesan($chat_id, "❌ File fisik *" . $file->jenis_syarat . "* tidak ditemukan di server.", $token_bot);
                    }
                }
                
                if ($berhasil_dikirim ===$jumlah_total) {
                    kirimPesan($chat_id, "✅ Selesai! Sebanyak *$berhasil_dikirim dari$jumlah_total dokumen* telah berhasil dikirim.", $token_bot);
                } else {
                    kirimPesan($chat_id, "⚠️ Peringatan: Hanya *$berhasil_dikirim dari$jumlah_total dokumen* yang berhasil terkirim. Sisanya gagal karena batasan API Telegram.", $token_bot);
                }
            } else {
                kirimPesan($chat_id, "Maaf, laporan tersebut belum memiliki dokumen persyaratan.", $token_bot);
            }
        }
    } catch (PDOException $e) {
        kirimPesan($chat_id, "❌ Terjadi kesalahan database.",$token_bot);
    }
}

// ========================================================================
// KUMPULAN FUNGSI 
// ========================================================================
function kirimPesan($chat_id, $text,$token) {
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    $data = ['chat_id' => $chat_id, 'text' =>$text, 'parse_mode' => 'Markdown'];
    eksekusiCurl($url,$data);
}

function kirimKeyboard($chat_id,$text, $keyboard,$token) {
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    $data = [
        'chat_id' => $chat_id, 
        'text' => $text, 
        'parse_mode' => 'Markdown',
        'reply_markup' => json_encode(['inline_keyboard' => $keyboard])
    ];
    eksekusiCurl($url,$data);
}

function kirimDokumen($chat_id,$file_path, $caption,$token) {
    $url = "https://api.telegram.org/bot" . $token . "/sendDocument";
    $data = [
        'chat_id' => $chat_id,
        'caption' => $caption,
        'parse_mode' => 'Markdown',
        'document' => new CURLFile($file_path) 
    ];
    
    $response = eksekusiCurl($url,$data);
    $result = json_decode($response, true);
    
    // Fitur Auto-Retry Jika Kena Blokir Anti-Spam (Error 429 Too Many Requests)
    if (isset($result['ok']) &&$result['ok'] === false && $result['error_code'] == 429) {$jeda = isset($result['parameters']['retry_after']) ?$result['parameters']['retry_after'] : 5;
        sleep($jeda + 1); // Tunggu sesuai permintaan Telegram$response = eksekusiCurl($url,$data); // Coba kirim ulang 1x lagi
        $result = json_decode($response, true);
    }
    
    return $result;
}

function eksekusiCurl($url,$data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS,$data);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    
    // Waktu tunggu dimaksimalkan agar dokumen besar tidak terpotong
    curl_setopt($ch, CURLOPT_TIMEOUT, 120); 
    
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
?>