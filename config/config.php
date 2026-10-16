<?php
// File: config.php

// Mulai session untuk login nantinya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set Zona Waktu ke WITA (Banjarmasin/Makassar)
date_default_timezone_set('Asia/Makassar');

// Deteksi otomatis apakah sedang menggunakan Ngrok atau Localhost secara aman
$is_ngrok = strpos($_SERVER['HTTP_HOST'], 'ngrok') !== false;
$protocol = $is_ngrok ? "https://" : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://");
$host = $_SERVER['HTTP_HOST'];

// BASE_URL otomatis menyesuaikan dengan aman
define('BASE_URL', $protocol . $host . '/silangkar/public');


/* =========================================================================
   LANGKAH 3: MIDDLEWARE CEK SINGLE DEVICE LOGIN
   ========================================================================= */

// PENTING: Panggil koneksi database di sini agar $pdo bisa digunakan.
// CATATAN: Jika file koneksi.php Anda ada di dalam folder 'src', 
// ubah baris di bawah ini menjadi: require_once __DIR__ . '/src/koneksi.php';
require_once __DIR__ . '/database.php';

// Panggil variabel koneksi database Anda (biasanya $pdo)
global $pdo; 

// Jika pengguna statusnya sedang login (ada id_user) DAN database ($pdo) tersedia
if (isset($_SESSION['id_user']) && $pdo) {
    
    // 1. Ambil token yang tersimpan di database
    $stmt = $pdo->prepare("SELECT session_token FROM users WHERE id_user = ?");
    $stmt->execute([$_SESSION['id_user']]);
    $db_token = $stmt->fetchColumn();

    // 2. Bandingkan token di browser (session) dengan token di database
    if (isset($_SESSION['session_token']) && $_SESSION['session_token'] !== $db_token) {
        
        // JIKA BERBEDA: Berarti akun ini baru saja login di perangkat/browser lain!
        
        // Hancurkan sesi di perangkat/browser INI
        session_unset();
        session_destroy();
        
        // Mulai sesi baru HANYA untuk menampilkan pesan error ke user
        session_start();
        $_SESSION['error'] = "Sesi Anda berakhir! Akun ini telah login di perangkat lain.";
        
        // Tendang kembali ke halaman login
        header("Location: " . BASE_URL . "/login");
        exit;
    }
}
/* ========================================================================= */
?>