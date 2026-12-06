<?php
// File: src/Models/Report.php

class Report {

    // Arsip folder adalah milik satu pembuat, bukan setiap kontributor.
    public static function archiveOwnerName($row): string {
        $name = trim((string)($row->nama_pembuat_awal ?? $row->nama_pembuat ?? $row->nama_lengkap ?? ''));
        return $name !== '' && $name !== '-' ? $name : 'Tanpa Nama Pegawai';
    }

    public static function canAccessDraft($row): bool {
        return $row && $row->status === 'draft'
            && (int)$row->id_wilayah === (int)($_SESSION['id_wilayah'] ?? 0)
            && (int)$row->id_wilayah > 0;
    }

    public static function canEdit($pdo, $row): bool {
        if (!$row || empty($_SESSION['id_user'])) return false;
        if ($row->status === 'draft') return self::canAccessDraft($row);
        if ($row->status !== 'selesai') return false;
        if ((int)$row->id_user === (int)$_SESSION['id_user']) return true;
        if ((int)$row->id_wilayah !== (int)($_SESSION['id_wilayah'] ?? 0)) return false;
        // Hak edit tidak diberikan hanya berdasarkan nama yang sama.
        try {
            $stmt = $pdo->prepare("SELECT 1 FROM report_contributors WHERE id_report = ? AND id_user = ?");
            $stmt->execute([$row->id_report, $_SESSION['id_user']]);
            if ($stmt->fetchColumn()) return true;
            $stmt = $pdo->prepare("SELECT 1 FROM user_activity_logs WHERE id_report = ? AND id_user = ? AND aksi IN ('BUAT_FOLDER','UBAH_FOLDER','UPLOAD_LAPORAN','GANTI_FILE','HAPUS_FILE') LIMIT 1");
            $stmt->execute([$row->id_report, $_SESSION['id_user']]);
            if ($stmt->fetchColumn()) return true;
            // Kompatibilitas catatan lama berbasis nama, hanya bila nama unik.
            $name = trim((string)($_SESSION['nama_lengkap'] ?? ''));
            if ($name === '') return false;
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE LOWER(TRIM(nama_lengkap)) = LOWER(?)");
            $stmt->execute([$name]);
            if ((int)$stmt->fetchColumn() !== 1) return false;
            foreach (explode(',', (string)($row->petugas_pembantu ?? '')) as $helper) {
                if (strcasecmp(trim($helper), $name) === 0) return true;
            }
        } catch (Throwable $e) { error_log('[SILANGKAR] Pemeriksaan kontributor gagal'); }
        return false;
    }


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
            if ($stmt && !$stmt->fetch()) {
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
        self::ensureContributorsColumn($pdo);
        $ownTransaction = !$pdo->inTransaction();
        try {
            if ($ownTransaction) $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id_user, petugas_pembantu FROM reports_master WHERE id_report = ? FOR UPDATE");
            $stmt->execute([$id_report]);
            $report = $stmt->fetch(PDO::FETCH_OBJ);
            if ($report && (int)$report->id_user !== (int)$id_user) {
                $stmt = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id_user = ? AND role = 'pegawai'");
                $stmt->execute([$id_user]);
                $name = trim((string)$stmt->fetchColumn());
                if ($name !== '') {
                    // One contributor per employee ID per report, even across repeated uploads.
                    $stmt = $pdo->prepare("INSERT INTO report_contributors (id_report, id_user, nama_snapshot, waktu_aktivitas) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE waktu_aktivitas = NOW(), nama_snapshot = COALESCE(NULLIF(nama_snapshot, ''), VALUES(nama_snapshot))");
                    $stmt->execute([$id_report, $id_user, $name]);
                    // Keep legacy search/display compatibility; the ID relation is authoritative.
                    $legacy = array_values(array_filter(array_map('trim', explode(',', (string)$report->petugas_pembantu))));
                    $names = array_map(static fn($v) => mb_strtolower($v, 'UTF-8'), $legacy);
                    if (!in_array(mb_strtolower($name, 'UTF-8'), $names, true) && !preg_match('/(?:^|,\s*)' . preg_quote($name, '/') . '(?=,|$)/iu', (string)$report->petugas_pembantu)) {
                        $legacy[] = $name;
                        $pdo->prepare("UPDATE reports_master SET petugas_pembantu = ? WHERE id_report = ?")
                            ->execute([implode(', ', $legacy), $id_report]);
                    }
                }
            }
            if ($ownTransaction) $pdo->commit();
        } catch (Throwable $e) {
            if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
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
        foreach (array_chunk($reportIds, 500) as $ids) {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("SELECT c.id_report, c.id_user, c.nama_snapshot AS nama_lama,
                    COALESCE(NULLIF(TRIM(u.nama_lengkap), ''), c.nama_snapshot) AS nama_kontributor
                    FROM report_contributors c LEFT JOIN users u ON c.id_user = u.id_user
                    WHERE c.id_report IN ($ph) ORDER BY c.waktu_aktivitas, c.id_user");
                $stmt->execute($ids);
                while ($row = $stmt->fetch(PDO::FETCH_OBJ)) $logContributorsMap[(int)$row->id_report][] = $row;
            } catch (Throwable $e) { error_log('[SILANGKAR] Relasi kontributor tidak dapat dibaca'); }
            try {
                $stmt = $pdo->prepare("SELECT l.id_report, l.id_user, l.nama_user AS nama_lama,
                    COALESCE(NULLIF(TRIM(u.nama_lengkap), ''), TRIM(l.nama_user)) AS nama_kontributor
                    FROM user_activity_logs l LEFT JOIN users u ON l.id_user = u.id_user
                    WHERE l.id_report IN ($ph) AND (u.role IS NULL OR LOWER(u.role) = 'pegawai')
                    AND l.aksi IN ('BUAT_FOLDER','UBAH_FOLDER','UPLOAD_LAPORAN','GANTI_FILE','HAPUS_FILE')
                    ORDER BY l.id_log");
                $stmt->execute($ids);
                while ($row = $stmt->fetch(PDO::FETCH_OBJ)) $logContributorsMap[(int)$row->id_report][] = $row;
            } catch (Throwable $e) { /* Older databases may not yet have activity logs. */ }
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

            $ownerId = (int)($isObj ? ($item->id_user ?? 0) : ($item['id_user'] ?? 0));
            $semua = $pembuatAwal !== '' && $pembuatAwal !== '-' ? [$pembuatAwal] : [];
            $seenNames = [mb_strtolower($pembuatAwal, 'UTF-8') => true];
            $seenIds = $ownerId > 0 ? [$ownerId => true] : [];
            $pembantuList = [];
            foreach ($logContributorsMap[$idRep] ?? [] as $actor) {
                $name = trim((string)$actor->nama_kontributor);
                $key = mb_strtolower($name, 'UTF-8');
                $actorId = (int)$actor->id_user;
                $oldName = mb_strtolower(trim((string)$actor->nama_lama), 'UTF-8');
                // Prevent a historical name from showing up again in the legacy string.
                // Remove exact known full names first (some names include commas/titles).
                foreach (array_unique([$name, (string)$actor->nama_lama]) as $knownName) {
                    if (trim($knownName) !== '') {
                        $pembantuRaw = preg_replace('/(?:^|,\s*)' . preg_quote(trim($knownName), '/') . '(?=,|$)/iu', '', $pembantuRaw);
                    }
                }
                if ($actorId > 0 && isset($seenIds[$actorId])) { $seenNames[$key] = true; $seenNames[$oldName] = true; continue; }
                if ($name === '' || $name === '-' || $name === 'Pengguna Sistem' || ($actorId <= 0 && isset($seenNames[$key]))) continue;
                $seenNames[$oldName] = true;
                $pembantuList[] = $name;
                $semua[] = $name;
                $seenNames[$key] = true;
                if ($actorId > 0) $seenIds[$actorId] = true;
            }
            // Preserve legacy helper names that cannot be mapped to a known user ID.
            foreach (explode(',', $pembantuRaw) as $legacy) {
                $name = trim($legacy); $key = mb_strtolower($name, 'UTF-8');
                if ($name === '' || $name === '-' || isset($seenNames[$key])) continue;
                $pembantuList[] = $name; $semua[] = $name; $seenNames[$key] = true;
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
        // Skema backup September lama memiliki kolom jam_pemeriksaan wajib.
        // Skema produksi terbaru tidak memilikinya. Gunakan kolom hanya jika ada,
        // tanpa menambah kolom yang sudah dihapus dari desain database.
        $hasJam = (bool)$pdo->query("SHOW COLUMNS FROM reports_master WHERE Field = 'jam_pemeriksaan'")->fetch(PDO::FETCH_ASSOC);
        if ($hasJam) {
            $stmt = $pdo->prepare("INSERT INTO reports_master (id_user, id_wilayah, kategori_laporan, sub_kategori, nama_kapal, tanggal_pemeriksaan, jam_pemeriksaan, status, waktu_upload) VALUES (?, ?, ?, ?, ?, ?, CURTIME(), ?, NOW())");
        } else {
            $stmt = $pdo->prepare("INSERT INTO reports_master (id_user, id_wilayah, kategori_laporan, sub_kategori, nama_kapal, tanggal_pemeriksaan, status, waktu_upload) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        }
        $stmt->execute([$id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status]);
        $id_report = $pdo->lastInsertId();

        $displaySub = str_replace(['Dalam Kota', 'Luar Kota', 'Tidak Ada'], ['NON RPL', 'RPL', 'Khusus'], $sub_kategori);

        if ($status === 'selesai') {
            self::logActivity($pdo, $id_user, 'UPLOAD_LAPORAN', $kategori, $nama_kapal, "Mengunggah laporan baru ($displaySub)", $id_report);
            // Notifikasi dikirim controller sesudah transaksi berhasil.
        } else {
            self::logActivity($pdo, $id_user, 'BUAT_FOLDER', $kategori, $nama_kapal, "Membuat folder / draft laporan baru ($displaySub)", $id_report);
        }
        return $id_report;
    }

    public static function updateMaster($pdo, $id_report, $id_user, $nama_kapal, $tanggal, $status) {
        self::ensureContributorsColumn($pdo);

        $stmtInfo = $pdo->prepare("
            SELECT rm.id_user, rm.kategori_laporan, rm.sub_kategori, rm.is_penugasan, rm.status, u.role
            FROM reports_master rm 
            LEFT JOIN users u ON rm.id_user = u.id_user 
            WHERE rm.id_report = ?
        ");
        $stmtInfo->execute([$id_report]);
        $info = $stmtInfo->fetch(PDO::FETCH_OBJ);
        $kategori = $info ? $info->kategori_laporan : '-';

        $creatorRole = strtolower((string)($info->role ?? ''));
        if (!$info || $info->status !== 'draft') return false;
        if ($creatorRole === 'admin' && !empty($info->is_penugasan)) {
            $stmt = $pdo->prepare("UPDATE reports_master SET id_user = ?, nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ? AND status = 'draft'");
            $result = $stmt->execute([$id_user, $nama_kapal, $tanggal, $status, $id_report]);
        } else {
            self::recordContributor($pdo, $id_report, $id_user, 'pembantu');
            $stmt = $pdo->prepare("UPDATE reports_master SET nama_kapal = ?, tanggal_pemeriksaan = ?, status = ?, waktu_upload = NOW() WHERE id_report = ? AND status = 'draft'");
            $result = $stmt->execute([$nama_kapal, $tanggal, $status, $id_report]);
        }

        if ($result) {
            if ($status === 'selesai') {
                self::logActivity($pdo, $id_user, 'UPLOAD_LAPORAN', $kategori, $nama_kapal, "Menyelesaikan & mengirim folder laporan", $id_report);
                // Notifikasi dikirim controller sesudah transaksi berhasil.
            } else {
                self::logActivity($pdo, $id_user, 'UBAH_FOLDER', $kategori, $nama_kapal, "Memperbarui data folder / draft laporan", $id_report);
            }
        }
        return $result;
    }

    // Count and fetch only the requested page. Never load hundreds of draft cards on the home page.
    public static function getDraftPageByWilayah($pdo, int $idWilayah, string $keyword = '', int $page = 1, int $perPage = 12, ?int $selectedDraftId = null): array {
        $perPage = max(1, min(50, $perPage));
        if ($idWilayah <= 0) return ['items'=>[], 'total'=>0, 'page'=>1, 'pages'=>1, 'per_page'=>$perPage];
        self::ensureContributorsColumn($pdo);
        $where = "rm.id_wilayah = ? AND rm.status = 'draft'";
        $params = [$idWilayah];
        if ($selectedDraftId !== null) {
            $where .= ' AND rm.id_report = ?';
            $params[] = $selectedDraftId;
        }
        if ($keyword !== '') {
            // Treat percent/underscore as ordinary characters; prepared statements protect the query.
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $fields = ["rm.nama_kapal", "rm.kategori_laporan", "rm.sub_kategori", "u.nama_lengkap", "rm.petugas_pembantu",
                "CAST(rm.tanggal_pemeriksaan AS CHAR)", "DATE_FORMAT(rm.tanggal_pemeriksaan, '%d-%m-%Y')",
                "CAST(rm.waktu_upload AS CHAR)", "CASE rm.sub_kategori WHEN 'Dalam Kota' THEN 'NON RPL' WHEN 'Luar Kota' THEN 'RPL' ELSE 'Khusus' END",
                "CONCAT(rm.kategori_laporan, ' ', CASE rm.sub_kategori WHEN 'Dalam Kota' THEN 'NON RPL' WHEN 'Luar Kota' THEN 'RPL' ELSE '' END)",
                "CONCAT(rm.kategori_laporan, ' — ', CASE rm.sub_kategori WHEN 'Dalam Kota' THEN 'NON RPL' WHEN 'Luar Kota' THEN 'RPL' ELSE '' END)"];
            $conditions = [];
            foreach ($fields as $field) { $conditions[] = "$field LIKE ? ESCAPE '!'"; $params[] = $pattern; }
            $conditions[] = "EXISTS (SELECT 1 FROM report_contributors c LEFT JOIN users cu ON cu.id_user=c.id_user
                WHERE c.id_report=rm.id_report AND (cu.nama_lengkap LIKE ? ESCAPE '!' OR c.nama_snapshot LIKE ? ESCAPE '!'))";
            $params[] = $pattern; $params[] = $pattern;
            $conditions[] = "EXISTS (SELECT 1 FROM user_activity_logs l LEFT JOIN users lu ON lu.id_user=l.id_user
                WHERE l.id_report=rm.id_report AND (lu.role IS NULL OR LOWER(lu.role)='pegawai')
                AND l.aksi IN ('BUAT_FOLDER','UBAH_FOLDER','UPLOAD_LAPORAN','GANTI_FILE','HAPUS_FILE')
                AND (lu.nama_lengkap LIKE ? ESCAPE '!' OR l.nama_user LIKE ? ESCAPE '!'))";
            $params[] = $pattern; $params[] = $pattern;
            $where .= ' AND (' . implode(' OR ', $conditions) . ')';
        }
        $from = " FROM reports_master rm JOIN users u ON rm.id_user=u.id_user WHERE $where";
        $count = $pdo->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($pages, $page));
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap AS nama_pembuat, u.role" . $from .
            " ORDER BY rm.waktu_upload DESC, rm.id_report DESC LIMIT ? OFFSET ?");
        foreach ($params as $i => $value) $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items'=>self::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_OBJ)), 'total'=>$total,
            'page'=>$page, 'pages'=>$pages, 'per_page'=>$perPage];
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
                               WHERE COALESCE(rm.id_wilayah, u.id_wilayah) = ? AND rm.status = 'selesai'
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

    public static function deleteFolder($pdo, $id_report, $id_user, bool $admin = false, bool $draftOnly = false): bool {
        self::ensureActivityTable($pdo);
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT rm.*, u.role FROM reports_master rm LEFT JOIN users u ON rm.id_user = u.id_user WHERE rm.id_report = ? FOR UPDATE");
            $stmt->execute([$id_report]);
            $report = $stmt->fetch(PDO::FETCH_OBJ);
            if (!$report || (!$admin && ((int)$report->id_user !== (int)$id_user || ($report->status === 'draft' && (!self::canAccessDraft($report) || strtolower((string)$report->role) === 'admin')))) || ($draftOnly && $report->status !== 'draft')) {
                $pdo->rollBack(); return false;
            }
            $files = self::getFilesByReportId($pdo, $id_report);
            $pdo->prepare("DELETE FROM notifications WHERE id_report = ?")->execute([$id_report]);
            $pdo->prepare("DELETE FROM report_files WHERE id_report = ?")->execute([$id_report]);
            $pdo->prepare("DELETE FROM report_contributors WHERE id_report = ?")->execute([$id_report]);
            $pdo->prepare("DELETE FROM reports_master WHERE id_report = ?")->execute([$id_report]);
            self::logActivity($pdo, $id_user, 'HAPUS_FOLDER', $report->kategori_laporan, $report->nama_kapal, 'Menghapus folder laporan', $id_report);
            $pdo->commit();
            foreach ($files as $file) {
                $path = __DIR__ . '/../../public/uploads/reports/' . basename($file->nama_file_sistem);
                if (is_file($path) && !unlink($path)) error_log('[SILANGKAR] Berkas yatim perlu dibersihkan');
            }
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[SILANGKAR] Hapus folder: ' . $e->getMessage()); return false;
        }
    }
    public static function deleteDraftByOwner($pdo, $id_report, $id_user) {
        return self::deleteFolder($pdo, $id_report, $id_user, false, true);
    }
    public static function deleteReportByOwner($pdo, $id_report, $id_user) {
        return self::deleteFolder($pdo, $id_report, $id_user);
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

    public static function kirimNotifikasiTelegram($pdo, $id_report) {
        require_once __DIR__ . '/../Helpers/TelegramNotifier.php';
        $data = self::getById($pdo, $id_report);
        if (!$data || $data->status !== 'selesai') return false;

        $pesan = "📢 LAPORAN PEMERIKSAAN BARU! 🚢\n\n" .
                 "👤 Pembuat: " . self::archiveOwnerName($data) . "\n";
        if (!empty($data->petugas_pembantu)) {
            $pesan .= "🤝 Petugas pembantu: " . $data->petugas_pembantu . "\n";
        }
        $pesan .= "📁 Kategori: " . $data->kategori_laporan . "\n" .
                  "📑 Jenis/Sub: " . ($data->sub_kategori ?: '-') . "\n" .
                  "🏢 Wilayah Kerja: " . ($data->nama_wilayah ?: 'Kantor Induk') . "\n" .
                  "⚓ Kapal: " . ($data->nama_kapal ?: '-') . "\n" .
                  "📅 Tanggal pemeriksaan: " . ($data->tanggal_pemeriksaan ?? '-') . "\n\n" .
                  "Silakan buka dashboard admin SILANGKAR untuk memeriksa berkas.";
        $result = TelegramNotifier::sendText($pesan);
        TelegramNotifier::logResult((int)$id_report, $result);
        return $result['ok'];
    }
}
?>