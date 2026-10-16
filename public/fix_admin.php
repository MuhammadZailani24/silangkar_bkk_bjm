<?php
// File: public/fix_admin.php
require_once '../config/config.php';
require_once '../config/database.php';

$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username = ?");
    $stmt->execute([$username]);

    if ($stmt->rowCount() > 0) {
        $update = $pdo->prepare("UPDATE users SET password = ?, role = 'admin' WHERE username = ?");
        $update->execute([$hashed_password, $username]);
        echo "<h2 style='color:green;'>BERHASIL: Password Admin telah di-reset!</h2>";
    } else {
        $insert = $pdo->prepare("INSERT INTO users (nama_lengkap, username, password, role, id_wilayah) VALUES ('Super Administrator', ?, ?, 'admin', 7)");
        $insert->execute([$username, $hashed_password]);
        echo "<h2 style='color:green;'>BERHASIL: Akun Admin baru telah dibuat!</h2>";
    }
    
    echo "<p>Silakan login dengan Username: <b>admin</b> | Password: <b>admin123</b></p>";
    echo "<br><a href='" . BASE_URL . "/login'>Klik di sini untuk ke Halaman Login</a>";

} catch (PDOException $e) {
    echo "<h2 style='color:red;'>ERROR: " . $e->getMessage() . "</h2>";
}
?>