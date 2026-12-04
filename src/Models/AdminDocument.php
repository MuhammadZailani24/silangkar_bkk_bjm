<?php
// File: src/Models/AdminDocument.php

class AdminDocument {

    public static function getByJenis($pdo, $jenis) {
        $stmt = $pdo->prepare("SELECT * FROM admin_documents WHERE jenis_doc = ? ORDER BY waktu_upload DESC");
        $stmt->execute([$jenis]);
        return $stmt->fetchAll();
    }

    public static function create($pdo, $jenis, $nama_asli, $nama_sistem, $ukuran) {
        $stmt = $pdo->prepare("INSERT INTO admin_documents (jenis_doc, nama_file_asli, nama_file_sistem, ukuran_file, waktu_upload) VALUES (?, ?, ?, ?, NOW())");
        return $stmt->execute([$jenis, $nama_asli, $nama_sistem, $ukuran]);
    }

    public static function delete($pdo, $id_doc) {
        $stmt = $pdo->prepare("SELECT * FROM admin_documents WHERE id_doc = ?");
        $stmt->execute([$id_doc]);
        $doc = $stmt->fetch();
        
        if ($doc) {
            $del = $pdo->prepare("DELETE FROM admin_documents WHERE id_doc = ?");
            $del->execute([$id_doc]);
            if ($del->rowCount() !== 1) return false;
            $filePath = __DIR__ . '/../../public/uploads/admin_docs/' . basename($doc->nama_file_sistem);
            if (is_file($filePath) && !unlink($filePath)) error_log('[SILANGKAR] Dokumen yatim perlu dibersihkan');
            return true;
        }
        return false;
    }
}
?>