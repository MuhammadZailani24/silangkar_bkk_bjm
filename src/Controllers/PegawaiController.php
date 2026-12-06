<?php
// File: src/Controllers/PegawaiController.php
require_once __DIR__ . '/../Models/Report.php';
require_once __DIR__ . '/../Models/AdminDocument.php';
require_once __DIR__ . '/../Helpers/UploadHelper.php';

class PegawaiController {

    private static function checkRole() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
    }

    public static function home($pdo) {
        self::checkRole();
        $isDraftPage = false;
        $draftKeyword = '';
        $draftData = Report::getDraftPageByWilayah($pdo, (int)($_SESSION['id_wilayah'] ?? 0), '', 1, 3);
        require_once __DIR__ . '/../../views/dashboard/pegawai_home.php';
    }

    public static function drafts($pdo) {
        self::checkRole();
        $isDraftPage = true;
        $rawKeyword = $_GET['q'] ?? '';
        $rawPage = $_GET['page'] ?? '1';
        if (!is_string($rawKeyword) || !is_string($rawPage)) {
            http_response_code(400); exit('Parameter pencarian draft tidak valid.');
        }
        $draftKeyword = mb_substr(trim($rawKeyword), 0, 120, 'UTF-8');
        $page = filter_var($rawPage, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1;
        $draftData = Report::getDraftPageByWilayah($pdo, (int)($_SESSION['id_wilayah'] ?? 0), $draftKeyword, $page, 12);
        require_once __DIR__ . '/../../views/dashboard/pegawai_home.php';
    }

    public static function inputMenu($pdo) {
        self::checkRole();
        require_once __DIR__ . '/../../views/dashboard/pegawai_input.php';
    }

    public static function history($pdo) {
        self::checkRole();

        // AUTO-HEAL UNTUK RIWAYAT PEGAWAI
        // GENDEC & OMKABA tidak punya sub kategori, nilainya harus selalu 'Tidak Ada'.
        // Kategori lain yang nilainya tidak valid dinormalkan menjadi 'Dalam Kota'.
        try {
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Tidak Ada' WHERE kategori_laporan IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori <> 'Tidak Ada')");
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Dalam Kota' WHERE kategori_laporan NOT IN ('GENDEC', 'OMKABA') AND (sub_kategori IS NULL OR sub_kategori NOT IN ('Dalam Kota', 'Luar Kota'))");
        } catch (Exception $e) {}

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : null;

        // View pegawai_history.php memproses $reports sendiri (pengelompokan sub > wilker > tahun > bulan > tanggal > pegawai).
        // Controller hanya wajib menyediakan data mentahnya.
        $reports = [];

        if ($kategori) {
            $stmt = $pdo->prepare("
                SELECT rm.*, u.nama_lengkap, wk.nama_wilayah 
                FROM reports_master rm 
                JOIN users u ON rm.id_user = u.id_user 
                LEFT JOIN wilayah_kerja wk ON COALESCE(rm.id_wilayah, u.id_wilayah) = wk.id_wilayah
                WHERE rm.kategori_laporan = ? AND rm.status = 'selesai' 
                ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC
            ");
            $stmt->execute([$kategori]);
            $reports = Report::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_OBJ));
        }

        require_once __DIR__ . '/../../views/dashboard/pegawai_history.php';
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

        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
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
            Report::ensureContributorsColumn($pdo);
            $searchParam = "%{$keyword}%";

            $subSql = $isGendec ? "" : " AND rm.sub_kategori = ? ";
            $stmt = $pdo->prepare("SELECT rm.id_report, rm.nama_kapal, rm.tanggal_pemeriksaan, rm.waktu_upload, rm.petugas_pembantu, rm.id_wilayah, rm.status, u.nama_lengkap, u.id_user
                                   FROM reports_master rm 
                                   JOIN users u ON rm.id_user = u.id_user 
                                   WHERE rm.kategori_laporan = ? " . $subSql . " AND rm.status = 'selesai' 
                                   AND (rm.nama_kapal LIKE ? OR u.nama_lengkap LIKE ? OR rm.tanggal_pemeriksaan LIKE ? OR rm.waktu_upload LIKE ? OR rm.petugas_pembantu LIKE ?)
                                   ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC 
                                   LIMIT 30"); 

            $params = [$kategori];
            if (!$isGendec) { $params[] = $sub; }
            array_push($params, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
            $stmt->execute($params);
            $results = Report::attachContributorsInfo($pdo, $stmt->fetchAll(PDO::FETCH_ASSOC));

            $current_user_id = $_SESSION['id_user'] ?? 0;
            foreach ($results as &$row) {
                $row['is_mine'] = Report::canEdit($pdo, (object)$row);
            }
            unset($row);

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

    public static function jadwalPosPelayanan($pdo) {
        self::checkRole();

        $jadwalList = [];
        try {
            $jadwalList = AdminDocument::getByJenis($pdo, 'Jadwal Pos Pelayanan');
        } catch (Exception $e) {
            $jadwalList = [];
        }

        require_once __DIR__ . '/../../views/dashboard/pegawai_jadwal.php';
    }

    public static function downloadJadwal($pdo) {
        self::checkRole();

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            header("Location: " . BASE_URL . "/pegawai-jadwal");
            exit;
        }

        $doc = null;
        if (method_exists('AdminDocument', 'getById')) {
            $doc = AdminDocument::getById($pdo, $id);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admin_documents WHERE id_doc = ? LIMIT 1");
            $stmt->execute([$id]);
            $doc = $stmt->fetch(PDO::FETCH_OBJ);
        }

        if (!$doc || ($doc->jenis_doc ?? '') !== 'Jadwal Pos Pelayanan') {
            header("Location: " . BASE_URL . "/pegawai-jadwal");
            exit;
        }

        UploadHelper::serve(__DIR__ . '/../../public/uploads/admin_docs/', $doc->nama_file_sistem, $doc->nama_file_asli);
    }

    public static function kirimNotifikasiUploadTelegram($pdo, $id_report) {
        return Report::kirimNotifikasiTelegram($pdo, $id_report);
    }
}
?>