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
                    INDEX idx_aksi (aksi),
                    INDEX idx_report (id_report)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $checked = true;
        } catch (Throwable $e) {
            // Abaikan jika hak akses DDL terbatas
        }
    }

    /**
     * AUTO-PATCH: Memastikan kolom `petugas_pembantu` tersedia di tabel `reports_master`
     */
    public static function ensureContributorsColumn($pdo) {
        static $checked = false;
        if ($checked) return;
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM reports_master LIKE 'petugas_pembantu'");
            if ($stmt && $stmt->rowCount() === 0) {
                $pdo->exec("ALTER TABLE reports_master ADD COLUMN petugas_pembantu TEXT NULL AFTER id_user");
            }
            $checked = true;
        } catch (Throwable $e) {
            // Tetap lanjut jika sudah ada atau hak DDL terbatas
        }
    }

    /**
     * Mencatat petugas pembuat maupun petugas ke-2, ke-3, dst. yang membantu draft/laporan
     */
    public static function recordContributor($pdo, $id_report, $id_user, $peran = 'pembantu') {
        if (empty($id_report) || empty($id_user)) return;
        try {
            self::ensureContributorsColumn($pdo);

            $stmtRep = $pdo->prepare("SELECT id_user, petugas_pembantu FROM reports_master WHERE id_report = ?");
            $stmtRep->execute([$id_report]);
            $rep = $stmtRep->fetch(PDO::FETCH_OBJ);
            if (!$rep) return;

            if ((int)$rep->id_user === (int)$id_user) {
                return;
            }

            $stmtUser = $pdo->prepare("SELECT nama_lengkap, role FROM users WHERE id_user = ?");
            $stmtUser->execute([$id_user]);
            $u = $stmtUser->fetch(PDO::FETCH_OBJ);
            if (!$u || empty(trim((string)$u->nama_lengkap))) return;

            $namaBaru = trim((string)$u->nama_lengkap);

            $daftarLama = [];
            if (!empty($rep->petugas_pembantu)) {
                foreach (explode(',', (string)$rep->petugas_pembantu) as $item) {
                    $item = trim($item);
                    if ($item !== '') {
                        $daftarLama[] = $item;
                    }
                }
            }

            $sudahAda = false;
            foreach ($daftarLama as $existing) {
                if (mb_strtolower($existing, 'UTF-8') === mb_strtolower($namaBaru, 'UTF-8')) {
                    $sudahAda = true;
                    break;
                }
            }

            if (!$sudahAda) {
                $daftarLama[] = $namaBaru;
                $gabung = implode(', ', $daftarLama);
                $pdo->prepare("UPDATE reports_master SET petugas_pembantu = ? WHERE id_report = ?")
                    ->execute([$gabung, $id_report]);
            }
        } catch (Throwable $e) {
            error_log('[SILANGKAR] Gagal mencatat petugas pembantu: ' . $e->getMessage());
        }
    }

    /**
     * Melampirkan properti nama_pembuat_awal, daftar_petugas, petugas_pembantu, dan jumlah_petugas
     * Mendukung object maupun associative array, serta membaca fallback dari user_activity_logs.
     */
    public static function attachContributorsInfo($pdo, $rows) {
        if (empty($rows)) return $rows;

        $isSingle = is_object($rows) || (is_array($rows) && isset($rows['id_report']));
        $list = $isSingle ? [$rows] : $rows;

        // Kumpulkan semua id_report untuk mengambil kontributor dari log aktivitas (jika ada)
        $reportIds = [];
        foreach ($list as $item) {
            $idRep = is_object($item) ? ($item->id_report ?? null) : ($item['id_report'] ?? null);
            if (!empty($idRep)) {
                $reportIds[] = (int)$idRep;
            }
        }
        $reportIds = array_values(array_unique($reportIds));

        $logContributorsMap = [];
        if (!empty($reportIds)) {
            try {
                $placeholders = implode(',', array_fill(0, count($reportIds), '?'));
                $stmtLogs = $pdo->prepare("
                    SELECT l.id_report, COALESCE(NULLIF(TRIM(u.nama_lengkap), ''), TRIM(l.nama_user)) AS nama_kontributor
                    FROM user_activity_logs l
                    LEFT JOIN users u ON l.id_user = u.id_user
                    WHERE l.id_report IN ($placeholders)
                      AND (u.role IS NULL OR LOWER(u.role) = 'pegawai')
                    ORDER BY l.id_log ASC
                ");
                $stmtLogs->execute($reportIds);
                while ($logRow = $stmtLogs->fetch(PDO::FETCH_OBJ)) {
                    $rid = (int)$logRow->id_report;
                    $nama = trim((string)($logRow->nama_kontributor ?? ''));
                    if ($nama !== '' && $nama !== '-' && $nama !== 'Pengguna Sistem') {
                        $logContributorsMap[$rid][] = $nama;
                    }
                }
            } catch (Throwable $e) {
                // Abaikan jika tabel log belum tersedia
            }
        }

        foreach ($list as &$item) {
            $isObj = is_object($item);
            if (!$isObj && !is_array($item)) continue;

            $idRep       = (int)($isObj ? ($item->id_report ?? 0) : ($item['id_report'] ?? 0));
            $pembuatAwal = trim((string)($isObj
                ? ($item->nama_pembuat ?? ($item->nama_lengkap ?? '-'))
                : ($item['nama_pembuat'] ?? ($item['nama_lengkap'] ?? '-'))));
            $pembantuRaw = trim((string)($isObj
                ? ($item->petugas_pembantu ?? '')
                : ($item['petugas_pembantu'] ?? '')));

            $semua = [];
            $seenLower = [];

            if ($pembuatAwal !== '' && $pembuatAwal !== '-') {
                $semua[] = $pembuatAwal;
                $seenLower[] = mb_strtolower($pembuatAwal, 'UTF-8');
            }

            $pembantuList = [];

            // 1. Dari kolom petugas_pembantu
            if ($pembantuRaw !== '') {
                foreach (explode(',', $pembantuRaw) as $p) {
                    $p = trim($p);
                    $pLower = mb_strtolower($p, 'UTF-8');
                    if ($p !== '' && $p !== '-' && !in_array($pLower, $seenLower, true)) {
                        $semua[] = $p;
                        $seenLower[] = $pLower;
                        $pembantuList[] = $p;
                    }
                }
            }

            // 2. Dari log aktivitas laporan (menangkap pegawai ke-2 yang ikut mengedit/mengunggah berkas)
            if ($idRep > 0 && !empty($logContributorsMap[$idRep])) {
                foreach ($logContributorsMap[$idRep] as $pLog) {
                    $pLower = mb_strtolower($pLog, 'UTF-8');
                    if (!in_array($pLower, $seenLower, true)) {
                        $semua[] = $pLog;
                        $seenLower[] = $pLower;
                        $pembantuList[] = $pLog;
                    }
                }
            }

            $pembantuStr = implode(', ', $pembantuList);
            $daftarStr   = !empty($semua) ? implode(', ', $semua) : $pembuatAwal;
            $jumlah      = count($semua);

            if ($isObj) {
                $item->nama_pembuat_awal = $pembuatAwal;
                $item->petugas_pembantu  = $pembantuStr;
                $item->daftar_petugas    = $daftarStr;
                $item->jumlah_petugas    = $jumlah;
            } else {
                $item['nama_pembuat_awal'] = $pembuatAwal;
                $item['petugas_pembantu']  = $pembantuStr;
                $item['daftar_petugas']    = $daftarStr;
                $item['jumlah_petugas']    = $jumlah;
            }
        }
        unset($item);

        return $isSingle ? $list[0] : $list;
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
        self::ensureContributorsColumn($pdo);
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
        self::ensureContributorsColumn($pdo);

        $stmtInfo = $pdo->prepare("
            SELECT rm.id_user, rm.kategori_laporan, rm.sub_kategori, u.role 
            FROM reports_master rm 
            LEFT JOIN users u ON rm.id_user = u.id_user 
            WHERE rm.id_report = ?
        ");
        $stmtInfo->execute([$id_report]);
        $info = $stmtInfo->fetch(PDO::FETCH_OBJ);
        $kategori = $info ? $info->kategori_laporan : '-';

        $creatorRole = strtolower((string)($info->role ?? ''));
        if ($creatorRole === 'admin') {
            $stmt = $pdo->prepare("UPDATE reports_master SET id_user = ?, nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ?");
            $result = $stmt->execute([$id_user, $nama_kapal, $tanggal, $status, $id_report]);
        } else {
            self::recordContributor($pdo, $id_report, $id_user, 'pembantu');
            $stmt = $pdo->prepare("UPDATE reports_master SET nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ?");
            $result = $stmt->execute([$nama_kapal, $tanggal, $status, $id_report]);
        }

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
        self::ensureContributorsColumn($pdo);
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap AS nama_pembuat, u.role 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               WHERE rm.id_wilayah = ? AND rm.status = 'draft' 
                               ORDER BY rm.waktu_upload DESC");
        $stmt->execute([$id_wilayah]);
        return self::attachContributorsInfo($pdo, $stmt->fetchAll());
    }

    public static function addFile($pdo, $id_report, $jenis_syarat, $nama_asli, $nama_sistem, $ukuran) {
        $stmt = $pdo->prepare("INSERT INTO report_files (id_report, jenis_syarat, nama_file_asli, nama_file_sistem, ukuran_file) VALUES (?, ?, ?, ?, ?)");
        $ok = $stmt->execute([$id_report, $jenis_syarat, $nama_asli, $nama_sistem, $ukuran]);

        if ($ok && !empty($_SESSION['id_user'])) {
            self::recordContributor($pdo, $id_report, $_SESSION['id_user'], 'pembantu');
        }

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
        self::ensureContributorsColumn($pdo);
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, u.nama_lengkap AS nama_pembuat, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON COALESCE(rm.id_wilayah, u.id_wilayah) = w.id_wilayah 
                               WHERE u.id_wilayah = ? AND rm.status = 'selesai'
                               ORDER BY rm.waktu_upload DESC");
        $stmt->execute([$id_wilayah]);
        return self::attachContributorsInfo($pdo, $stmt->fetchAll());
    }

    public static function getById($pdo, $id_report) {
        self::ensureContributorsColumn($pdo);
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, u.nama_lengkap AS nama_pembuat, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON COALESCE(rm.id_wilayah, u.id_wilayah) = w.id_wilayah 
                               WHERE rm.id_report = ?");
        $stmt->execute([$id_report]);
        return self::attachContributorsInfo($pdo, $stmt->fetch());
    }

    public static function getFilesByReportId($pdo, $id_report) {
        $stmt = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
        $stmt->execute([$id_report]);
        return $stmt->fetchAll();
    }

    public static function deleteDraftByOwner($pdo, $id_report, $id_user) {
        $stmt = $pdo->prepare("SELECT rm.*, u.role FROM reports_master rm JOIN users u ON rm.id_user = u.id_user WHERE rm.id_report = ? AND rm.status = 'draft'");
        $stmt->execute([$id_report]);
        $report = $stmt->fetch();

        if (!$report) return false;
        if (strtolower($report->role) === 'admin') return false;
        if ($report->id_user != $id_user) return false;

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
        $stmt = $pdo->prepare("SELECT id_user, kategori_laporan, nama_kapal FROM reports_master WHERE id_report = ?");
        $stmt->execute([$id_report]);
        $rep = $stmt->fetch(PDO::FETCH_OBJ);

        if($rep) {
            $stmtIns = $pdo->prepare("INSERT INTO report_files (id_report, jenis_syarat, nama_file_asli, nama_file_sistem, ukuran_file) VALUES (?, ?, ?, ?, ?)");
            $ok = $stmtIns->execute([$id_report, $syarat, $nama_asli, $nama_sistem, $ukuran]);

            if ($ok) {
                self::recordContributor($pdo, $id_report, $id_user, 'pembantu');
                self::logActivity($pdo, $id_user, 'GANTI_FILE', $rep->kategori_laporan ?? '-', $rep->nama_kapal ?? '', "Mengganti / menambah file [$syarat]: $nama_asli", $id_report);
            }

            return $ok;
        }
        return false;
    }

    public static function getAll($pdo) {
        self::ensureContributorsColumn($pdo);
        $stmt = $pdo->query("SELECT rm.*, u.nama_lengkap, u.nama_lengkap AS nama_pembuat, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON COALESCE(rm.id_wilayah, u.id_wilayah) = w.id_wilayah 
                               WHERE rm.status = 'selesai'
                               ORDER BY rm.waktu_upload DESC");
        return self::attachContributorsInfo($pdo, $stmt->fetchAll());
    }

    private static function kirimNotifikasiTelegram($pdo, $id_report) {
        $token_bot = "8765140180:AAHqWYwxxl9CU7aE1bmprBhwxK0U0mOe_5g";
        $admin_chat_id = "7279608699"; 

        $data = self::getById($pdo, $id_report);

        if ($data) {
            $nama_pegawai = !empty($data->daftar_petugas) ? $data->daftar_petugas : $data->nama_lengkap;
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