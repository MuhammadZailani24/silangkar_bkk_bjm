<?php
// File: src/Models/Report.php

class Report {

    /**
     * AUTO-PATCH: Membuat tabel pencatatan aktivitas user secara otomatis jika belum ada
     */
    public static function ensureActivityTable($pdo) {
        static $checked = false;
        if ($checked) return;
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user_activity_logs (
                    id_log INT AUTO_INCREMENT PRIMARY KEY,
                    id_user INT NULL,
                    id_report INT NULL,
                    nama_user VARCHAR(150) NOT NULL,
                    nama_wilayah VARCHAR(150) DEFAULT 'Kantor Induk',
                    aksi VARCHAR(50) NOT NULL,
                    kategori_laporan VARCHAR(100) DEFAULT '-',
                    detail_aktivitas TEXT NOT NULL,
                    waktu_aktivitas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_waktu (waktu_aktivitas),
                    INDEX idx_aksi (aksi)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $checked = true;
        } catch (Throwable $e) {
            // Abaikan jika hak akses DDL terbatas
        }
    }

    /**
     * Mencatat setiap aktivitas user ke dalam tabel user_activity_logs
     */
    public static function logActivity($pdo, $id_user, $aksi, $kategori = '-', $nama_kapal = '', $keterangan = '', $id_report = null) {
        try {
            date_default_timezone_set('Asia/Makassar');
            self::ensureActivityTable($pdo);

            $nama_user = 'Pengguna Sistem';
            $nama_wilayah = 'Kantor Induk';

            if (!empty($id_user)) {
                $stmtUser = $pdo->prepare("
                    SELECT u.nama_lengkap, w.nama_wilayah 
                    FROM users u 
                    LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                    WHERE u.id_user = ?
                ");
                $stmtUser->execute([$id_user]);
                $uData = $stmtUser->fetch(PDO::FETCH_OBJ);
                if ($uData) {
                    $nama_user = $uData->nama_lengkap;
                    $nama_wilayah = !empty($uData->nama_wilayah) ? $uData->nama_wilayah : 'Kantor Induk';
                }
            }

            $detail = trim($keterangan);
            if (!empty($nama_kapal)) {
                $detail .= ($detail !== '' ? ' • ' : '') . 'Kapal: ' . $nama_kapal;
            }
            if ($detail === '') {
                $detail = '-';
            }

            $waktuSekarang = date('Y-m-d H:i:s');
            $stmtLog = $pdo->prepare("
                INSERT INTO user_activity_logs (id_user, id_report, nama_user, nama_wilayah, aksi, kategori_laporan, detail_aktivitas, waktu_aktivitas)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtLog->execute([
                $id_user,
                $id_report,
                $nama_user,
                $nama_wilayah,
                $aksi,
                $kategori ?: '-',
                $detail,
                $waktuSekarang
            ]);
        } catch (Throwable $e) {
            // Pastikan pencatatan log tidak mengganggu proses utama user
        }
    }

    public static function createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status = 'selesai') {
        $stmt = $pdo->prepare("INSERT INTO reports_master (id_user, id_wilayah, kategori_laporan, sub_kategori, nama_kapal, tanggal_pemeriksaan, status, waktu_upload) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status]);
        $id_report = $pdo->lastInsertId();

        $displaySub = str_replace(['Dalam Kota', 'Luar Kota', 'Tidak Ada'], ['NON RPL', 'RPL', 'Khusus'], $sub_kategori);

        if ($status === 'selesai') {
            self::logActivity($pdo, $id_user, 'UPLOAD_LAPORAN', $kategori, $nama_kapal, "Mengunggah laporan baru ($displaySub)", $id_report);
            self::kirimNotifikasiTelegram($pdo, $id_report);
        } else {
            self::logActivity($pdo, $id_user, 'BUAT_FOLDER', $kategori, $nama_kapal, "Membuat folder / draft laporan baru ($displaySub)", $id_report);
        }
        return $id_report;
    }

    public static function updateMaster($pdo, $id_report, $id_user, $nama_kapal, $tanggal, $status) {
        $stmtInfo = $pdo->prepare("SELECT kategori_laporan, sub_kategori FROM reports_master WHERE id_report = ?");
        $stmtInfo->execute([$id_report]);
        $info = $stmtInfo->fetch(PDO::FETCH_OBJ);
        $kategori = $info ? $info->kategori_laporan : '-';

        $stmt = $pdo->prepare("UPDATE reports_master SET id_user = ?, nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ?");
        $result = $stmt->execute([$id_user, $nama_kapal, $tanggal, $status, $id_report]);

        if ($result) {
            if ($status === 'selesai') {
                self::logActivity($pdo, $id_user, 'UPLOAD_LAPORAN', $kategori, $nama_kapal, "Menyelesaikan & mengirim folder laporan", $id_report);
                self::kirimNotifikasiTelegram($pdo, $id_report);
            } else {
                self::logActivity($pdo, $id_user, 'UBAH_FOLDER', $kategori, $nama_kapal, "Memperbarui data folder / draft laporan", $id_report);
            }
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
        $ok = $stmt->execute([$id_report, $jenis_syarat, $nama_asli, $nama_sistem, $ukuran]);

        // Jika file ditambahkan ke laporan yang sudah dibuat sebelumnya (bukan saat createMaster awal)
        if ($ok) {
            try {
                $stmtRep = $pdo->prepare("SELECT id_user, kategori_laporan, nama_kapal, TIMESTAMPDIFF(SECOND, waktu_upload, NOW()) AS selisih_detik FROM reports_master WHERE id_report = ?");
                $stmtRep->execute([$id_report]);
                $rep = $stmtRep->fetch(PDO::FETCH_OBJ);
                if ($rep && (int)$rep->selisih_detik > 15) {
                    $aktorId = $_SESSION['id_user'] ?? $rep->id_user;
                    self::logActivity($pdo, $aktorId, 'GANTI_FILE', $rep->kategori_laporan, $rep->nama_kapal, "Mengganti / menambah berkas [$jenis_syarat]: $nama_asli", $id_report);
                }
            } catch (Throwable $e) {}
        }

        return $ok;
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

        $kategori = $report->kategori_laporan ?? '-';
        $nama_kapal = $report->nama_kapal ?? '';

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
        $ok = $del->execute([$id_report]);

        if ($ok) {
            self::logActivity($pdo, $id_user, 'HAPUS_FOLDER', $kategori, $nama_kapal, "Menghapus folder draft laporan", $id_report);
        }

        return $ok;
    }

    public static function deleteReportByOwner($pdo, $id_report, $id_user) {
        $stmt = $pdo->prepare("SELECT * FROM reports_master WHERE id_report = ? AND id_user = ?");
        $stmt->execute([$id_report, $id_user]);
        $report = $stmt->fetch();
        if (!$report) return false;

        $kategori = $report->kategori_laporan ?? '-';
        $nama_kapal = $report->nama_kapal ?? '';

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
        $ok = $del->execute([$id_report]);

        if ($ok) {
            self::logActivity($pdo, $id_user, 'HAPUS_FOLDER', $kategori, $nama_kapal, "Menghapus folder laporan beserta seluruh berkasnya", $id_report);
        }

        return $ok;
    }

    public static function deleteSingleFile($pdo, $id_file, $id_user) {
        $stmt = $pdo->prepare("SELECT rf.*, rm.id_user, rm.kategori_laporan, rm.nama_kapal FROM report_files rf JOIN reports_master rm ON rf.id_report = rm.id_report WHERE rf.id_file = ? AND rm.id_user = ?");
        $stmt->execute([$id_file, $id_user]);
        $file = $stmt->fetch();

        if($file) {
            $jenis_syarat = $file->jenis_syarat ?? 'Berkas';
            $nama_asli = $file->nama_file_asli ?? '-';
            $kategori = $file->kategori_laporan ?? '-';
            $nama_kapal = $file->nama_kapal ?? '';
            $id_report = $file->id_report ?? null;

            $filePath = __DIR__ . '/../../public/uploads/reports/' . $file->nama_file_sistem;
            if(file_exists($filePath)) {
                unlink($filePath);
            }
            $del = $pdo->prepare("DELETE FROM report_files WHERE id_file = ?");
            $ok = $del->execute([$id_file]);

            if ($ok) {
                self::logActivity($pdo, $id_user, 'HAPUS_FILE', $kategori, $nama_kapal, "Menghapus file [$jenis_syarat]: $nama_asli", $id_report);
            }

            return $ok;
        }
        return false;
    }

    public static function addSingleFileToReport($pdo, $id_report, $syarat, $nama_asli, $nama_sistem, $ukuran, $id_user) {
        $stmt = $pdo->prepare("SELECT id_user, kategori_laporan, nama_kapal FROM reports_master WHERE id_report = ? AND id_user = ?");
        $stmt->execute([$id_report, $id_user]);
        $rep = $stmt->fetch(PDO::FETCH_OBJ);

        if($rep) {
            $stmtIns = $pdo->prepare("INSERT INTO report_files (id_report, jenis_syarat, nama_file_asli, nama_file_sistem, ukuran_file) VALUES (?, ?, ?, ?, ?)");
            $ok = $stmtIns->execute([$id_report, $syarat, $nama_asli, $nama_sistem, $ukuran]);

            if ($ok) {
                self::logActivity($pdo, $id_user, 'GANTI_FILE', $rep->kategori_laporan ?? '-', $rep->nama_kapal ?? '', "Mengganti / menambah file [$syarat]: $nama_asli", $id_report);
            }

            return $ok;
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