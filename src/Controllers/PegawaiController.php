<?php
// File: src/Controllers/PegawaiController.php
require_once __DIR__ . '/../Models/Report.php';

class PegawaiController {

    private static function checkRole() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pegawai') {
            header("Location: " . BASE_URL . "/login");
            exit;
        }
    }

    public static function home($pdo) {
        self::checkRole();
        require_once __DIR__ . '/../../views/dashboard/pegawai_home.php';
    }

    public static function inputMenu($pdo) {
        self::checkRole();
        require_once __DIR__ . '/../../views/dashboard/pegawai_input.php';
    }

    public static function history($pdo) {
        self::checkRole();
        
        // AUTO-HEAL UNTUK RIWAYAT PEGAWAI
        try {
            $pdo->exec("UPDATE reports_master SET sub_kategori = 'Dalam Kota' WHERE sub_kategori NOT IN ('Dalam Kota', 'Luar Kota')");
        } catch (Exception $e) {}

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : null;
        $subKategori = isset($_GET['sub']) ? trim($_GET['sub']) : null;
        $wilker = isset($_GET['wilker']) ? trim($_GET['wilker']) : null;
        $tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : null;
        $bulan = isset($_GET['bulan']) ? trim($_GET['bulan']) : null;
        $tanggal = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : null;
        $pegawai = isset($_GET['pegawai']) ? trim($_GET['pegawai']) : null;
        
        $groupedData = [];

        if ($kategori) {
            $stmt = $pdo->prepare("
                SELECT rm.*, u.nama_lengkap, wk.nama_wilayah 
                FROM reports_master rm 
                JOIN users u ON rm.id_user = u.id_user 
                LEFT JOIN wilayah_kerja wk ON u.id_wilayah = wk.id_wilayah
                WHERE rm.kategori_laporan = ? AND rm.status = 'selesai' 
                ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC
            ");
            $stmt->execute([$kategori]);
            $allReports = $stmt->fetchAll(PDO::FETCH_OBJ);

            $bulanIndo = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];

            foreach ($allReports as $row) {
                $sub = !empty($row->sub_kategori) ? $row->sub_kategori : 'Dalam Kota';
                $w_name = !empty($row->nama_wilayah) ? $row->nama_wilayah : 'Kantor Induk'; 
                
                $tgl_acuan = !empty($row->tanggal_pemeriksaan) ? $row->tanggal_pemeriksaan : date('Y-m-d', strtotime($row->waktu_upload));
                
                $timestamp = strtotime($tgl_acuan);
                $y = date('Y', $timestamp);
                $m = date('m', $timestamp);
                $m_name = $bulanIndo[$m];
                $d = date('d-m-Y', $timestamp);
                $p_name = $row->nama_lengkap;
                
                if (!$subKategori) {
                    $groupedData[$sub] = true;
                } elseif ($subKategori == $sub && !$wilker) {
                    $groupedData[$w_name] = true;
                } elseif ($subKategori == $sub && $wilker == $w_name && !$tahun) {
                    $groupedData[$y] = true;
                } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && !$bulan) {
                    $groupedData[$m_name] = true;
                } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && !$tanggal) {
                    $groupedData[$d] = true;
                } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && $tanggal == $d && !$pegawai) {
                    $groupedData[$p_name] = true;
                } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && $tanggal == $d && $pegawai == $p_name) {
                    $groupedData[] = $row;
                }
            }
            if (!$subKategori && !empty($groupedData)) { ksort($groupedData); }
        }

        require_once __DIR__ . '/../../views/dashboard/pegawai_history.php';
    }

    public static function searchReportsApi($pdo) {
        if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'pegawai') {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $sub = isset($_GET['sub']) ? trim($_GET['sub']) : '';
        $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

        if (empty($kategori) || empty($sub) || empty($keyword)) {
            echo json_encode([]);
            exit;
        }

        $searchParam = "%{$keyword}%";
        
        $stmt = $pdo->prepare("SELECT rm.id_report, rm.nama_kapal, rm.tanggal_pemeriksaan, rm.waktu_upload, u.nama_lengkap, u.id_user 
                               FROM reports_master rm 
                               JOIN users u ON rm.id_user = u.id_user 
                               WHERE rm.kategori_laporan = ? AND rm.sub_kategori = ? AND rm.status = 'selesai' 
                               AND (rm.nama_kapal LIKE ? OR u.nama_lengkap LIKE ? OR rm.tanggal_pemeriksaan LIKE ? OR rm.waktu_upload LIKE ?)
                               ORDER BY rm.tanggal_pemeriksaan DESC, rm.waktu_upload DESC 
                               LIMIT 30"); 
                               
        $stmt->execute([$kategori, $sub, $searchParam, $searchParam, $searchParam, $searchParam]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $current_user_id = $_SESSION['id_user'] ?? 0;
        foreach($results as &$row) {
            $row['is_mine'] = ($row['id_user'] == $current_user_id);
        }

        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }

    public static function kirimNotifikasiUploadTelegram($pdo, $id_report) {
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
            $nama_kapal   = !empty($data->nama_kapal) ? "\n🚢 *Kapal:* " . $data->nama_kapal : "";

            $pesan = "🔔 *LAPORAN PEMERIKSAAN BARU!* 🔔\n\n" .
                     "👤 *Pegawai:* " . $nama_pegawai . "\n" .
                     "📂 *Kategori:* " . $kategori . "\n" .
                     "📍 *Jenis/Sub:* " . $sub_kategori . "\n" .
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