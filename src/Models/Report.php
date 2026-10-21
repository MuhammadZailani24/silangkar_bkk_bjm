<?php
// File: src/Models/Report.php

class Report {

    public static function createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status = 'selesai') {
        $stmt = $pdo->prepare("INSERT INTO reports_master (id_user, id_wilayah, kategori_laporan, sub_kategori, nama_kapal, tanggal_pemeriksaan, status, waktu_upload) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status]);
        $id_report = $pdo->lastInsertId();

        if ($status === 'selesai') {
            self::kirimNotifikasiTelegram($pdo, $id_report);
        }
        return $id_report;
    }

    public static function updateMaster($pdo, $id_report, $id_user, $nama_kapal, $tanggal, $status) {
        $stmt = $pdo->prepare("UPDATE reports_master SET id_user = ?, nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ?");
        $result = $stmt->execute([$id_user, $nama_kapal, $tanggal, $status, $id_report]);

        if ($result && $status === 'selesai') {
            self::kirimNotifikasiTelegram($pdo, $id_report);
        }
        return $result;
    }

    public static function getDraftsByWilayah($pdo, $id_wilayah) {
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap AS nama_pembuat, u.role 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               WHERE rm.id_wilayah = ? AND rm.status = 'draft' 
                               ORDER BY rm.waktu_upload DESC");
        $stmt->execute([$id_wilayah]);
        return $stmt->fetchAll();
    }

    public static function addFile($pdo, $id_report, $jenis_syarat, $nama_asli, $nama_sistem, $ukuran) {
        $stmt = $pdo->prepare("INSERT INTO report_files (id_report, jenis_syarat, nama_file_asli, nama_file_sistem, ukuran_file) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$id_report, $jenis_syarat, $nama_asli, $nama_sistem, $ukuran]);
    }

    public static function getByWilayah($pdo, $id_wilayah) {
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE u.id_wilayah = ? AND rm.status = 'selesai'
                               ORDER BY rm.waktu_upload DESC");
        $stmt->execute([$id_wilayah]);
        return $stmt->fetchAll();
    }

    public static function getById($pdo, $id_report) {
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE rm.id_report = ?");
        $stmt->execute([$id_report]);
        return $stmt->fetch();
    }

    public static function getFilesByReportId($pdo, $id_report) {
        $stmt = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
        $stmt->execute([$id_report]);
        return $stmt->fetchAll();
    }

    // Validasi ketat: Draft pegawai hanya bisa dihapus oleh pembuatnya sendiri ($id_user)
    public static function deleteDraftByOwner($pdo, $id_report, $id_user) {
        $stmt = $pdo->prepare("SELECT rm.*, u.role FROM reports_master rm JOIN users u ON rm.id_user = u.id_user WHERE rm.id_report = ? AND rm.status = 'draft'");
        $stmt->execute([$id_report]);
        $report = $stmt->fetch();

        if (!$report) return false;

        // Jika draft dibuat oleh admin, pegawai tidak boleh menghapusnya
        if (strtolower($report->role) === 'admin') {
            return false;
        }

        // Jika draft dibuat oleh pegawai, pastikan id_user yang menghapus sama dengan id_user pembuat
        if ($report->id_user != $id_user) {
            return false;
        }

        $stmtFiles = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
        $stmtFiles->execute([$id_report]);
        $files = $stmtFiles->fetchAll();

        foreach($files as $f) {
            $filePath = __DIR__ . '/../../public/uploads/reports/' . $f->nama_file_sistem;
            if(file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $del = $pdo->prepare("DELETE FROM reports_master WHERE id_report = ?");
        return $del->execute([$id_report]);
    }

    public static function deleteReportByOwner($pdo, $id_report, $id_user) {
        $stmt = $pdo->prepare("SELECT * FROM reports_master WHERE id_report = ? AND id_user = ?");
        $stmt->execute([$id_report, $id_user]);
        $report = $stmt->fetch();
        if (!$report) return false;

        $stmtFiles = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
        $stmtFiles->execute([$id_report]);
        $files = $stmtFiles->fetchAll();

        foreach($files as $f) {
            $filePath = __DIR__ . '/../../public/uploads/reports/' . $f->nama_file_sistem;
            if(file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $del = $pdo->prepare("DELETE FROM reports_master WHERE id_report = ?");
        return $del->execute([$id_report]);
    }

    public static function deleteSingleFile($pdo, $id_file, $id_user) {
        $stmt = $pdo->prepare("SELECT rf.*, rm.id_user FROM report_files rf JOIN reports_master rm ON rf.id_report = rm.id_report WHERE rf.id_file = ? AND rm.id_user = ?");
        $stmt->execute([$id_file, $id_user]);
        $file = $stmt->fetch();

        if($file) {
            $filePath = __DIR__ . '/../../public/uploads/reports/' . $file->nama_file_sistem;
            if(file_exists($filePath)) {
                unlink($filePath);
            }
            $del = $pdo->prepare("DELETE FROM report_files WHERE id_file = ?");
            return $del->execute([$id_file]);
        }
        return false;
    }

    public static function addSingleFileToReport($pdo, $id_report, $syarat, $nama_asli, $nama_sistem, $ukuran, $id_user) {
        $stmt = $pdo->prepare("SELECT id_user FROM reports_master WHERE id_report = ? AND id_user = ?");
        $stmt->execute([$id_report, $id_user]);
        if($stmt->rowCount() > 0) {
            $stmtIns = $pdo->prepare("INSERT INTO report_files (id_report, jenis_syarat, nama_file_asli, nama_file_sistem, ukuran_file) VALUES (?, ?, ?, ?, ?)");
            return $stmtIns->execute([$id_report, $syarat, $nama_asli, $nama_sistem, $ukuran]);
        }
        return false;
    }

    public static function getAll($pdo) {
        $stmt = $pdo->query("SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE rm.status = 'selesai'
                               ORDER BY rm.waktu_upload DESC");
        return $stmt->fetchAll();
    }

    private static function kirimNotifikasiTelegram($pdo, $id_report) {
        $token_bot = "8765140180:AAHqWYwxxl9CU7aE1bmprBhwxK0U0mOe_5g";
        $admin_chat_id = "7279608699"; 

        $stmt = $pdo->prepare("
            SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
            FROM reports_master rm 
            JOIN users u ON rm.id_user = u.id_user 
            LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
            WHERE rm.id_report = ?
        ");
        $stmt->execute([$id_report]);
        $data = $stmt->fetch(PDO::FETCH_OBJ);

        if ($data) {
            $nama_pegawai = $data->nama_lengkap;
            $kategori     = $data->kategori_laporan;
            $sub_kategori = $data->sub_kategori ?: '-';
            $wilayah      = $data->nama_wilayah ?: 'Kantor Induk';
            $nama_kapal   = !empty($data->nama_kapal) ? "\n⚓ *Kapal:* " . $data->nama_kapal : "";

            $pesan = "📢 *LAPORAN PEMERIKSAAN BARU!* 🚢\n\n" .
                     "👤 *Pegawai:* " . $nama_pegawai . "\n" .
                     "📁 *Kategori:* " . $kategori . "\n" .
                     "📑 *Jenis/Sub:* " . $sub_kategori . "\n" .
                     "🏢 *Wilayah Kerja:* " . $wilayah . 
                     $nama_kapal . "\n\n" .
                     "_Silakan buka dashboard admin SILANGKAR untuk memeriksa berkas._";

            $url = "https://api.telegram.org/bot" . $token_bot . "/sendMessage";
            $postData = [
                'chat_id'    => $admin_chat_id,
                'text'       => $pesan,
                'parse_mode' => 'Markdown'
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}
?>