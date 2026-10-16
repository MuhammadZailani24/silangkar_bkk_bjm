<?php
// File: src/Models/User.php

class User {
    public static function getAll($pdo) {
        $stmt = $pdo->query("SELECT u.*, w.nama_wilayah 
                               FROM users u 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               ORDER BY u.role ASC, u.nama_lengkap ASC");
        return $stmt->fetchAll();
    }

    // Ambil data spesifik berdasarkan ID User
    public static function getById($pdo, $id_user) {
        $stmt = $pdo->prepare("SELECT u.*, w.nama_wilayah 
                               FROM users u 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE u.id_user = ?");
        $stmt->execute([$id_user]);
        return $stmt->fetch();
    }

    // Update Email dan No HP
    public static function updateProfile($pdo, $id_user, $email, $no_hp) {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, no_hp = ? WHERE id_user = ?");
        return $stmt->execute([$email, $no_hp, $id_user]);
    }

    public static function delete($pdo, $id_user) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
        return $stmt->execute([$id_user]);
    }

    public static function resetPassword($pdo, $id_user, $new_hashed_password) {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        return $stmt->execute([$new_hashed_password, $id_user]);
    }

    public static function promote($pdo, $id_user) {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id_user = ?");
        return $stmt->execute([$id_user]);
    }
}
?>