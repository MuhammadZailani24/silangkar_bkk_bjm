<?php
// File: src/Controllers/AdminController.php
require_once __DIR__ . '/../Models/Report.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/AdminDocument.php';
require_once __DIR__ . '/../Helpers/BackupHelper.php';
require_once __DIR__ . '/ReportController.php';

class AdminController {

    public static function dashboard($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }


        BackupHelper::runAutomaticBackup($pdo);

        $admin_notifications = [];
        if (isset($_SESSION['id_user'])) {
            $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? AND status = 'unread' ORDER BY waktu DESC");
            $stmtNotif->execute([$_SESSION['id_user']]);
            $admin_notifications = $stmtNotif->fetchAll();
        }

        $wilayahStmt = $pdo->query("SELECT * FROM wilayah_kerja ORDER BY nama_wilayah ASC");
        $wilayahList = $wilayahStmt->fetchAll(PDO::FETCH_ASSOC);

        $admin_drafts = [];
        if (isset($_SESSION['id_user'])) {
            $stmtDrafts = $pdo->prepare("
                SELECT rm.*, w.nama_wilayah 
                FROM reports_master rm 
                LEFT JOIN wilayah_kerja w ON rm.id_wilayah = w.id_wilayah 
                WHERE rm.id_user = ? AND rm.status = 'draft' 
                ORDER BY rm.waktu_upload DESC
            ");
            $stmtDrafts->execute([$_SESSION['id_user']]);
            $admin_drafts = $stmtDrafts->fetchAll(PDO::FETCH_OBJ);
        }

        require_once __DIR__ . '/../../views/admin/dashboard.php';
    }

    public static function createDraftTask($pdo) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin') {
            $id_wilayah = intval($_POST['id_wilayah']);
            $kategori = trim($_POST['kategori_laporan']);
            $sub_kategori = trim($_POST['sub_kategori']);
            if (in_array($kategori, ['GENDEC', 'OMKABA'], true)) {
                $sub_kategori = 'Tidak Ada';
            }
            $nama_kapal = trim($_POST['nama_kapal']);
            $tanggal = date('Y-m-d'); 
            $id_user = $_SESSION['id_user']; 

            $id_report = Report::createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, 'draft');

            $pdo->prepare("UPDATE reports_master SET is_penugasan = 1 WHERE id_report = ?")->execute([$id_report]);

            $_SESSION['success'] = "Draft Penugasan berhasil dikirim ke Wilayah Kerja tersebut!";
            header("Location: " . BASE_URL . "/admin-all-drafts");
            exit;
        }
    }

    public static function allDrafts($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        Report::ensureContributorsColumn($pdo);
        $stmt = $pdo->query("
            SELECT rm.*, w.nama_wilayah, u.nama_lengkap 
            FROM reports_master rm 
            LEFT JOIN wilayah_kerja w ON rm.id_wilayah = w.id_wilayah 
            LEFT JOIN users u ON rm.id_user = u.id_user
            WHERE rm.is_penugasan = 1 
            ORDER BY rm.waktu_upload DESC
        ");
        $all_drafts = Report::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_OBJ));

        require_once __DIR__ . '/../../views/admin/all_drafts.php';
    }

    public static function categoryReports($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        Report::ensureContributorsColumn($pdo);

        try {
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Tidak Ada' WHERE kategori_laporan IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori <> 'Tidak Ada')");
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Dalam Kota' WHERE kategori_laporan NOT IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori NOT IN ('Dalam Kota', 'Luar Kota'))");
        } catch (Exception $e) {}

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'COP';
        
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, u.nama_lengkap AS nama_pembuat, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON COALESCE(rm.id_wilayah, u.id_wilayah) = w.id_wilayah 
                               WHERE rm.kategori_laporan = ? AND rm.status = 'selesai' 
                               ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC");
        $stmt->execute([$kategori]);
        $reports = Report::attachContributorsInfo($pdo, $stmt->fetchAll());

        $wilayahStmt = $pdo->query("SELECT * FROM wilayah_kerja ORDER BY nama_wilayah ASC");
        $wilayahList = $wilayahStmt->fetchAll(PDO::FETCH_ASSOC);

        require_once __DIR__ . '/../../views/admin/category_reports.php';
    }

    public static function searchReportsApi($pdo) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        ob_start();
        @ini_set('display_errors', '0');

        $jsonOut = function ($payload, $status = 200) {
            while (ob_get_level() > 0) { ob_end_clean(); }
            if (!headers_sent()) {
                http_response_code($status);
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('Pragma: no-cache');
                header('X-Content-Type-Options: nosniff');
            }
            $flags = 0;
            if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
                $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
            } elseif (defined('JSON_PARTIAL_OUTPUT_ON_ERROR')) {
                $flags |= JSON_PARTIAL_OUTPUT_ON_ERROR;
            }
            $json = json_encode($payload, $flags);
            if ($json === false) {
                http_response_code(500);
                $json = json_encode([
                    'error'  => 'Gagal membentuk JSON dari data hasil pencarian.',
                    'code'   => 'JSON_ENCODE_FAILED',
                    'detail' => json_last_error_msg()
                ]);
            }
            echo $json;
            exit;
        };

        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            $jsonOut([
                'error'  => 'Sesi login habis atau Anda tidak berhak mengakses pencarian. Silakan login ulang.',
                'code'   => 'UNAUTHORIZED',
                'detail' => 'role di session: ' . (isset($_SESSION['role']) ? $_SESSION['role'] : '(kosong)')
            ], 403);
        }

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $sub = isset($_GET['sub']) ? trim($_GET['sub']) : '';
        $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

        $isGendec = in_array($kategori, ['GENDEC', 'OMKABA'], true);

        if (empty($kategori) || (empty($sub) && !$isGendec) || empty($keyword)) {
            $jsonOut([]);
        }

        try {
            Report::ensureContributorsColumn($pdo);
            Report::ensureActivityTable($pdo);
            $searchParam = "%{$keyword}%";

            $subSql = $isGendec ? "" : " AND rm.sub_kategori = ? ";
            $stmt = $pdo->prepare("SELECT rm.id_report, rm.nama_kapal, rm.tanggal_pemeriksaan, rm.waktu_upload, rm.petugas_pembantu, rm.id_user, u.nama_lengkap
                                   FROM reports_master rm 
                                   JOIN users u ON rm.id_user = u.id_user 
                                   WHERE rm.kategori_laporan = ? " . $subSql . " AND rm.status = 'selesai' 
                                   AND (
                                       rm.nama_kapal LIKE ? 
                                       OR u.nama_lengkap LIKE ? 
                                       OR rm.petugas_pembantu LIKE ? 
                                       OR rm.tanggal_pemeriksaan LIKE ? 
                                       OR rm.waktu_upload LIKE ?
                                       OR EXISTS (
                                           SELECT 1 FROM user_activity_logs l 
                                           WHERE l.id_report = rm.id_report AND l.nama_user LIKE ?
                                       )
                                   )
                                   ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC 
                                   LIMIT 30"); 

            $params = [$kategori];
            if (!$isGendec) { $params[] = $sub; }
            array_push($params, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
            $stmt->execute($params);
            $results = Report::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_ASSOC));

            $jsonOut($results);
        } catch (\Throwable $e) {
            error_log('[searchReportsApi] ' . $e->getMessage());
            $jsonOut([
                'error'  => 'Query pencarian di database gagal dijalankan.',
                'code'   => 'DB_ERROR',
                'detail' => 'Hubungi administrator jika masalah berlanjut.'
            ], 500);
        }
    }

    public static function exportReports($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        Report::ensureContributorsColumn($pdo);

        $format = isset($_GET['format']) ? trim($_GET['format']) : 'excel';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'COP';
        $sub = isset($_GET['sub']) ? trim($_GET['sub']) : '';
        $id_wilayah = isset($_GET['id_wilayah']) ? trim($_GET['id_wilayah']) : '';
        $periode = isset($_GET['periode']) ? trim($_GET['periode']) : 'all';
        $tgl_mulai = isset($_GET['tgl_mulai']) ? trim($_GET['tgl_mulai']) : '';
        $tgl_selesai = isset($_GET['tgl_selesai']) ? trim($_GET['tgl_selesai']) : '';

        $kategoriTanpaSub = ['GENDEC', 'OMKABA'];
        if (in_array($kategori, $kategoriTanpaSub, true)) {
            $sub = 'Tidak Ada';
            $display_sub = 'KHUSUS';
        } else {
            $display_sub = str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub);
        }

        date_default_timezone_set('Asia/Makassar');
        if ($periode === 'today') {
            $tgl_mulai = date('Y-m-d');
            $tgl_selesai = date('Y-m-d');
        } elseif ($periode === 'month') {
            $tgl_mulai = date('Y-m-01');
            $tgl_selesai = date('Y-m-t');
        } elseif ($periode === 'year') {
            $tgl_mulai = date('Y-01-01');
            $tgl_selesai = date('Y-12-31');
        }

        $rules = [];
        if ($kategori === 'SSCC') {
            if ($sub === 'Dalam Kota') {
                $rules = [
                    'Surat Tugas' => true, 'Permohonan Agen' => true, 'SPK' => true, 
                    'Dokumentasi' => true, 'Hasil Pemeriksaan' => true, 
                    'Berita Acara Pemeriksaan' => true, 'Sertifikat SSCC' => true
                ];
            } else {
                $rules = [
                    'Surat Tugas' => true, 'Permohonan Agen' => true, 'SPK' => true, 
                    'Dokumentasi' => true, 'Hasil Pemeriksaan' => true, 
                    'Berita Acara Pemeriksaan' => true, 'Sertifikat SSCC' => true, 
                    'Berkas RPL' => false
                ];
            }
        } elseif ($kategori === 'SSCEC') {
            if ($sub === 'Dalam Kota') {
                $rules = [
                    'Permohonan Agen' => true, 'Surat Tugas' => true, 
                    'Berita Acara Pemeriksaan' => true, 'Dokumentasi Kegiatan' => true, 
                    'Hasil Pemeriksaan Atau Rekomendasi' => true, 'Sertifikat' => false
                ];
            } else {
                $rules = [
                    'Permohonan Agen' => true, 'Surat Tugas' => true, 
                    'Berita Acara Pemeriksaan' => true, 'Dokumentasi Kegiatan' => true, 
                    'Hasil Pemeriksaan Atau Rekomendasi' => true, 'Sertifikat' => false, 
                    'Berkas RPL' => false
                ];
            }
        } else {
            if (class_exists('ReportController') && method_exists('ReportController', 'getRules')) {
                $rules = ReportController::getRules($kategori, $sub);
            } else {
                $rules = [
                    'Surat Tugas' => true, 'Permohonan Agen' => true, 
                    'Berita Acara Pemeriksaan' => true, 'Dokumentasi Kegiatan' => true, 
                    'Hasil Pemeriksaan Atau Rekomendasi' => true
                ];
                if (strtolower($sub) === 'luar kota') $rules['Berkas RPL'] = false;
            }
        }

        $sql = "SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
                FROM reports_master rm 
                JOIN users u ON rm.id_user = u.id_user 
                LEFT JOIN wilayah_kerja w ON COALESCE(rm.id_wilayah, u.id_wilayah) = w.id_wilayah 
                WHERE rm.kategori_laporan = ? 
                AND rm.status IN ('selesai', 'draft')";
        
        $params = [$kategori];

        if (!in_array($kategori, $kategoriTanpaSub, true) && $sub !== '') {
            $sql .= " AND rm.sub_kategori = ?";
            $params[] = $sub;
        }

        if (!empty($id_wilayah)) {
            $sql .= " AND COALESCE(rm.id_wilayah, u.id_wilayah) = ?";
            $params[] = $id_wilayah;
        }

        if ($periode !== 'all' && $tgl_mulai !== '' && $tgl_selesai !== '') {
            $sql .= " AND COALESCE(NULLIF(rm.tanggal_pemeriksaan, ''), DATE(rm.waktu_upload)) BETWEEN ? AND ?";
            $params[] = $tgl_mulai;
            $params[] = $tgl_selesai;
        }

        $sql .= " ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reports = Report::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_ASSOC));

        $detailedData = [];
        foreach ($reports as $r) {
            $stmtFiles = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
            $stmtFiles->execute([$r['id_report']]);
            $files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);
            
            $uploaded = [];
            foreach ($files as $f) {
                $uploaded[trim($f['jenis_syarat'])][] = trim($f['nama_file_asli']);
            }

            $formattedListHtml = [];
            $formattedListExcel = [];
            $isDraft = (strtolower(trim((string)($r['status'] ?? ''))) === 'draft');
            
            foreach ($rules as $syarat => $is_wajib) {
                $syarat = trim($syarat);
                if (isset($uploaded[$syarat])) {
                    $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars(implode(', ', $uploaded[$syarat]));
                    $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars(implode(', ', $uploaded[$syarat]));
                    unset($uploaded[$syarat]); 
                } else {
                    if ($isDraft || $is_wajib) {
                        $teks_status = $is_wajib ? "- (Belum Diunggah)" : "- (Opsional, Belum Diunggah)";
                        $warna = $is_wajib ? "#dc2626" : "#f59e0b"; 

                        $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : <span style='color:{$warna}; font-weight:bold;'>" . $teks_status . "</span>";
                        $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : <font color='{$warna}'><b>" . $teks_status . "</b></font>";
                    }
                }
            }
            
            foreach ($uploaded as $syarat => $namaFile) {
                $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars(implode(', ', $namaFile));
                $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars(implode(', ', $namaFile));
            }

            $r['jenis_dan_syarat_html'] = implode('<br>', $formattedListHtml);
            $r['jenis_dan_syarat_excel'] = implode("<br style='mso-data-placement:same-cell;' />", $formattedListExcel);
            $detailedData[] = $r;
        }

        if ($format === 'excel') {
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="Rekap_Laporan_' . str_replace(' ', '_', $kategori) . '_' . str_replace(' ', '_', $display_sub) . '.xls"');
            
            echo '<table border="1">';
            echo '<tr><td colspan="8" align="center" style="font-size: 16px;"><b>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</b></td></tr>';
            echo '<tr><td colspan="8" align="center" style="font-size: 18px;"><b>BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</b></td></tr>';
            echo '<tr><td colspan="8" align="center">Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</td></tr>';
            echo '<tr><td colspan="8" align="center">Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</td></tr>';
            echo '<tr><td colspan="8"></td></tr>';
            
            echo '<tr><td colspan="8" align="center" style="font-size: 14px;"><b>REKAPITULASI LAPORAN ' . strtoupper(htmlspecialchars($kategori)) . ' (' . strtoupper(htmlspecialchars($display_sub)) . ')</b></td></tr>';
            echo '<tr><td colspan="8"></td></tr>';

            echo '<tr style="background-color: #065f46; color: white; font-weight: bold;">';
            echo '<th>No</th>';
            echo '<th>Nama Kapal</th>';
            echo '<th>Wilayah Kerja</th>';
            echo '<th>Pegawai Pengunggah</th>';
            echo '<th>Tanggal Pemeriksaan</th>';
            echo '<th>Status Laporan</th>'; 
            echo '<th>Waktu Terakhir Disimpan</th>';
            echo '<th>Jenis & Syarat (Berkas Diunggah)</th>';
            echo '</tr>';

            $no = 1;
            foreach ($detailedData as $row) {
                $isDraft = (strtolower(trim((string)($row['status'] ?? ''))) === 'draft');
                $pegawaiTampil = !empty($row['daftar_petugas']) ? $row['daftar_petugas'] : ($row['nama_lengkap'] ?? '-');
                $statusExcel = $isDraft ? 'DRAFT (Belum Selesai)' : 'SELESAI';

                $rowStyle = $isDraft ? ' style="background-color: #fef2f2; color: #dc2626;"' : '';
                $pegawaiHtmlExcel = $isDraft
                    ? '<font color="#dc2626"><b>' . htmlspecialchars($pegawaiTampil) . '</b></font>'
                    : htmlspecialchars($pegawaiTampil);
                $statusHtmlExcel = $isDraft
                    ? '<font color="#dc2626"><b>' . $statusExcel . '</b></font>'
                    : '<font color="#15803d"><b>' . $statusExcel . '</b></font>';

                echo '<tr' . $rowStyle . '>';
                echo '<td align="center" valign="top">' . $no++ . '</td>';
                echo '<td valign="top"><b>' . htmlspecialchars($row['nama_kapal'] ?: '(Nama Kapal Kosong)') . '</b></td>';
                echo '<td valign="top">' . htmlspecialchars($row['nama_wilayah'] ?? 'Kantor Induk') . '</td>';
                echo '<td valign="top" style="' . ($isDraft ? 'color: #dc2626; font-weight: bold;' : '') . '">' . $pegawaiHtmlExcel . '</td>';
                echo '<td align="center" valign="top">' . htmlspecialchars($row['tanggal_pemeriksaan'] ?? '-') . '</td>';
                echo '<td align="center" valign="top" style="font-weight:bold; color:' . ($isDraft ? '#dc2626' : '#15803d') . ';">' . $statusHtmlExcel . '</td>';
                echo '<td valign="top">' . htmlspecialchars($row['waktu_upload']) . '</td>';
                echo '<td valign="top">' . $row['jenis_dan_syarat_excel'] . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            exit;

        } elseif ($format === 'pdf') {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html>
            <html lang="id">
            <head>
                <meta charset="utf-8">
                <title>Rekap Laporan ' . htmlspecialchars($kategori) . '</title>
                <style>
                    body { font-family: "Times New Roman", Times, serif; color: #000; margin: 0; padding: 0; }
                    @media print {
                        @page { size: landscape; margin: 10mm 15mm 15mm 15mm; }
                        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                        table.data-table { page-break-inside: auto; }
                        tr { page-break-inside: avoid !important; page-break-after: auto; }
                        td, th { page-break-inside: avoid !important; }
                        thead { display: table-header-group; }
                        tfoot { display: table-footer-group; }
                    }
                    .kop-surat { width: 100%; border-collapse: collapse; border: none; margin-bottom: 5px; }
                    .kop-surat td { border: none; padding: 0; vertical-align: middle; }
                    .kop-text { text-align: center; line-height: 1.3; }
                    .kop-text h2 { margin: 0; font-size: 18px; font-weight: bold; font-family: Arial, sans-serif; }
                    .kop-text h1 { margin: 3px 0; font-size: 20px; font-weight: bold; font-family: Arial, sans-serif; }
                    .kop-text p { margin: 0; font-size: 12px; font-family: Arial, sans-serif; }
                    .garis-kop { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 2px; margin-top: 10px; margin-bottom: 20px; }
                    .data-table { width: 100%; border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11px; }
                    .data-table th, .data-table td { border: 1px solid #000; padding: 6px 8px; text-align: left; vertical-align: top; }
                    .data-table th { background: #065f46 !important; color: white !important; font-size: 11px; text-align: center; }
                    .judul-laporan { text-align: center; margin: 0 0 15px 0; font-size: 14px; font-family: Arial, sans-serif; font-weight: bold; }
                    .draft-row { background-color: #fef2f2 !important; color: #dc2626 !important; }
                    .draft-text { color: #dc2626 !important; font-weight: bold !important; }
                </style>
            </head>
            <body>';

            $logoKemenkes = BASE_URL . '/assets/img/logo_bkkside2.webp';
            $logoGaruda = BASE_URL . '/assets/img/logo_karantina.webp';

            echo '
            <table class="kop-surat">
                <tr>
                    <td width="15%" style="text-align: center;">
                        <img src="' . $logoKemenkes . '" style="height: 70px; object-fit: contain;" alt="Kemenkes Logo" onerror="this.style.display=\'none\'">
                    </td>
                    <td width="70%" class="kop-text">
                        <h2>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</h2>
                        <h1>BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</h1>
                        <p>Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</p>
                        <p>Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</p>
                    </td>
                    <td width="15%" style="text-align: center;">
                        <img src="' . $logoGaruda . '" style="height: 70px; object-fit: contain;" alt="BKK Logo" onerror="this.style.display=\'none\'">
                    </td>
                </tr>
            </table>
            <div class="garis-kop"></div>
            ';

            echo '<div class="judul-laporan">REKAPITULASI LAPORAN ' . strtoupper(htmlspecialchars($kategori)) . ' (' . strtoupper(htmlspecialchars($display_sub)) . ')</div>';
            
            echo '<table class="data-table">';
            echo '<thead>
                    <tr>
                        <th width="3%">No</th>
                        <th width="14%">Nama Kapal</th>
                        <th width="11%">Wilayah Kerja</th>
                        <th width="12%">Pegawai</th>
                        <th width="9%">Tgl Periksa</th>
                        <th width="8%">Status</th>
                        <th width="10%">Waktu Upload</th>
                        <th width="33%">Jenis & Syarat (Berkas Diunggah)</th>
                    </tr>
                  </thead>';
            echo '<tbody>';

            $no = 1;
            foreach ($detailedData as $row) {
                $isDraft = (strtolower(trim((string)($row['status'] ?? ''))) === 'draft');
                $pegawaiTampil = !empty($row['daftar_petugas']) ? $row['daftar_petugas'] : ($row['nama_lengkap'] ?? '-');

                $trClass = $isDraft ? ' class="draft-row"' : '';
                $pegawaiHtml = $isDraft
                    ? '<span class="draft-text" style="color:#dc2626; font-weight:bold;">' . htmlspecialchars($pegawaiTampil) . '</span>'
                    : htmlspecialchars($pegawaiTampil);
                $statusHtml = $isDraft
                    ? '<span class="draft-text" style="color:#dc2626; font-weight:bold;">DRAFT</span>' 
                    : '<span style="color:green; font-weight:bold;">SELESAI</span>';

                echo '<tr' . $trClass . '>';
                echo '<td align="center">' . $no++ . '</td>';
                echo '<td><b>' . htmlspecialchars($row['nama_kapal'] ?: '(Kosong)') . '</b></td>';
                echo '<td>' . htmlspecialchars($row['nama_wilayah'] ?? 'Kantor Induk') . '</td>';
                echo '<td' . ($isDraft ? ' class="draft-text" style="color:#dc2626; font-weight:bold;"' : '') . '>' . $pegawaiHtml . '</td>';
                echo '<td align="center">' . htmlspecialchars($row['tanggal_pemeriksaan'] ?? '-') . '</td>';
                echo '<td align="center"' . ($isDraft ? ' class="draft-text" style="color:#dc2626; font-weight:bold;"' : '') . '>' . $statusHtml . '</td>';
                echo '<td align="center">' . htmlspecialchars($row['waktu_upload']) . '</td>';
                echo '<td style="line-height: 1.5;">' . $row['jenis_dan_syarat_html'] . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            echo '<script>
                    window.onload = function() {
                        setTimeout(function() { window.print(); }, 500);
                    };
                  </script>
            </body></html>';
            exit;
        }
    }

    public static function detailReport($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $report = Report::getById($pdo, $id_report);
        
        if (!$report) {
            $_SESSION['error'] = "Laporan tidak ditemukan.";
            header("Location: " . BASE_URL . "/dashboard-admin");
            exit;
        }

        $files = Report::getFilesByReportId($pdo, $id_report);

        if ($report->status === 'draft' && empty($files)) {
            $_SESSION['error'] = "Draft penugasan ini belum diisi atau belum diunggah berkasnya oleh pegawai.";
            header("Location: " . BASE_URL . "/admin-all-drafts");
            exit;
        }

        if (isset($_SESSION['id_user'])) {
            $stmtClear = $pdo->prepare("UPDATE notifications SET status = 'read' WHERE id_user = ? AND id_report = ?");
            $stmtClear->execute([$_SESSION['id_user'], $id_report]);
        }
        
        require_once __DIR__ . '/../../views/admin/detail_report.php';
    }

    public static function downloadFile($pdo) {
        if (strtolower($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit; }
        $stmt = $pdo->prepare("SELECT id_file FROM report_files WHERE nama_file_sistem = ? LIMIT 1");
        $stmt->execute([basename((string)($_GET['file'] ?? ''))]);
        $_GET['id_file'] = (int)$stmt->fetchColumn();
        ReportController::download($pdo);
    }

    public static function deleteReport($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if (Report::deleteFolder($pdo, $id_report, $_SESSION['id_user'], true)) {
            $_SESSION['success'] = 'Laporan berhasil dihapus oleh admin.';
        } else {
            $_SESSION['error'] = 'Laporan tidak ditemukan atau gagal dihapus.';
        }
        header("Location: " . BASE_URL . "/admin-all-drafts");
        exit;
    }

    public static function deleteReportFile($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_file = isset($_POST['id_file']) ? intval($_POST['id_file']) : 0;
            $id_report = isset($_POST['id_report']) ? intval($_POST['id_report']) : 0;
            $alasan = trim($_POST['alasan_hapus'] ?? 'Terdapat kesalahan pada berkas ini, silakan unggah ulang.');
            
            $stmt = $pdo->prepare("SELECT rf.*, rm.id_user, rm.kategori_laporan, rm.sub_kategori FROM report_files rf JOIN reports_master rm ON rf.id_report = rm.id_report WHERE rf.id_file = ?");
            $stmt->execute([$id_file]);
            $fileData = $stmt->fetch();

            if ($fileData && (int)$fileData->id_report === $id_report) {
                try {
                    $pdo->beginTransaction();
                    $lock = $pdo->prepare("SELECT id_report FROM reports_master WHERE id_report = ? FOR UPDATE");
                    $lock->execute([$id_report]);
                    if (!$lock->fetchColumn()) throw new RuntimeException('Folder tidak ditemukan.');
                    $del = $pdo->prepare("DELETE FROM report_files WHERE id_file = ? AND id_report = ?");
                    $del->execute([$id_file, $id_report]);
                    if ($del->rowCount() !== 1) throw new RuntimeException('Berkas tidak ditemukan.');
                    $pesan = 'Berkas [' . $fileData->jenis_syarat . '] (' . $fileData->nama_file_asli . ') pada laporan ' . $fileData->kategori_laporan . ' telah dihapus oleh Admin. Alasan: ' . $alasan;
                    $stmtNotif = $pdo->prepare("INSERT INTO notifications (id_user, id_report, pesan, status) VALUES (?, ?, ?, 'unread')");
                    $stmtNotif->execute([$fileData->id_user, $id_report, $pesan]);
                    $pdo->commit();
                    $filePath = __DIR__ . '/../../public/uploads/reports/' . basename($fileData->nama_file_sistem);
                    if (is_file($filePath) && !unlink($filePath)) error_log('[SILANGKAR] Berkas yatim perlu dibersihkan');
                    $_SESSION['success'] = 'Berkas berhasil dihapus dan notifikasi dikirim ke pegawai.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('[SILANGKAR] Hapus berkas admin: ' . $e->getMessage());
                    $_SESSION['error'] = 'Gagal menghapus berkas.';
                }
            } else {
                $_SESSION['error'] = 'Berkas tidak ditemukan.';
            }
            header("Location: " . BASE_URL . "/admin-detail-report?id=" . $id_report);
            exit;
        }
    }

    public static function officeInfo($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        date_default_timezone_set('Asia/Makassar');
        $tahunBerjalan = (int)date('Y');

        try {
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Tidak Ada' WHERE kategori_laporan IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori <> 'Tidak Ada')");
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Dalam Kota' WHERE kategori_laporan NOT IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori NOT IN ('Dalam Kota', 'Luar Kota'))");
        } catch (Exception $e) {}

        Report::ensureActivityTable($pdo);
        try {
            $stmtAllUsers = $pdo->query("
                SELECT u.id_user, u.nama_lengkap, u.username, u.role, w.nama_wilayah 
                FROM users u 
                LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                WHERE u.deleted_at IS NULL
                ORDER BY u.id_user ASC
            ");
            $allUsers = $stmtAllUsers->fetchAll(PDO::FETCH_OBJ);

            $stmtTracked = $pdo->query("SELECT DISTINCT id_user FROM user_activity_logs WHERE aksi IN ('USER_BARU', 'USER_BASELINE') AND id_user IS NOT NULL");
            $trackedIds = $stmtTracked->fetchAll(PDO::FETCH_COLUMN);
            $trackedMap = array_flip($trackedIds);

            $isFirstInit = empty($trackedIds);
            foreach ($allUsers as $usr) {
                if (!isset($trackedMap[$usr->id_user])) {
                    $wName = !empty($usr->nama_wilayah) ? $usr->nama_wilayah : 'Kantor Induk';
                    $aksiUser = $isFirstInit ? 'USER_BASELINE' : 'USER_BARU';
                    $ketUser = $isFirstInit
                        ? 'Data akun eksisting sebelum pelacakan aktif'
                        : 'Mendaftarkan akun baru sebagai ' . strtoupper($usr->role) . ' (' . $usr->username . ')';

                    $stmtInsUsr = $pdo->prepare("
                        INSERT INTO user_activity_logs (id_user, id_report, nama_user, nama_wilayah, aksi, kategori_laporan, detail_aktivitas, waktu_aktivitas)
                        VALUES (?, NULL, ?, ?, ?, 'AKUN BARU', ?, ?)
                    ");
                    $stmtInsUsr->execute([
                        $usr->id_user,
                        $usr->nama_lengkap,
                        $wName,
                        $aksiUser,
                        $ketUser,
                        date('Y-m-d H:i:s')
                    ]);
                }
            }
        } catch (Throwable $e) {}

        $kategoriList = ['COP', 'PHQC 14+', 'SSCEC', 'SSCC', 'SP3K', 'OMKABA', 'GENDEC'];
        $kategoriTanpaSub = ['GENDEC', 'OMKABA'];

        $stmtWilayah = $pdo->query("SELECT id_wilayah, nama_wilayah FROM wilayah_kerja ORDER BY nama_wilayah ASC");
        $allWilayah = $stmtWilayah->fetchAll(PDO::FETCH_ASSOC);

        $stmtBreakdown = $pdo->prepare("
            SELECT 
                w.id_wilayah,
                w.nama_wilayah,
                rm.kategori_laporan,
                rm.sub_kategori,
                COUNT(DISTINCT rm.id_report) AS jumlah
            FROM wilayah_kerja w 
            LEFT JOIN reports_master rm ON w.id_wilayah = rm.id_wilayah
                AND rm.status = 'selesai'
                AND (
                    YEAR(rm.tanggal_pemeriksaan) = :tahun1 
                    OR (rm.tanggal_pemeriksaan IS NULL AND YEAR(rm.waktu_upload) = :tahun2)
                )
            GROUP BY w.id_wilayah, w.nama_wilayah, rm.kategori_laporan, rm.sub_kategori
        ");
        $stmtBreakdown->execute([
            ':tahun1' => $tahunBerjalan,
            ':tahun2' => $tahunBerjalan
        ]);
        $rawBreakdown = $stmtBreakdown->fetchAll(PDO::FETCH_ASSOC);

        $wilayahMap = [];
        foreach ($allWilayah as $w) {
            $wName = $w['nama_wilayah'];
            $catInit = [];
            foreach ($kategoriList as $kat) {
                $catInit[$kat] = [
                    'total'   => 0,
                    'rpl'     => 0,
                    'non_rpl' => 0,
                    'has_sub' => !in_array($kat, $kategoriTanpaSub, true)
                ];
            }
            $wilayahMap[$wName] = [
                'nama_wilayah'  => $wName,
                'total_upload'  => 0,
                'total_rpl'     => 0,
                'total_non_rpl' => 0,
                'total_khusus'  => 0,
                'categories'    => $catInit
            ];
        }

        $globalSummary = [
            'tahun_berjalan' => $tahunBerjalan,
            'total_laporan'  => 0,
            'total_rpl'      => 0,
            'total_non_rpl'  => 0,
            'total_khusus'   => 0,
            'total_pegawai'  => 0,
            'total_draft'    => 0,
            'per_kategori'   => []
        ];
        foreach ($kategoriList as $kat) {
            $globalSummary['per_kategori'][$kat] = [
                'total'   => 0,
                'rpl'     => 0,
                'non_rpl' => 0,
                'has_sub' => !in_array($kat, $kategoriTanpaSub, true)
            ];
        }

        foreach ($rawBreakdown as $row) {
            $wName = $row['nama_wilayah'];
            $kat   = trim($row['kategori_laporan'] ?? '');
            $sub   = trim($row['sub_kategori'] ?? '');
            $jml   = (int)$row['jumlah'];

            if ($kat === '' || $jml === 0 || !isset($wilayahMap[$wName])) {
                continue;
            }

            if (!isset($wilayahMap[$wName]['categories'][$kat])) {
                $wilayahMap[$wName]['categories'][$kat] = [
                    'total'   => 0,
                    'rpl'     => 0,
                    'non_rpl' => 0,
                    'has_sub' => !in_array($kat, $kategoriTanpaSub, true)
                ];
            }
            if (!isset($globalSummary['per_kategori'][$kat])) {
                $globalSummary['per_kategori'][$kat] = [
                    'total'   => 0,
                    'rpl'     => 0,
                    'non_rpl' => 0,
                    'has_sub' => !in_array($kat, $kategoriTanpaSub, true)
                ];
            }

            $wilayahMap[$wName]['total_upload'] += $jml;
            $wilayahMap[$wName]['categories'][$kat]['total'] += $jml;

            $globalSummary['total_laporan'] += $jml;
            $globalSummary['per_kategori'][$kat]['total'] += $jml;

            if (in_array($kat, $kategoriTanpaSub, true) || $sub === 'Tidak Ada') {
                $wilayahMap[$wName]['total_khusus'] += $jml;
                $globalSummary['total_khusus'] += $jml;
            } elseif ($sub === 'Luar Kota') {
                $wilayahMap[$wName]['total_rpl'] += $jml;
                $wilayahMap[$wName]['categories'][$kat]['rpl'] += $jml;
                $globalSummary['total_rpl'] += $jml;
                $globalSummary['per_kategori'][$kat]['rpl'] += $jml;
            } else {
                $wilayahMap[$wName]['total_non_rpl'] += $jml;
                $wilayahMap[$wName]['categories'][$kat]['non_rpl'] += $jml;
                $globalSummary['total_non_rpl'] += $jml;
                $globalSummary['per_kategori'][$kat]['non_rpl'] += $jml;
            }
        }

        $chartData = array_values($wilayahMap);
        usort($chartData, function($a, $b) {
            if ($b['total_upload'] === $a['total_upload']) {
                return strcmp($a['nama_wilayah'], $b['nama_wilayah']);
            }
            return $b['total_upload'] - $a['total_upload'];
        });

        try {
            $stmtUserCount = $pdo->query("SELECT COUNT(*) FROM users WHERE LOWER(role) = 'pegawai' AND deleted_at IS NULL");
            $globalSummary['total_pegawai'] = (int)$stmtUserCount->fetchColumn();

            $stmtDraftCount = $pdo->prepare("SELECT COUNT(*) FROM reports_master WHERE status = 'draft' AND YEAR(waktu_upload) = ?");
            $stmtDraftCount->execute([$tahunBerjalan]);
            $globalSummary['total_draft'] = (int)$stmtDraftCount->fetchColumn();
        } catch (Exception $e) {}

        $recent_activities = [];
        try {
            $stmtLogList = $pdo->query("
                SELECT id_log, nama_user AS nama_lengkap, nama_wilayah, aksi, kategori_laporan, detail_aktivitas, waktu_aktivitas AS waktu_upload
                FROM user_activity_logs
                WHERE aksi <> 'USER_BASELINE'
                ORDER BY waktu_aktivitas DESC, id_log DESC
                LIMIT 25
            ");
            $recent_activities = $stmtLogList->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        if (empty($recent_activities)) {
            $stmtActivity = $pdo->query("
                SELECT 
                    rm.kategori_laporan, 
                    rm.sub_kategori, 
                    rm.nama_kapal,
                    rm.waktu_upload, 
                    u.nama_lengkap, 
                    w.nama_wilayah,
                    'UPLOAD_LAPORAN' AS aksi
                FROM reports_master rm
                JOIN users u ON rm.id_user = u.id_user
                LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah
                WHERE rm.status = 'selesai'
                ORDER BY rm.waktu_upload DESC
                LIMIT 15
            ");
            $fallbackRows = $stmtActivity->fetchAll(PDO::FETCH_ASSOC);
            foreach ($fallbackRows as &$fb) {
                $subDisp = str_replace(['Dalam Kota', 'Luar Kota', 'Tidak Ada'], ['NON RPL', 'RPL', 'Khusus'], $fb['sub_kategori'] ?? '');
                $fb['detail_aktivitas'] = "Mengunggah laporan ($subDisp)" . (!empty($fb['nama_kapal']) ? " • Kapal: " . $fb['nama_kapal'] : "");
            }
            $recent_activities = $fallbackRows;
        }

        require_once __DIR__ . '/../../views/admin/office_info.php';
    }

    public static function documentsPage($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $jenis = isset($_GET['jenis']) ? trim($_GET['jenis']) : 'SOP';
        $documents = AdminDocument::getByJenis($pdo, $jenis);
        require_once __DIR__ . '/../../views/admin/manage_documents.php';
    }

    public static function storeDocument($pdo) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || strtolower($_SESSION['role'] ?? '') !== 'admin') return;
        $jenis = trim((string)($_POST['jenis_doc'] ?? ''));
        $dir = __DIR__ . '/../../public/uploads/admin_docs/';
        $name = null;
        try {
            if (!in_array($jenis, ['SOP','Format Surat Tugas','Jadwal Pos Pelayanan'], true)) throw new RuntimeException('Jenis dokumen tidak valid.');
            $file = $_FILES['doc_file'] ?? [];
            $name = UploadHelper::move($file, $dir, 'DOC_');
            if (!AdminDocument::create($pdo, $jenis, $file['name'], $name, $file['size'])) throw new RuntimeException('Pencatatan gagal.');
            $_SESSION['success'] = 'Dokumen berhasil diunggah!';
        } catch (Throwable $e) {
            if ($name && is_file($dir . $name)) unlink($dir . $name);
            error_log('[SILANGKAR] Upload dokumen: ' . $e->getMessage());
            $_SESSION['error'] = 'Dokumen gagal diunggah. Periksa jenis dan ukuran berkas.';
        }
        header('Location: ' . BASE_URL . '/admin-documents?jenis=' . urlencode($jenis)); exit;
    }

    public static function deleteDocument($pdo) {
        if (isset($_SESSION['role']) && strtolower($_SESSION['role']) == 'admin') {
            $id_doc = isset($_GET['id']) ? intval($_GET['id']) : 0;
            $jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'SOP';
            if (AdminDocument::delete($pdo, $id_doc)) {
                $_SESSION['success'] = "Dokumen berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Gagal menghapus dokumen.";
            }
            header("Location: " . BASE_URL . "/admin-documents?jenis=" . urlencode($jenis));
            exit;
        }
    }

    public static function downloadAdminDocument($pdo) {
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM admin_documents WHERE id_doc = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admin_documents WHERE nama_file_sistem = ? LIMIT 1");
            $stmt->execute([basename((string)($_GET['file'] ?? ''))]);
        }
        $doc = $stmt->fetch(PDO::FETCH_OBJ);
        if (!$doc) { http_response_code(404); exit; }
        $public = in_array($doc->jenis_doc, ['SOP','Format Surat Tugas'], true);
        $role = strtolower($_SESSION['role'] ?? '');
        if (!$public && !($role === 'admin' || ($role === 'pegawai' && $doc->jenis_doc === 'Jadwal Pos Pelayanan'))) {
            http_response_code(403); exit;
        }
        UploadHelper::serve(__DIR__ . '/../../public/uploads/admin_docs/', $doc->nama_file_sistem, $doc->nama_file_asli, !empty($_GET['inline']));
    }

    public static function manageUsers($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $stmt = $pdo->query("SELECT u.*, w.nama_wilayah FROM users u LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah WHERE u.deleted_at IS NULL ORDER BY u.id_user DESC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../../views/admin/manage_users.php';
    }

    public static function editUser($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_user = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ? AND deleted_at IS NULL");
        $stmt->execute([$id_user]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $_SESSION['error'] = "User tidak ditemukan.";
            header("Location: " . BASE_URL . "/admin-users");
            exit;
        }
        $wilayahStmt = $pdo->query("SELECT * FROM wilayah_kerja ORDER BY nama_wilayah ASC");
        $wilayahList = $wilayahStmt->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../../views/admin/edit_user.php';
    }

    public static function updateUser($pdo) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin') {
            $id_user = intval($_POST['id_user']);
            $nama_lengkap = trim($_POST['nama_lengkap']);
            $username = trim($_POST['username']);
            $id_wilayah = intval($_POST['id_wilayah']);
            $role = trim($_POST['role']);
            $password = trim($_POST['password'] ?? '');
            if ($nama_lengkap === '' || $username === '' || !in_array($role, ['admin','pegawai'], true)
                || ($id_user === (int)$_SESSION['id_user'] && $role !== 'admin')) {
                $_SESSION['error'] = 'Data akun atau peran tidak valid.';
                header('Location: ' . BASE_URL . '/admin-edit-user?id=' . $id_user); exit;
            }

            if (!User::getById($pdo, $id_user)) {
                $_SESSION['error'] = 'Akun tidak ditemukan atau sudah dihapus.';
                header('Location: ' . BASE_URL . '/admin-users'); exit;
            }
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, id_wilayah = ?, role = ?, password = ?, session_token = NULL WHERE id_user = ? AND deleted_at IS NULL");
                $stmt->execute([$nama_lengkap, $username, $id_wilayah, $role, $hashedPassword, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, id_wilayah = ?, role = ? WHERE id_user = ? AND deleted_at IS NULL");
                $stmt->execute([$nama_lengkap, $username, $id_wilayah, $role, $id_user]);
            }
            if (!User::getById($pdo, $id_user)) {
                $_SESSION['error'] = 'Akun tidak ditemukan atau sudah dihapus.';
                header('Location: ' . BASE_URL . '/admin-users'); exit;
            }
            $_SESSION['success'] = "Data user berhasil diperbarui!";
            header("Location: " . BASE_URL . "/admin-users");
            exit;
        }
    }

    public static function deleteUser($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $rawId = $_GET['id'] ?? '';
        $id_user = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : false;
        if ($id_user === false) {
            $_SESSION['error'] = 'ID akun tidak valid.';
            header('Location: ' . BASE_URL . '/admin-users'); exit;
        }
        if ($id_user == $_SESSION['id_user']) {
            $_SESSION['error'] = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
            header("Location: " . BASE_URL . "/admin-users");
            exit;
        }
        try {
            $user = User::getById($pdo, $id_user);
            if (!$user || !User::delete($pdo, $id_user)) {
                $_SESSION['error'] = 'Akun tidak ditemukan atau sudah dihapus.';
            } else {
                $_SESSION['success'] = 'Akun berhasil dihapus. Seluruh laporan, draft, dokumen dan riwayat tetap tersimpan.';
                Report::logActivity($pdo, (int)$_SESSION['id_user'], 'USER_HAPUS', '-', '',
                    'Menghapus akun ' . $user->nama_lengkap . ' (ID ' . $id_user . '); arsip dipertahankan.');
            }
        } catch (Throwable $e) {
            error_log('[SILANGKAR] Hapus akun: ' . $e->getMessage());
            $_SESSION['error'] = 'Gagal menghapus akun. Silakan coba kembali.';
        }
        header("Location: " . BASE_URL . "/admin-users");
        exit;
    }

    public static function manualBackup($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $filePath = BackupHelper::createBackupPackage($pdo);
        if ($filePath && file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            $_SESSION['error'] = "Gagal membuat file backup sistem.";
            header("Location: " . BASE_URL . "/dashboard-admin");
            exit;
        }
    }

    public static function dokumenOperasional($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        $docCounts = [
            'Format Surat Tugas'   => 0,
            'SOP'                  => 0,
            'Jadwal Pos Pelayanan' => 0,
        ];

        try {
            $stmt = $pdo->query("SELECT jenis_doc, COUNT(*) AS total FROM admin_documents GROUP BY jenis_doc");
            while ($row = $stmt->fetch(PDO::FETCH_OBJ)) {
                if (isset($docCounts[$row->jenis_doc])) {
                    $docCounts[$row->jenis_doc] = (int)$row->total;
                }
            }
        } catch (Exception $e) {}

        require_once __DIR__ . '/../../views/admin/dokumen_operasional.php';
    }
}
?>