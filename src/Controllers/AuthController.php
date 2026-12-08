<?php
// File: src/Controllers/AuthController.php

class AuthController {

    public static function register($pdo) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $invite = (string)app_setting('registration_code');
            if ($invite === '' || !is_string($_POST['registration_code'] ?? null) || !hash_equals($invite, $_POST['registration_code'])) {
                $_SESSION['error'] = 'Registrasi memerlukan kode undangan dari administrator.';
                header('Location: ' . BASE_URL . '/register'); exit;
            }
            $username = trim($_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $nama_lengkap = trim($_POST['nama_lengkap']);
            $id_wilayah = intval($_POST['id_wilayah']);
            $role = 'pegawai';

            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "Username sudah digunakan!";
                header("Location: " . BASE_URL . "/register");
                exit;
            }

            $insert = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, id_wilayah, role) VALUES (?, ?, ?, ?, ?)");
            if ($insert->execute([$username, $password, $nama_lengkap, $id_wilayah, $role])) {
                $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
                header("Location: " . BASE_URL . "/login");
                exit;
            } else {
                $_SESSION['error'] = "Gagal melakukan registrasi.";
                header("Location: " . BASE_URL . "/register");
                exit;
            }
        }
    }

    public static function login($pdo) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Validasi Captcha
            $input_captcha = strtoupper(trim($_POST['captcha'] ?? ''));
            $sesi_captcha = strtoupper($_SESSION['captcha'] ?? '');

            unset($_SESSION['captcha']);
            if ($sesi_captcha === '' || $input_captcha !== $sesi_captcha) {
                $_SESSION['error'] = "Kode Captcha tidak sesuai! Silakan coba lagi.";
                header("Location: " . BASE_URL . "/login");
                exit;
            }

            $username = trim($_POST['username']);
            $password = $_POST['password'];

            $stmt = $pdo->prepare("SELECT u.*, w.nama_wilayah FROM users u LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah WHERE u.username = ? AND u.deleted_at IS NULL");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user->password)) {
                
                // --- PENAMBAHAN SISTEM TOKEN ---
                // 1. Buat token acak (bisa gunakan bin2hex atau session_create_id)
                $session_token = bin2hex(random_bytes(16));

                // 2. Simpan token ke database untuk user ini
                // Pastikan kolom 'session_token' sudah Anda buat di tabel 'users'
                $update_token = $pdo->prepare("UPDATE users SET session_token = ? WHERE id_user = ? AND deleted_at IS NULL");
                $update_token->execute([$session_token, $user->id_user]);
                if ($update_token->rowCount() !== 1) {
                    $_SESSION['error'] = 'Username atau password salah!';
                    header('Location: ' . BASE_URL . '/login'); exit;
                }
                // -------------------------------

                $_SESSION['id_user'] = $user->id_user;
                $_SESSION['username'] = $user->username;
                $_SESSION['nama_lengkap'] = $user->nama_lengkap;
                $_SESSION['role'] = $user->role;
                $_SESSION['id_wilayah'] = $user->id_wilayah;
                $_SESSION['nama_wilayah'] = $user->nama_wilayah ?? '-';
                
                // 3. Simpan token ke session browser saat ini
                $_SESSION['session_token'] = $session_token;

                session_regenerate_id(true);

                $role = strtolower(trim($user->role));
                
                // Admin langsung diarahkan ke Beranda
                if ($role == 'admin') {
                    header("Location: " . BASE_URL . "/admin-office"); 
                } else {
                    header("Location: " . BASE_URL . "/dashboard-pegawai");
                }
                exit;
                
            } else {
                $_SESSION['error'] = "Username atau password salah!";
                header("Location: " . BASE_URL . "/login");
                exit;
            }
        }
    }

    public static function logout($pdo = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // --- PENAMBAHAN: Hapus token di database saat logout manual ---
        if (isset($_SESSION['id_user']) && $pdo !== null) {
            $stmt = $pdo->prepare("UPDATE users SET session_token = NULL WHERE id_user = ? AND session_token = ?");
            $stmt->execute([$_SESSION['id_user'], $_SESSION['session_token'] ?? '']);
        }
        // -------------------------------------------------------------

        session_unset();
        session_destroy();
        header("Location: " . BASE_URL . "/home");
        exit;
    }
}
?>