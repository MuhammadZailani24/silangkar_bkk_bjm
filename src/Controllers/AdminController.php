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

        // OTOMATISASI PENAMBAHAN KOLOM UNTUK MELACAK DRAFT PENUGASAN ADMIN
        try {
            $pdo->exec("ALTER TABLE reports_master ADD COLUMN is_penugasan TINYINT(1) DEFAULT 0");
        } catch (Exception $e) {
            // Abaikan jika kolom sudah ada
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

        // MENGAMBIL DRAFT YANG DIBUAT OLEH ADMIN YANG SEDANG LOGIN (hanya untuk preview singkat di dashboard, opsional)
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
            // GENDEC & OMKABA tidak punya sub kategori -> selalu 'Tidak Ada'
            if (in_array($kategori, ['GENDEC', 'OMKABA'], true)) {
                $sub_kategori = 'Tidak Ada';
            }
            $nama_kapal = trim($_POST['nama_kapal']);
            $tanggal = date('Y-m-d'); 
            $id_user = $_SESSION['id_user']; 

            $id_report = Report::createMaster($pdo, $id_user, $id_wilayah, $kategori, $sub_kategori, $nama_kapal, $tanggal, 'draft');

            // Tandai bahwa ini adalah penugasan murni dari admin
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

        // Ambil semua laporan yang berstatus penugasan admin (baik sudah selesai atau masih draft)
        $stmt = $pdo->query("
            SELECT rm.*, w.nama_wilayah, u.nama_lengkap 
            FROM reports_master rm 
            LEFT JOIN wilayah_kerja w ON rm.id_wilayah = w.id_wilayah 
            LEFT JOIN users u ON rm.id_user = u.id_user
            WHERE rm.is_penugasan = 1 
            ORDER BY rm.waktu_upload DESC
        ");
        $all_drafts = $stmt->fetchAll(PDO::FETCH_OBJ);

        require_once __DIR__ . '/../../views/admin/all_drafts.php';
    }

    public static function categoryReports($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        try {
            // GENDEC & OMKABA tidak punya sub kategori -> selalu 'Tidak Ada'. Kategori lain yang tidak valid -> 'Dalam Kota'.
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Tidak Ada' WHERE kategori_laporan IN ('GENDEC', 'OMKABA') AND sub_kategori <> 'Tidak Ada'");
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Dalam Kota' WHERE kategori_laporan NOT IN ('GENDEC', 'OMKABA') AND sub_kategori NOT IN ('Dalam Kota', 'Luar Kota')");
        } catch (Exception $e) {}

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'COP';
        
        $stmt = $pdo->prepare("SELECT rm.*, u.nama_lengkap, w.nama_wilayah 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                               WHERE rm.kategori_laporan = ? AND rm.status = 'selesai' 
                               ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC");
        $stmt->execute([$kategori]);
        $reports = $stmt->fetchAll();

        $wilayahStmt = $pdo->query("SELECT * FROM wilayah_kerja ORDER BY nama_wilayah ASC");
        $wilayahList = $wilayahStmt->fetchAll(PDO::FETCH_ASSOC);

        require_once __DIR__ . '/../../views/admin/category_reports.php';
    }

    public static function searchReportsApi($pdo) {
        // ===== PENGAMAN OUTPUT JSON (agar aman di server NAS) =====
        // Buang semua output liar (warning/notice PHP, spasi, BOM dari file include) sebelum JSON dikirim,
        // karena satu karakter nyasar saja membuat res.json() di browser gagal tanpa pesan.
        while (ob_get_level() > 0) { ob_end_clean(); }
        ob_start();
        @ini_set('display_errors', '0');

        $jsonOut = function ($payload, $status = 200) {
            while (ob_get_level() > 0) { ob_end_clean(); }
            if (!headers_sent()) {
                http_response_code($status);
                header('Content-Type: application/json; charset=utf-8');
                // Cegah cache dari browser / reverse proxy NAS agar hasil pencarian selalu baru
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('Pragma: no-cache');
                header('X-Content-Type-Options: nosniff');
            }
            // Data dengan encoding rusak (charset DB NAS beda dengan lokal) membuat json_encode() mengembalikan false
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

        // GENDEC & OMKABA tidak punya sub kategori, jadi sub tidak wajib dan tidak ikut memfilter.
        $isGendec = in_array($kategori, ['GENDEC', 'OMKABA'], true);

        if (empty($kategori) || (empty($sub) && !$isGendec) || empty($keyword)) {
            $jsonOut([]);
        }

        try {
            $searchParam = "%{$keyword}%";

            $subSql = $isGendec ? "" : " AND rm.sub_kategori = ? ";
            $stmt = $pdo->prepare("SELECT rm.id_report, rm.nama_kapal, rm.tanggal_pemeriksaan, rm.waktu_upload, u.nama_lengkap 
                                   FROM reports_master rm 
                                   JOIN users u ON rm.id_user = u.id_user 
                                   WHERE rm.kategori_laporan = ? " . $subSql . " AND rm.status = 'selesai' 
                                   AND (rm.nama_kapal LIKE ? OR u.nama_lengkap LIKE ? OR rm.tanggal_pemeriksaan LIKE ? OR rm.waktu_upload LIKE ?)
                                   ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC 
                                   LIMIT 30"); 

            $params = [$kategori];
            if (!$isGendec) { $params[] = $sub; }
            array_push($params, $searchParam, $searchParam, $searchParam, $searchParam);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $jsonOut($results);
        } catch (\Throwable $e) {
            error_log('[searchReportsApi] ' . $e->getMessage());
            $jsonOut([
                'error'  => 'Query pencarian di database gagal dijalankan.',
                'code'   => 'DB_ERROR',
                'detail' => $e->getMessage()
            ], 500);
        }
    }

    public static function exportReports($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }

        $format = isset($_GET['format']) ? trim($_GET['format']) : 'excel';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'COP';
        $sub = isset($_GET['sub']) ? trim($_GET['sub']) : '';
        $id_wilayah = isset($_GET['id_wilayah']) ? trim($_GET['id_wilayah']) : '';
        
        $display_sub = str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub);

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
                LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah 
                WHERE rm.kategori_laporan = ? AND rm.sub_kategori = ? 
                AND rm.status IN ('selesai', 'draft')";
        
        $params = [$kategori, $sub];

        if (!empty($id_wilayah)) {
            $sql .= " AND rm.id_wilayah = ?";
            $params[] = $id_wilayah;
        }
        $sql .= " ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $detailedData = [];
        foreach ($reports as $r) {
            $stmtFiles = $pdo->prepare("SELECT * FROM report_files WHERE id_report = ?");
            $stmtFiles->execute([$r['id_report']]);
            $files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);
            
            $uploaded = [];
            foreach ($files as $f) {
                $uploaded[trim($f['jenis_syarat'])] = trim($f['nama_file_asli']);
            }

            $formattedListHtml = [];
            $formattedListExcel = [];
            
            foreach ($rules as $syarat => $is_wajib) {
                $syarat = trim($syarat);
                if (isset($uploaded[$syarat])) {
                    $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars($uploaded[$syarat]);
                    $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars($uploaded[$syarat]);
                    unset($uploaded[$syarat]); 
                } else {
                    if ($r['status'] === 'draft' || $is_wajib) {
                        $teks_status = $is_wajib ? "- (Belum Diunggah)" : "- (Opsional, Belum Diunggah)";
                        $warna = $is_wajib ? "#dc2626" : "#f59e0b"; 

                        $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : <span style='color:{$warna}; font-weight:bold;'>" . $teks_status . "</span>";
                        $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : <font color='{$warna}'><b>" . $teks_status . "</b></font>";
                    }
                }
            }
            
            foreach ($uploaded as $syarat => $namaFile) {
                $formattedListHtml[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars($namaFile);
                $formattedListExcel[] = "<b>" . htmlspecialchars($syarat) . "</b> : " . htmlspecialchars($namaFile);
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
                $statusExcel = ($row['status'] === 'draft') ? 'DRAFT (Belum Selesai)' : 'SELESAI';
                $color = ($row['status'] === 'draft') ? 'color: red;' : 'color: green;';

                echo '<tr>';
                echo '<td align="center" valign="top">' . $no++ . '</td>';
                echo '<td valign="top"><b>' . htmlspecialchars($row['nama_kapal'] ?: '(Nama Kapal Kosong)') . '</b></td>';
                echo '<td valign="top">' . htmlspecialchars($row['nama_wilayah'] ?? 'Kantor Induk') . '</td>';
                echo '<td valign="top">' . htmlspecialchars($row['nama_lengkap']) . '</td>';
                echo '<td align="center" valign="top">' . htmlspecialchars($row['tanggal_pemeriksaan'] ?? '-') . '</td>';
                echo '<td align="center" valign="top" style="font-weight:bold; ' . $color . '">' . $statusExcel . '</td>';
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
                $statusHtml = ($row['status'] === 'draft') 
                            ? '<span style="color:#dc2626; font-weight:bold;">DRAFT</span>' 
                            : '<span style="color:green; font-weight:bold;">SELESAI</span>';

                echo '<tr>';
                echo '<td align="center">' . $no++ . '</td>';
                echo '<td><b>' . htmlspecialchars($row['nama_kapal'] ?: '(Kosong)') . '</b></td>';
                echo '<td>' . htmlspecialchars($row['nama_wilayah'] ?? 'Kantor Induk') . '</td>';
                echo '<td>' . htmlspecialchars($row['nama_lengkap']) . '</td>';
                echo '<td align="center">' . htmlspecialchars($row['tanggal_pemeriksaan'] ?? '-') . '</td>';
                echo '<td align="center">' . $statusHtml . '</td>';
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

        // PERUBAHAN: Jika status masih draft dan belum ada file/berkas yang diunggah oleh user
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

    public static function downloadFile() {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $file_sistem = isset($_GET['file']) ? basename($_GET['file']) : '';
        $file_asli = isset($_GET['name']) ? $_GET['name'] : 'dokumen';
        $filePath = __DIR__ . '/../../public/uploads/reports/' . $file_sistem;

        if (file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file_asli) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            $_SESSION['error'] = "File fisik tidak ditemukan di server.";
            header("Location: " . BASE_URL . "/dashboard-admin");
            exit;
        }
    }

    public static function deleteReport($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_report = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $files = Report::getFilesByReportId($pdo, $id_report);
        foreach ($files as $f) {
            $filePath = __DIR__ . '/../../public/uploads/reports/' . $f->nama_file_sistem;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        $pdo->prepare("DELETE FROM report_files WHERE id_report = ?")->execute([$id_report]);
        $pdo->prepare("DELETE FROM reports_master WHERE id_report = ?")->execute([$id_report]);
        $_SESSION['success'] = "Laporan berhasil dihapus sepenuhnya oleh admin.";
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

            if ($fileData) {
                $id_user = $fileData->id_user;
                $nama_file = $fileData->nama_file_asli;
                $kategori = $fileData->kategori_laporan;
                $jenis_syarat = $fileData->jenis_syarat ?? 'Berkas Dokumen';
                $filePath = __DIR__ . '/../../public/uploads/reports/' . $fileData->nama_file_sistem;
                
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $del = $pdo->prepare("DELETE FROM report_files WHERE id_file = ?");
                $del->execute([$id_file]);
                
                $pesan_notif = "Berkas [$jenis_syarat] ($nama_file) pada laporan $kategori telah dihapus oleh Admin. Alasan: $alasan";
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (id_user, id_report, pesan, status) VALUES (?, ?, ?, 'unread')");
                $stmtNotif->execute([$id_user, $id_report, $pesan_notif]);
                $_SESSION['success'] = "Berkas berhasil dihapus dan notifikasi telah dikirim ke pegawai.";
            } else {
                $_SESSION['error'] = "Berkas tidak ditemukan.";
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
        $stmtChart = $pdo->query("
            SELECT w.nama_wilayah, COUNT(rm.id_report) as total_upload 
            FROM wilayah_kerja w 
            LEFT JOIN users u ON w.id_wilayah = u.id_wilayah 
            LEFT JOIN reports_master rm ON u.id_user = rm.id_user AND rm.status = 'selesai'
            GROUP BY w.id_wilayah, w.nama_wilayah
            ORDER BY total_upload DESC
        ");
        $chartData = $stmtChart->fetchAll(PDO::FETCH_ASSOC);

        $stmtActivity = $pdo->query("
            SELECT rm.kategori_laporan, rm.waktu_upload, u.nama_lengkap, w.nama_wilayah
            FROM reports_master rm
            JOIN users u ON rm.id_user = u.id_user
            LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah
            WHERE rm.status = 'selesai'
            ORDER BY rm.waktu_upload DESC
            LIMIT 10
        ");
        $recent_activities = $stmtActivity->fetchAll(PDO::FETCH_ASSOC);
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
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['role']) && strtolower($_SESSION['role']) == 'admin') {
            $jenis = trim($_POST['jenis_doc']);
            if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] == 0) {
                $fileName = $_FILES['doc_file']['name'];
                $fileTmp = $_FILES['doc_file']['tmp_name'];
                $fileSize = $_FILES['doc_file']['size'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $targetDir = __DIR__ . '/../../public/uploads/admin_docs/';
                
                if (!is_dir($targetDir)) { mkdir($targetDir, 0777, true); }
                
                $newSystemName = uniqid('DOC_', true) . '.' . $fileExt;
                if (move_uploaded_file($fileTmp, $targetDir . $newSystemName)) {
                    AdminDocument::create($pdo, $jenis, $fileName, $newSystemName, $fileSize);
                    $_SESSION['success'] = "Dokumen $jenis berhasil diunggah!";
                } else {
                    $_SESSION['error'] = "Gagal memindahkan file yang diunggah.";
                }
            } else {
                $_SESSION['error'] = "Pilih file dokumen terlebih dahulu!";
            }
            header("Location: " . BASE_URL . "/admin-documents?jenis=" . urlencode($jenis));
            exit;
        }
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

    public static function downloadAdminDocument() {
        $file_sistem = isset($_GET['file']) ? basename($_GET['file']) : '';
        $file_asli = isset($_GET['name']) ? $_GET['name'] : 'dokumen';
        $filePath = __DIR__ . '/../../public/uploads/admin_docs/' . $file_sistem;
        if (file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file_asli) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            $_SESSION['error'] = "File fisik tidak ditemukan di server.";
            header("Location: " . BASE_URL . "/home");
            exit;
        }
    }

    public static function manageUsers($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $stmt = $pdo->query("SELECT u.*, w.nama_wilayah FROM users u LEFT JOIN wilayah_kerja w ON u.id_wilayah = w.id_wilayah ORDER BY u.id_user DESC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../../views/admin/manage_users.php';
    }

    public static function editUser($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
        $id_user = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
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
            $password = trim($_POST['password']);

            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, id_wilayah = ?, role = ?, password = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $id_wilayah, $role, $hashedPassword, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, id_wilayah = ?, role = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $id_wilayah, $role, $id_user]);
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
        $id_user = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id_user == $_SESSION['id_user']) {
            $_SESSION['error'] = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
            header("Location: " . BASE_URL . "/admin-users");
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
        $stmt->execute([$id_user]);
        $_SESSION['success'] = "User berhasil dihapus dari sistem.";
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
}
?>