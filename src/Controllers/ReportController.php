<?php
// File: src/Controllers/ReportController.php
require_once __DIR__ . '/../Models/Report.php';
require_once __DIR__ . '/../Helpers/UploadHelper.php';

class ReportController {

    public static function formatIndoDateTime($datetime) {
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $timestamp = strtotime($datetime);
        $dayName = $days[date('w', $timestamp)];
        $date = date('d', $timestamp);
        $monthName = $months[(int)date('m', $timestamp)];
        $year = date('Y', $timestamp);
        return "$dayName, $date $monthName $year";
    }

    public static function normalizeCategory($category): string {
        $category = trim((string)$category);
        return $category === 'PHQC 14' ? 'PHQC 14+' : $category;
    }

    public static function normalizeSub($category, $sub): string {
        if (in_array($category, ['GENDEC', 'OMKABA'], true)) return 'Tidak Ada';
        return in_array(strtoupper(trim((string)$sub)), ['RPL', 'LUAR KOTA'], true) ? 'Luar Kota' : 'Dalam Kota';
    }

    public static function store($pdo) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $id_user = (int)$_SESSION['id_user'];
        $id_wilayah = (int)$_SESSION['id_wilayah'];
        $id_draft = (int)($_POST['id_draft'] ?? 0);
        $kategori = self::normalizeCategory($_POST['kategori_laporan'] ?? '');
        $sub = self::normalizeSub($kategori, $_POST['sub_kategori'] ?? '');
        $nama = trim((string)($_POST['nama_kapal'] ?? ''));
        $tanggal = (string)($_POST['tanggal_pemeriksaan'] ?? '');
        $action = (string)($_POST['action'] ?? 'submit');
        $status = $action === 'draft' ? 'draft' : 'selesai';
        $redirect = $id_draft ? '/form-input?id_draft=' . $id_draft :
            '/form-input?kategori=' . urlencode($kategori) . '&sub=' . urlencode($sub);
        $dir = __DIR__ . '/../../public/uploads/reports/';
        $moved = [];
        $submissionId = (string)($_POST['submission_id'] ?? '');
        try {
            if (!$id_draft && !isset($_SESSION['_report_forms'][$submissionId])) throw new RuntimeException('Formulir sudah digunakan atau kedaluwarsa. Muat ulang halaman.');
            if (!in_array($action, ['draft','submit'], true) || $id_wilayah <= 0 || $nama === '' || mb_strlen($nama) > 255
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tanggal)
                || !checkdate((int)substr($tanggal,5,2), (int)substr($tanggal,8,2), (int)substr($tanggal,0,4))) {
                throw new RuntimeException('Nama, tanggal, wilayah, atau tindakan tidak valid.');
            }
            Report::ensureContributorsColumn($pdo);
            Report::ensureActivityTable($pdo);
            $pdo->beginTransaction();
            $existing = [];
            if ($id_draft) {
                // Kunci folder yang sama sebelum validasi; dua submit tidak membuat laporan kedua.
                $lock = $pdo->prepare("SELECT * FROM reports_master WHERE id_report = ? FOR UPDATE");
                $lock->execute([$id_draft]);
                $draft = $lock->fetch(PDO::FETCH_OBJ);
                if (!Report::canAccessDraft($draft)) throw new RuntimeException('Draft tidak tersedia, sudah dikirim, atau bukan wilayah Anda.');
                $kategori = self::normalizeCategory($draft->kategori_laporan);
                $sub = self::normalizeSub($kategori, $draft->sub_kategori);
                foreach (Report::getFilesByReportId($pdo, $id_draft) as $f) {
                    if (is_file($dir . basename($f->nama_file_sistem))) $existing[$f->jenis_syarat] = true;
                }
            }
            if (!in_array($kategori, ['COP','PHQC 14+','SSCC','SSCEC','Sanitasi Kapal','SP3K','GENDEC','OMKABA'], true)) {
                throw new RuntimeException('Kategori laporan tidak valid.');
            }
            $rules = self::getRules($kategori, $sub);
            $pending = [];
            foreach (($_FILES['files']['name'] ?? []) as $syarat => $names) {
                if (!array_key_exists($syarat, $rules) || !is_array($names)) throw new RuntimeException('Jenis syarat tidak valid.');
                foreach ($names as $i => $filename) {
                    $file = ['name'=>$filename, 'tmp_name'=>$_FILES['files']['tmp_name'][$syarat][$i] ?? '',
                             'size'=>$_FILES['files']['size'][$syarat][$i] ?? 0,
                             'error'=>$_FILES['files']['error'][$syarat][$i] ?? UPLOAD_ERR_NO_FILE];
                    if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                    UploadHelper::validate($file);
                    $pending[] = [$syarat, $file];
                    $existing[$syarat] = true;
                }
            }
            if ($status === 'selesai') {
                foreach ($rules as $syarat => $required) {
                    if ($required && empty($existing[$syarat])) throw new RuntimeException('Syarat wajib belum lengkap: ' . $syarat);
                }
            }
            if ($id_draft) {
                $id_report = $id_draft;
                if (!Report::updateMaster($pdo, $id_report, $id_user, $nama, $tanggal, $status)) throw new RuntimeException('Draft gagal diperbarui.');
            } else {
                $id_report = Report::createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub, $nama, $tanggal, $status);
            }
            foreach ($pending as [$syarat, $file]) {
                $name = UploadHelper::move($file, $dir, 'FILE_');
                $moved[] = $dir . $name;
                if (!Report::addFile($pdo, $id_report, $syarat, $file['name'], $name, $file['size'])) throw new RuntimeException('Berkas gagal dicatat.');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($moved as $file) if (is_file($file)) unlink($file);
            $reference = strtoupper(bin2hex(random_bytes(4)));
            error_log('[SILANGKAR] Upload [' . $reference . '] ' . get_class($e) . ': ' . $e->getMessage());
            if ($e instanceof PDOException) {
                $state = (string)($e->errorInfo[0] ?? $e->getCode());
                $reason = $state === '42S22' ? 'Struktur kolom database tidak sesuai.'
                    : ($state === '23000' ? 'Data terkait (akun, wilayah atau laporan) tidak valid.'
                    : 'Database gagal menyimpan laporan.');
                $_SESSION['error'] = $reason . ' Hubungi admin. Kode: ' . $reference;
            } elseif ($e instanceof RuntimeException) {
                $_SESSION['error'] = $e->getMessage();
            } else {
                $_SESSION['error'] = 'Penyimpanan gagal. Hubungi admin. Kode: ' . $reference;
            }
            header('Location: ' . BASE_URL . $redirect); exit;
        }
        unset($_SESSION['_report_forms'][$submissionId]);
        if ($status === 'selesai') {
            try { Report::kirimNotifikasiTelegram($pdo, $id_report); }
            catch (Throwable $e) { error_log('[SILANGKAR] Notifikasi Telegram gagal'); }
        }
        $_SESSION['success'] = $status === 'draft' ? 'Folder berhasil disimpan ke Draft Wilayah Kerja Anda!' : 'Laporan berhasil diunggah!';
        // Redirect successful saves to the employee dashboard with an explicit GET (Post/Redirect/Get).
        header('Location: ' . BASE_URL . '/dashboard-pegawai', true, 303); exit;
    }

    public static function download($pdo) {
        if (empty($_SESSION['id_user'])) { http_response_code(403); exit; }
        $stmt = $pdo->prepare("SELECT rf.*, rm.status, rm.id_wilayah FROM report_files rf JOIN reports_master rm ON rm.id_report = rf.id_report WHERE rf.id_file = ?");
        $stmt->execute([(int)($_GET['id_file'] ?? 0)]);
        $file = $stmt->fetch(PDO::FETCH_OBJ);
        if (!$file) { http_response_code(404); exit; }
        if (strtolower($_SESSION['role'] ?? '') !== 'admin' && $file->status !== 'selesai' && !Report::canAccessDraft($file)) {
            http_response_code(403); exit;
        }
        UploadHelper::serve(__DIR__ . '/../../public/uploads/reports/', $file->nama_file_sistem, $file->nama_file_asli, !empty($_GET['inline']));
    }

    public static function detail($pdo) {
        if (!isset($_SESSION['id_user'])) {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $report = Report::getById($pdo, $id_report);
        if (!$report || ($report->status !== 'selesai' && !Report::canAccessDraft($report))) {
            $_SESSION['error'] = "Laporan tidak ditemukan.";
            header("Location: " . BASE_URL . "/dashboard-pegawai");
            exit;
        }
        $files = Report::getFilesByReportId($pdo, $id_report);
        require_once __DIR__ . '/../../views/reports/detail.php';
    }

    public static function destroyPegawai($pdo) {
        if (isset($_SESSION['id_user'])) {
            $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
            $id_user = $_SESSION['id_user'];
            
            $report = Report::getById($pdo, $id_report);
            $deleted = $report && ($report->status === 'draft'
                ? Report::deleteDraftByOwner($pdo, $id_report, $id_user)
                : Report::deleteReportByOwner($pdo, $id_report, $id_user));
            if ($deleted) {
                $_SESSION['success'] = "Folder berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Gagal menghapus draft. Draft penugasan dari admin atau milik pegawai lain tidak dapat Anda hapus.";
            }
            
            header("Location: " . BASE_URL . "/dashboard-pegawai");
            exit;
        }
    }

    public static function deleteFilePegawai($pdo) {
        if (isset($_SESSION['id_user'])) {
            $id_file = isset($_GET['id_file']) ? intval($_GET['id_file']) : 0;
            $id_report = isset($_GET['id_report']) ? intval($_GET['id_report']) : 0;
            $id_user = $_SESSION['id_user'];
            $from = $_GET['from'] ?? '';

            $stmtCek = $pdo->prepare("SELECT rf.*, rm.id_wilayah FROM report_files rf JOIN reports_master rm ON rf.id_report = rm.id_report WHERE rf.id_file = ?");
            $stmtCek->execute([$id_file]);
            $fileData = $stmtCek->fetch();

            $report = $fileData ? Report::getById($pdo, $fileData->id_report) : null;
            if ($fileData && (int)$fileData->id_report === $id_report && Report::canEdit($pdo, $report)) {
                try {
                    Report::ensureContributorsColumn($pdo);
                    Report::ensureActivityTable($pdo);
                    $pdo->beginTransaction();
                    $lock = $pdo->prepare("SELECT id_report FROM reports_master WHERE id_report = ? FOR UPDATE");
                    $lock->execute([$id_report]);
                    if (!$lock->fetchColumn()) throw new RuntimeException('Folder tidak tersedia.');
                    $del = $pdo->prepare("DELETE FROM report_files WHERE id_file = ? AND id_report = ?");
                    $del->execute([$id_file,$id_report]);
                    if ($del->rowCount() !== 1) throw new RuntimeException('Berkas tidak tersedia.');
                    Report::recordContributor($pdo, $id_report, $id_user, 'pembantu');
                    Report::logActivity($pdo, $id_user, 'HAPUS_FILE', $report->kategori_laporan, $report->nama_kapal, 'Menghapus berkas', $id_report);
                    $pdo->commit();
                    $path = __DIR__ . '/../../public/uploads/reports/' . basename($fileData->nama_file_sistem);
                    if (is_file($path) && !unlink($path)) error_log('[SILANGKAR] Berkas yatim perlu dibersihkan');
                    $_SESSION['success'] = 'Berkas berhasil dihapus.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $_SESSION['error'] = 'Gagal menghapus berkas.';
                    error_log('[SILANGKAR] Hapus berkas: ' . $e->getMessage());
                }
            } else {
                $_SESSION['error'] = 'Gagal menghapus berkas.';
            }

            if ($from === 'draft') {
                header("Location: " . BASE_URL . "/form-input?id_draft=" . $id_report);
            } else {
                header("Location: " . BASE_URL . "/detail-report?id=" . $id_report);
            }
            exit;
        }
    }

    public static function addFilePegawai($pdo) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['id_user'])) {
            $id_report = intval($_POST['id_report']);
            $syarat = $_POST['jenis_syarat'];
            $id_user = $_SESSION['id_user'];
            $nama_pegawai = $_SESSION['nama_lengkap'] ?? 'Pegawai';

            $report = Report::getById($pdo, $id_report);
            if (!Report::canEdit($pdo, $report) || !array_key_exists($syarat, self::getRules($report->kategori_laporan, $report->sub_kategori))) {
                http_response_code(403); exit('Tidak berhak mengubah laporan atau jenis syarat tidak valid.');
            }
            $targetDir = __DIR__ . '/../../public/uploads/reports/';
            $newSystemName = null;
            try {
                Report::ensureContributorsColumn($pdo);
                Report::ensureActivityTable($pdo);
                $pdo->beginTransaction();
                $lock = $pdo->prepare("SELECT id_report FROM reports_master WHERE id_report = ? FOR UPDATE");
                $lock->execute([$id_report]);
                if (!$lock->fetchColumn()) throw new RuntimeException('Laporan tidak ditemukan.');
                $file = $_FILES['new_file'] ?? [];
                $newSystemName = UploadHelper::move($file, $targetDir, 'FILE_');
                if (!Report::addSingleFileToReport($pdo, $id_report, $syarat, $file['name'], $newSystemName, $file['size'], $id_user)) {
                    throw new RuntimeException('Berkas gagal dicatat.');
                }
                $pdo->commit();
                // Berkas sudah tercatat; kegagalan notifikasi bukan kegagalan penyimpanan.
                $newSystemName = null;
                try {
                    $stmtRep = $pdo->prepare("SELECT kategori_laporan FROM reports_master WHERE id_report = ?");
                    $stmtRep->execute([$id_report]);
                    $repInfo = $stmtRep->fetch();
                    $kategori_laporan = $repInfo->kategori_laporan ?? 'Laporan';

                    $stmtClear = $pdo->prepare("UPDATE notifications SET status = 'read' WHERE id_user = ? AND id_report = ?");
                    $stmtClear->execute([$id_user, $id_report]);

                    $stmtAdmin = $pdo->prepare("SELECT id_user FROM users WHERE role = 'admin' AND deleted_at IS NULL ORDER BY id_user LIMIT 1");
                    $stmtAdmin->execute();
                    $admin = $stmtAdmin->fetch();

                    if ($admin) {
                        $admin_id = $admin->id_user;
                        $pesan_admin = "Pegawai $nama_pegawai telah mengunggah ulang berkas pada $kategori_laporan (Jenis Syarat: $syarat).";
                        $stmtNotifAdmin = $pdo->prepare("INSERT INTO notifications (id_user, id_report, pesan, status) VALUES (?, ?, ?, 'unread')");
                        $stmtNotifAdmin->execute([$admin_id, $id_report, $pesan_admin]);
                    }

                } catch (Throwable $e) { error_log('[SILANGKAR] Notifikasi berkas gagal'); }
                $_SESSION['success'] = 'File tambahan berhasil diunggah!';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($newSystemName && is_file($targetDir . $newSystemName)) unlink($targetDir . $newSystemName);
                $_SESSION['error'] = 'Gagal mengunggah file. Periksa jenis dan ukuran berkas.';
                error_log('[SILANGKAR] Upload tambahan: ' . $e->getMessage());
            }
            header("Location: " . BASE_URL . "/detail-report?id=" . $id_report);
            exit;
        }
    }

    public static function getRules($kategori, $sub) {
        $kategori = self::normalizeCategory($kategori);
        $sub = self::normalizeSub($kategori, $sub);

        switch ($kategori) {
            case 'GENDEC':
                return [
                    'Laporan GENDEC' => true,
                    'Cargo Manifest' => true,
                    'Manifest Penumpang' => true
                ];
            case 'OMKABA':
                return [
                    'Permohonan Omkaba' => true,
                    'Surat Tugas' => true,
                    'Hasil Laboratorium' => true,
                    'Laporan Omkaba' => true,
                    'Hasil Health Certificate' => true,
                    'Dokumentasi' => true
                ];
            case 'COP':
                if ($sub === 'Dalam Kota' || strtoupper($sub) === 'NON RPL') {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan' => true,
                        'COP' => true
                    ];
                } else {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan' => true,
                        'COP' => true,
                        'Berkas RPL' => true
                    ];
                }
            case 'PHQC 14+':
                if ($sub === 'Dalam Kota') {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan Atau Rekomendasi' => true
                    ];
                } else {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan' => true,
                        'Berkas RPL' => true
                    ];
                }
            case 'SSCC':
                if ($sub === 'Dalam Kota') {
                    return [
                        'Surat Tugas' => true,
                        'Permohonan Agen' => true,
                        'SPK' => true,
                        'Dokumentasi' => true,
                        'Hasil Pemeriksaan' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Sertifikat SSCC' => true
                    ];
                } else {
                    return [
                        'Surat Tugas' => true,
                        'Permohonan Agen' => true,
                        'SPK' => true,
                        'Dokumentasi' => true,
                        'Hasil Pemeriksaan' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Sertifikat SSCC' => true,
                        'Berkas RPL' => false 
                    ];
                }
            case 'SSCEC':
            case 'Sanitasi Kapal':
                if ($sub === 'Dalam Kota') {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan Atau Rekomendasi' => true,
                        'Sertifikat' => false 
                    ];
                } else {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan Atau Rekomendasi' => true,
                        'Sertifikat' => false, 
                        'Berkas RPL' => false  
                    ];
                }
            case 'SP3K':
                if ($sub === 'Dalam Kota') {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan Atau Rekomendasi' => true,
                        'Sertifikat' => false 
                    ];
                } else {
                    return [
                        'Permohonan Agen' => true,
                        'Surat Tugas' => true,
                        'Berita Acara Pemeriksaan' => true,
                        'Dokumentasi Kegiatan' => true,
                        'Hasil Pemeriksaan Atau Rekomendasi' => true,
                        'Sertifikat' => false, 
                        'Berkas RPL' => true
                    ];
                }
            default:
                return [
                    'Permohonan Agen' => true,
                    'Surat Tugas' => true,
                    'Berita Acara Pemeriksaan' => true,
                    'Dokumentasi Kegiatan' => true,
                    'Hasil Pemeriksaan' => true
                ];
        }
    }
}
?>