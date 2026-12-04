<?php
// File: src/Helpers/BackupHelper.php

class BackupHelper {

    // Fungsi untuk mengekspor database ke format SQL
    public static function exportDatabase($pdo) {
        $tables = [];
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        $sql = "-- SILANGKAR Database Backup\n";
        $sql .= "-- Waktu Backup: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $stmt = $pdo->query("SELECT * FROM `$table`");
            $numFields = $stmt->columnCount();

            $row2 = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            $sql .= "\n\n" . $row2['Create Table'] . ";\n\n";

            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $sql .= "INSERT INTO `$table` VALUES(";
                for ($i = 0; $i < $numFields; $i++) {
                    if (!isset($row[$i])) {
                        $sql .= "NULL";
                    } else {
                        $escaped = $pdo->quote((string)$row[$i]);
                        $sql .= $escaped;
                    }
                    if ($i < ($numFields - 1)) {
                        $sql .= ",";
                    }
                }
                $sql .= ");\n";
            }
        }
        $sql .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";
        return $sql;
    }

    // Fungsi untuk membuat paket zip terstruktur berdasarkan Kategori -> Sub Kategori -> Syarat
    public static function createBackupPackage($pdo) {
        $backupDir = __DIR__ . '/../../storage/backups/';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        $filename = 'silangkar_backup_' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4)) . '.zip';
        $filePath = $backupDir . $filename;

        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            // 1. Masukkan data database SQL ke dalam zip
            $sqlContent = self::exportDatabase($pdo);
            $zip->addFromString('database_backup.sql', $sqlContent);
            $manifest = [];

            // 2. Masukkan file laporan pegawai secara terstruktur: Kategori -> Sub Kategori -> Nama Kapal -> Jenis Syarat
            $stmtReports = $pdo->query("
                SELECT rm.*, rf.jenis_syarat, rf.nama_file_asli, rf.nama_file_sistem 
                FROM reports_master rm 
                JOIN report_files rf ON rm.id_report = rf.id_report
            ");
            while ($row = $stmtReports->fetch(PDO::FETCH_ASSOC)) {
                $kategori = self::sanitizeFolder($row['kategori_laporan'] ?? 'Tanpa_Kategori');
                $subKategori = self::sanitizeFolder($row['sub_kategori'] ?? 'Tanpa_Sub');
                $namaKapal = self::sanitizeFolder($row['nama_kapal'] ?? 'Tanpa_Nama_Kapal');
                $jenisSyarat = self::sanitizeFolder($row['jenis_syarat'] ?? 'Dokumen');
                
                $fileNameSistem = $row['nama_file_sistem'];
                $fileNameAsli = self::sanitizeFolder(basename(str_replace('\\', '/', $row['nama_file_asli'])));
                
                $physicalPath = __DIR__ . '/../../public/uploads/reports/' . $fileNameSistem;
                if (file_exists($physicalPath)) {
                    $zipPath = "Laporan_Pemeriksaan/{$kategori}/{$subKategori}/{$namaKapal}_ID{$row['id_report']}/{$jenisSyarat}/{$fileNameAsli}";
                    
                    // Antisipasi jika ada nama file asli yang sama persis di folder yang sama
                    $counter = 1;
                    while ($zip->locateName($zipPath) !== false) {
                        $info = pathinfo($fileNameAsli);
                        $newName = $info['filename'] . '_' . $counter . '.' . ($info['extension'] ?? '');
                        $zipPath = "Laporan_Pemeriksaan/{$kategori}/{$subKategori}/{$namaKapal}_ID{$row['id_report']}/{$jenisSyarat}/{$newName}";
                        $counter++;
                    }

                    $zip->addFile($physicalPath, $zipPath);
                    $manifest[] = ['archive_path' => $zipPath, 'restore_path' => "public/uploads/" . (isset($row['id_report']) ? "reports/" : "admin_docs/") . basename($fileNameSistem)];
                }
            }

            // 3. Masukkan dokumen admin secara terstruktur: Dokumen_Admin -> Jenis Dokumen
            $stmtAdminDocs = $pdo->query("SELECT * FROM admin_documents");
            while ($row = $stmtAdminDocs->fetch(PDO::FETCH_ASSOC)) {
                $jenisDoc = self::sanitizeFolder($row['jenis_doc'] ?? 'Lainnya');
                $fileNameSistem = $row['nama_file_sistem'] ?? '';
                $fileNameAsli = self::sanitizeFolder(basename(str_replace('\\', '/', $row['nama_file_asli'] ?? $fileNameSistem)));

                $physicalPath = __DIR__ . '/../../public/uploads/admin_docs/' . $fileNameSistem;
                if (file_exists($physicalPath)) {
                    $zipPath = "Dokumen_Admin/{$jenisDoc}/{$fileNameAsli}";
                    
                    $counter = 1;
                    while ($zip->locateName($zipPath) !== false) {
                        $info = pathinfo($fileNameAsli);
                        $newName = $info['filename'] . '_' . $counter . '.' . ($info['extension'] ?? '');
                        $zipPath = "Dokumen_Admin/{$jenisDoc}/{$newName}";
                        $counter++;
                    }

                    $zip->addFile($physicalPath, $zipPath);
                    $manifest[] = ['archive_path' => $zipPath, 'restore_path' => "public/uploads/" . (isset($row['id_report']) ? "reports/" : "admin_docs/") . basename($fileNameSistem)];
                }
            }

            $zip->addFromString('restore_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
            if (!$zip->close()) return false;
            return $filePath;
        }
        return false;
    }

    // Helper untuk membersihkan karakter yang tidak valid pada nama folder di file ZIP
    private static function sanitizeFolder($string) {
        $string = preg_replace('/[\\/:*?"<>|]/', '_', $string);
        return trim($string, ' .') ?: 'Tanpa_Nama';
    }

    // PROSES BACKUP OTOMATIS (Dijalankan setiap hari Sabtu)
    public static function runAutomaticBackup($pdo) {
        $backupDir = __DIR__ . '/../../storage/backups/';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        // Cek apakah hari ini hari Sabtu (w = 6)
        $isSaturday = (date('w') == 6);

        if ($isSaturday) {
            $currentWeek = date('Y-W'); // Tahun dan nomor minggu berjalan
            $markerFile = $backupDir . 'last_weekly_backup.txt';
            $lastBackupWeek = file_exists($markerFile) ? trim(file_get_contents($markerFile)) : '';

            // Jika minggu ini belum pernah dibackup otomatis
            if ($lastBackupWeek !== $currentWeek) {
                $path = self::createBackupPackage($pdo);
                if ($path) {
                    file_put_contents($markerFile, $currentWeek);
                    // Bersihkan arsip backup yang usianya lebih dari 30 hari
                    self::cleanOldBackups($backupDir, 30);
                }
            }
        }
    }

    private static function cleanOldBackups($dir, $keepDays = 30) {
        $files = glob($dir . 'silangkar_backup_*.zip');
        $now = time();
        foreach ($files as $file) {
            if (is_file($file)) {
                if ($now - filemtime($file) >= 60 * 60 * 24 * $keepDays) {
                    unlink($file);
                }
            }
        }
    }
}
?>