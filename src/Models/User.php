<?php
// File: src/Models/User.php

class User {
    public static function getAll($pdo) {
        $stmt = $pdo->query("SELECT u.*, w.nama_wilayah 
                               FROM users u 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE u.deleted_at IS NULL
                               ORDER BY u.role ASC, u.nama_lengkap ASC");
        return $stmt->fetchAll();
    }

    // Ambil data spesifik berdasarkan ID User
    public static function getById($pdo, $id_user) {
        $stmt = $pdo->prepare("SELECT u.*, w.nama_wilayah 
                               FROM users u 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE u.id_user = ? AND u.deleted_at IS NULL");
        $stmt->execute([$id_user]);
        return $stmt->fetch();
    }

    // Update Email dan No HP
    public static function updateProfile($pdo, $id_user, $email, $no_hp) {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, no_hp = ? WHERE id_user = ? AND deleted_at IS NULL");
        return $stmt->execute([$email, $no_hp, $id_user]);
    }

    /** Remove account access without cascading deletion of historical reports. */
    public static function delete($pdo, $id_user): bool {
        // Keep id_user, name, role and region for archive joins and contributor history.
        // Release the username and invalidate all credentials; the deleted row is not a login account.
        $tombstone = '_deleted_' . bin2hex(random_bytes(16));
        $unusablePassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users
            SET deleted_at = NOW(), username = ?, password = ?, email = NULL, no_hp = NULL, session_token = NULL
            WHERE id_user = ? AND deleted_at IS NULL");
        $stmt->execute([$tombstone, $unusablePassword, (int)$id_user]);
        return $stmt->rowCount() === 1;
    }

    public static function resetPassword($pdo, $id_user, $new_hashed_password) {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ? AND deleted_at IS NULL");
        return $stmt->execute([$new_hashed_password, $id_user]);
    }

    public static function promote($pdo, $id_user) {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id_user = ? AND deleted_at IS NULL");
        return $stmt->execute([$id_user]);
    }
}
?>