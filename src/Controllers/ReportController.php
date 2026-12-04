<?php
// File: src/Controllers/ReportController.php
require_once __DIR__ . '/../Models/Report.php';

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

    public static function store($pdo) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id_user = $_SESSION['id_user'];
            $id_wilayah = $_SESSION['id_wilayah'];
            $kategori = trim($_POST['kategori_laporan'] ?? '');
            
            $raw_sub = trim($_POST['sub_kategori'] ?? '');
            
            if (in_array($kategori, ['GENDEC', 'OMKABA'], true)) {
                $sub_kategori = 'Tidak Ada';
            } else {
                if (strtoupper($raw_sub) === 'RPL' || strtoupper($raw_sub) === 'LUAR KOTA') {
                    $sub_kategori = 'Luar Kota';
                } else {
                    $sub_kategori = 'Dalam Kota';
                }
            }

            $nama_kapal = trim($_POST['nama_kapal'] ?? '');
            $tanggal = $_POST['tanggal_pemeriksaan'] ?? '';
            
            $action = $_POST['action'] ?? 'submit';
            $id_draft = $_POST['id_draft'] ?? '';
            $status_simpan = ($action === 'draft') ? 'draft' : 'selesai';

            if (empty($nama_kapal) || empty($tanggal)) {
                $_SESSION['error'] = "Nama Kapal dan Tanggal pemeriksaan wajib diisi!";
                $redirect = empty($id_draft) ? "/form-input?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kategori) : "/form-input?id_draft=" . $id_draft;
                header("Location: " . BASE_URL . $redirect);
                exit;
            }

            $rules = self::getRules($kategori, $sub_kategori);
            
            $uploaded_syarat = [];
            if (!empty($id_draft)) {
                $existing_files = Report::getFilesByReportId($pdo, $id_draft);
                foreach ($existing_files as $ef) {
                    $uploaded_syarat[] = $ef->jenis_syarat;
                }
            }

            if ($action === 'submit') {
                foreach ($rules as $syarat => $is_wajib) {
                    if ($is_wajib) {
                        $is_uploaded_now = isset($_FILES['files']['name'][$syarat]) && !empty($_FILES['files']['name'][$syarat][0]);
                        $is_uploaded_before = in_array($syarat, $uploaded_syarat);

                        if (!$is_uploaded_now && !$is_uploaded_before) {
                            $_SESSION['error'] = "Dokumen syarat wajib: <b>$syarat</b> belum diunggah secara lengkap!";
                            $redirect = empty($id_draft) ? "/form-input?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kategori) : "/form-input?id_draft=" . $id_draft;
                            header("Location: " . BASE_URL . $redirect);
                            exit;
                        }
                    }
                }
            }

            if (empty($id_draft)) {
                $id_report = Report::createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, $status_simpan);
            } else {
                $id_report = $id_draft;
                Report::updateMaster($pdo, $id_report, $id_user, $nama_kapal, $tanggal, $status_simpan);
            }

            $targetDir = __DIR__ . '/../../public/uploads/reports/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            if (isset($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
                foreach ($_FILES['files']['name'] as $syarat => $fileNames) {
                    if (is_array($fileNames)) {
                        foreach ($fileNames as $index => $fileName) {
                            if (!empty($fileName)) {
                                $fileTmpName = $_FILES['files']['tmp_name'][$syarat][$index];
                                $fileSize = $_FILES['files']['size'][$syarat][$index];
                                $fileError = $_FILES['files']['error'][$syarat][$index];

                                if ($fileError === 0) {
                                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                                    $newSystemName = uniqid('FILE_', true) . '.' . $fileExt;
                                    $destination = $targetDir . $newSystemName;

                                    if (move_uploaded_file($fileTmpName, $destination)) {
                                        Report::addFile($pdo, $id_report, $syarat, $fileName, $newSystemName, $fileSize);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($action === 'draft') {
                $_SESSION['success'] = "Laporan berhasil disimpan ke Draft Wilayah Kerja Anda!";
            } else {
                $_SESSION['success'] = "Laporan berhasil diunggah!";
            }
            
            header("Location: " . BASE_URL . "/dashboard-pegawai");
            exit;
        }
    }

    public static function detail($pdo) {
        if (!isset($_SESSION['id_user'])) {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $report = Report::getById($pdo, $id_report);
        if (!$report) {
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
            
            if (Report::deleteDraftByOwner($pdo, $id_report, $id_user)) {
                $_SESSION['success'] = "Draft berhasil dihapus.";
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

            if ($fileData && $fileData->id_wilayah == $_SESSION['id_wilayah']) {
                $filePath = __DIR__ . '/../../public/uploads/reports/' . $fileData->nama_file_sistem;
                if(file_exists($filePath)) unlink($filePath);
                $pdo->prepare("DELETE FROM report_files WHERE id_file = ?")->execute([$id_file]);
                Report::recordContributor($pdo, $id_report, $id_user, 'pembantu');
                $_SESSION['success'] = "Berkas berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Gagal menghapus berkas.";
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

            if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] == 0) {
                $fileName = $_FILES['new_file']['name'];
                $fileTmp = $_FILES['new_file']['tmp_name'];
                $fileSize = $_FILES['new_file']['size'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $targetDir = __DIR__ . '/../../public/uploads/reports/';
                $newSystemName = uniqid('FILE_', true) . '.' . $fileExt;
                if (move_uploaded_file($fileTmp, $targetDir . $newSystemName)) {
                    Report::addSingleFileToReport($pdo, $id_report, $syarat, $fileName, $newSystemName, $fileSize, $id_user);

                    $stmtRep = $pdo->prepare("SELECT kategori_laporan FROM reports_master WHERE id_report = ?");
                    $stmtRep->execute([$id_report]);
                    $repInfo = $stmtRep->fetch();
                    $kategori_laporan = $repInfo->kategori_laporan ?? 'Laporan';

                    $stmtClear = $pdo->prepare("UPDATE notifications SET status = 'read' WHERE id_user = ? AND id_report = ?");
                    $stmtClear->execute([$id_user, $id_report]);

                    $stmtAdmin = $pdo->prepare("SELECT id_user FROM users WHERE role = 'admin' LIMIT 1");
                    $stmtAdmin->execute();
                    $admin = $stmtAdmin->fetch();

                    if ($admin) {
                        $admin_id = $admin->id_user;
                        $pesan_admin = "Pegawai $nama_pegawai telah mengunggah ulang berkas pada $kategori_laporan (Jenis Syarat: $syarat).";
                        $stmtNotifAdmin = $pdo->prepare("INSERT INTO notifications (id_user, id_report, pesan, status) VALUES (?, ?, ?, 'unread')");
                        $stmtNotifAdmin->execute([$admin_id, $id_report, $pesan_admin]);
                    }

                    $_SESSION['success'] = "File tambahan berhasil diunggah!";
                } else {
                    $_SESSION['error'] = "Gagal mengunggah file.";
                }
            }
            header("Location: " . BASE_URL . "/detail-report?id=" . $id_report);
            exit;
        }
    }

    public static function getRules($kategori, $sub) {
        $kategori = trim($kategori);
        if ($kategori === 'PHQC 14' || $kategori === 'PHQC 14 ') {
            $kategori = 'PHQC 14+';
        }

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