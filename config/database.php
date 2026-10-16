<?php
$host = 'localhost';
$dbname = 'silangkar';
$user = 'root'; // Username default XAMPP
$pass = '';     // Password default XAMPP kosong

try {
    // Membuat koneksi PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    
    // Set PDO error mode ke Exception agar mudah proses debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode menjadi Object
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
    
} catch (PDOException $e) {
    // Hentikan eksekusi jika gagal terkoneksi
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>