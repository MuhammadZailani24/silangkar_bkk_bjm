<?php
// File: src/Controllers/ProfileController.php

class ProfileController {

    // Menampilkan halaman form profil
    public static function index($pdo) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['id_user'])) {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        $id_user = $_SESSION['id_user'];
        
        $stmt = $pdo->prepare("SELECT u.*, w.nama_wilayah 
                               FROM users u 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE u.id_user = ?");
        $stmt->execute([$id_user]);
        $user = $stmt->fetch(PDO::FETCH_OBJ);

        require_once __DIR__ . '/../../views/profile.php';
    }

    // Memproses update data profil
    public static function update($pdo) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['id_user'])) {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id_user = $_SESSION['id_user'];
            
            $nama_lengkap = trim($_POST['nama_lengkap']);
            $email = trim($_POST['email']);
            $no_hp = trim($_POST['no_hp']);
            $password = $_POST['password'];

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, password = ? WHERE id_user = ? AND deleted_at IS NULL");
                $result = $stmt->execute([$nama_lengkap, $email, $no_hp, $hashed_password, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ? WHERE id_user = ? AND deleted_at IS NULL");
                $result = $stmt->execute([$nama_lengkap, $email, $no_hp, $id_user]);
            }

            if ($result) {
                $_SESSION['nama_lengkap'] = $nama_lengkap; 
                $_SESSION['success'] = "Profil berhasil diperbarui!";
            } else {
                $_SESSION['error'] = "Gagal memperbarui profil.";
            }

            header("Location: " . BASE_URL . "/profile");
            exit;
        }
    }
}
?>