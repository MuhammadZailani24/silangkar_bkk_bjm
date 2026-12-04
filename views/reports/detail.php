<?php
// File: views/reports/detail.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** @var object $report */
/** @var array $files */

// Cek apakah laporan ini milik user yang sedang login atau ikut dibantu oleh user yang sedang login
$current_user_id = $_SESSION['id_user'] ?? 0;
$current_user_name = trim((string)($_SESSION['nama_lengkap'] ?? ''));

$isMine = (isset($report->id_user) && (int)$report->id_user === (int)$current_user_id);
if (!$isMine && $current_user_name !== '') {
    $pembantuRaw = trim((string)($report->petugas_pembantu ?? ''));
    if ($pembantuRaw !== '') {
        foreach (explode(',', $pembantuRaw) as $p) {
            if (strcasecmp(trim($p), $current_user_name) === 0) {
                $isMine = true;
                break;
            }
        }
    }
}
if (!$isMine && $current_user_name !== '') {
    $daftarRaw = trim((string)($report->daftar_petugas ?? ''));
    if ($daftarRaw !== '') {
        foreach (explode(',', $daftarRaw) as $p) {
            if (strcasecmp(trim($p), $current_user_name) === 0) {
                $isMine = true;
                break;
            }
        }
    }
}

$pembuatAwal = $report->nama_pembuat_awal ?? ($report->nama_lengkap ?? '-');
$petugasPembantu = trim((string)($report->petugas_pembantu ?? ''));

// ==============================================================
// LOGIKA MEMBANGUN URL KEMBALI KE FOLDER PEGAWAI YANG TEPAT
// ==============================================================
$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Gunakan tanggal pemeriksaan sebagai acuan (atau fallback ke waktu upload)
$tgl_acuan = !empty($report->tanggal_pemeriksaan) ? $report->tanggal_pemeriksaan : date('Y-m-d', strtotime($report->waktu_upload));
$timestamp = strtotime($tgl_acuan);

$y = date('Y', $timestamp);
$m = date('m', $timestamp);
$m_name = $bulanIndo[$m] ?? 'Januari';
$d = date('d-m-Y', $timestamp);

$sub_kat = !empty($report->sub_kategori) ? $report->sub_kategori : 'Lainnya';
$p_name = $report->nama_lengkap ?? '-';
$kategori = $report->kategori_laporan ?? 'COP';
$wilker = !empty($report->nama_wilayah) ? $report->nama_wilayah : 'Kantor Induk';

// Susun URL-nya sesuai parameter di Controller yang baru
$backToFolderUrl = BASE_URL . "/pegawai-history?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kat) . "&wilker=" . urlencode($wilker) . "&tahun=" . $y . "&bulan=" . urlencode($m_name) . "&tanggal=" . urlencode($d) . "&pegawai=" . urlencode($p_name);
// ==============================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan & Berkas - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        /* ================================================= */
        /* TOKEN WARNA (palet hijau asli, tidak diganti)     */
        /* ================================================= */
        :root {
            --g-900: #064e3b;
            --g-800: #065f46;
            --g-700: #047857;
            --g-600: #059669;
            --g-500: #10b981;
            --g-400: #34d399;
            --g-200: #a7f3d0;
            --g-100: #d1fae5;
            --g-50:  #ecfdf5;
            --line: rgba(6, 95, 70, 0.10);
            --shadow-card: 0 1px 2px rgba(6, 78, 59, 0.05), 0 14px 34px -14px rgba(6, 78, 59, 0.16);
            --shadow-card-hover: 0 2px 4px rgba(6, 78, 59, 0.05), 0 22px 44px -16px rgba(6, 78, 59, 0.24);
        }

        * { box-sizing: border-box; }

        body {
            background-color: #f4f9f6;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.14), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.07), transparent 60%);
            background-attachment: fixed;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        :focus-visible { outline: 2px solid var(--g-400); outline-offset: 2px; }

        /* Overlay untuk Sidebar di Mobile */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(6, 78, 59, 0.55); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* ================================================= */
        /* SIDEBAR                                           */
        /* ================================================= */
        .sidebar {
            width: 280px;
            background:
                radial-gradient(260px 220px at 0% 0%, rgba(52, 211, 153, 0.20), transparent 70%),
                linear-gradient(180deg, #065f46 0%, #064e3b 100%);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s ease;
            position: relative;
            overflow-y: auto;
            z-index: 100;
            border-radius: 0 28px 28px 0;
            box-shadow: 10px 0 40px -14px rgba(6, 78, 59, 0.45);
        }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 10px; }
        .sidebar.collapsed { width: 78px; }

        .sidebar-header {
            padding: 0px 15px 15px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
        }

        .sidebar-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0px;
            width: 100%;
            margin-top: 0px;
        }

        .sidebar-brand img {
            width: 200px;
            height: 200px;
            object-fit: contain;
            filter: drop-shadow(0 8px 16px rgba(0, 0, 0, 0.28));
            margin-top: -25px;
            margin-bottom: -35px;
            transition: all 0.3s ease;
        }

        .sidebar-brand h2 {
            font-size: 14px;
            font-weight: 700;
            line-height: 1.45;
            margin: 0;
            color: var(--g-50);
            letter-spacing: 0.2px;
            z-index: 2;
        }

        .sidebar-brand h3 {
            font-size: 11px;
            font-weight: 500;
            line-height: 1.45;
            margin: 4px 0 0 0;
            padding: 0 8px;
            color: var(--g-200);
            letter-spacing: 0.2px;
            z-index: 2;
        }

        .sidebar.collapsed .sidebar-brand h2,
        .sidebar.collapsed .sidebar-brand h3,
        .sidebar.collapsed .sidebar-profile,
        .sidebar.collapsed .nav-text,
        .sidebar.collapsed .clock-box,
        .sidebar.collapsed .footer-btns { display: none; }

        .sidebar.collapsed .sidebar-brand img {
            width: 38px;
            height: 38px;
            margin-top: 18px;
            margin-bottom: 0px;
        }

        .toggle-btn {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: white;
            width: 34px;
            height: 34px;
            padding: 0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            z-index: 10;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, transform 0.2s;
        }
        .toggle-btn:hover { background: var(--g-500); transform: scale(1.06); }

        .sidebar-profile {
            margin: 16px 16px 4px 16px;
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 16px;
            text-align: left;
        }
        .sidebar-profile p { margin: 0; font-size: 12px; color: var(--g-200); font-weight: 500; }
        .sidebar-profile h4 { margin: 4px 0 0 0; font-size: 15px; font-weight: 700; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sidebar-menu { padding: 14px 0; flex: 1; overflow-y: auto; }
        .sidebar-menu a {
            position: relative;
            display: flex;
            align-items: center;
            margin: 4px 14px;
            padding: 8px 12px;
            border-radius: 14px;
            color: var(--g-100);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            transition: background 0.2s, color 0.2s, transform 0.2s, box-shadow 0.2s;
        }
        .sidebar-menu a:hover { background: rgba(255, 255, 255, 0.09); color: white; transform: translateX(3px); }
        .sidebar-menu a.active {
            background: var(--g-700);
            color: white;
            box-shadow: 0 10px 22px -10px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255, 255, 255, 0.10);
        }
        .sidebar-menu a.active::before {
            content: '';
            position: absolute;
            left: -14px;
            top: 50%;
            width: 5px;
            height: 22px;
            transform: translateY(-50%);
            border-radius: 0 6px 6px 0;
            background: var(--g-400);
        }
        .sidebar-menu span.nav-icon {
            font-size: 17px;
            margin-right: 12px;
            width: 36px;
            height: 36px;
            min-width: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.08);
            transition: background 0.2s;
        }
        .sidebar-menu a.active span.nav-icon { background: rgba(255, 255, 255, 0.16); }

        .sidebar.collapsed .sidebar-menu a { justify-content: center; margin: 4px 14px; padding: 8px 0; }
        .sidebar.collapsed .sidebar-menu a:hover { transform: none; }
        .sidebar.collapsed .sidebar-menu span.nav-icon { margin-right: 0; }

        .sidebar-footer { padding: 16px; border-top: 1px solid rgba(255, 255, 255, 0.08); background: rgba(0, 0, 0, 0.18); }
        .clock-box {
            font-size: 12px;
            line-height: 1.5;
            color: var(--g-200);
            margin-bottom: 12px;
            padding: 10px 12px;
            font-weight: 600;
            text-align: center;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            font-variant-numeric: tabular-nums;
        }
        .btn-action {
            display: block;
            text-align: center;
            padding: 10px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            margin-bottom: 8px;
            white-space: nowrap;
            transition: background 0.2s, transform 0.2s, filter 0.2s;
        }
        .btn-action:hover { transform: translateY(-1px); }
        .btn-profile { background: var(--g-700); color: white; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.10); }
        .btn-profile:hover { background: var(--g-600); }
        .btn-logout { background: #b91c1c; color: white; margin-bottom: 0; }
        .btn-logout:hover { filter: brightness(1.12); }

        /* ================================================= */
        /* AREA UTAMA                                        */
        /* ================================================= */
        .main-content { flex: 1; min-width: 0; padding: 28px 32px; background: transparent; overflow-y: auto; box-sizing: border-box; }

        .top-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 26px;
            flex-wrap: wrap;
            gap: 15px;
            padding: 14px 18px;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--line);
            border-radius: 20px;
            box-shadow: var(--shadow-card);
        }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: var(--g-700); color: white; border: none; padding: 9px 14px; border-radius: 12px; cursor: pointer; font-size: 14px; font-weight: 700; font-family: inherit; }


        .btn-dark-mode {
            background: linear-gradient(135deg, var(--g-700), var(--g-600));
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 999px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 8px 18px -8px rgba(4, 120, 87, 0.65);
            transition: background 0.3s, transform 0.2s, box-shadow 0.2s;
        }
        .btn-dark-mode:hover {
            background: linear-gradient(135deg, var(--g-600), var(--g-500));
            transform: translateY(-2px);
            box-shadow: 0 12px 22px -8px rgba(4, 120, 87, 0.7);
        }

        .top-header h1 { color: var(--g-900); margin: 0 0 4px 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; line-height: 1.5; }

        /* Notifikasi sesi */
        .alert-success, .alert-error { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }

        .readonly-banner {
            background: #fef3c7;
            border: 1px solid rgba(245, 158, 11, 0.28);
            border-left: 5px solid #f59e0b;
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 22px;
            color: #92400e;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Kartu */
        .card {
            background: white;
            padding: 26px 28px;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            box-shadow: var(--shadow-card);
            margin-bottom: 26px;
            transition: box-shadow 0.3s ease;
        }
        .card:hover { box-shadow: var(--shadow-card-hover); }
        .card h3 { color: var(--g-900); margin-top: 0; margin-bottom: 16px; font-size: 17px; font-weight: 800; letter-spacing: -0.01em; border-bottom: 1px solid var(--line); padding-bottom: 14px; }

        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; font-size: 14px; color: #334155; }
        .info-grid p { margin: 0 0 10px 0; padding: 12px 16px; background: var(--g-50); border: 1px solid var(--line); border-radius: 14px; line-height: 1.5; }
        .info-grid p:last-child { margin-bottom: 0; }
        .info-grid strong { color: var(--g-800); }

        /* Tabel berkas */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 14px; }

        .table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 10px; min-width: 600px; }
        .table th, .table td { padding: 14px 18px; border-bottom: 1px solid rgba(6, 95, 70, 0.07); font-size: 14px; text-align: left; }
        .table tbody tr:last-child td { border-bottom: none; }
        .table th { background: var(--g-50); color: var(--g-800); font-weight: 700; font-size: 13px; letter-spacing: 0.01em; border-bottom: none; white-space: nowrap; }
        .table th:first-child { border-radius: 12px 0 0 12px; }
        .table th:last-child { border-radius: 0 12px 12px 0; }
        .table td { color: #334155; }
        .table tbody tr { transition: background-color 0.2s ease; }
        .table tbody tr:hover { background: rgba(16, 185, 129, 0.07); }

        /* Tombol */
        .action-group { display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; }

        .btn {
            padding: 8px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            font-family: inherit;
            display: inline-block;
            cursor: pointer;
            border: none;
            white-space: nowrap;
            transition: transform 0.2s, filter 0.2s;
        }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.06); }
        .btn-view { background: #0d9488; color: white; box-shadow: 0 8px 16px -10px rgba(13, 148, 136, 0.9); }
        .btn-download { background: #2563eb; color: white; box-shadow: 0 8px 16px -10px rgba(37, 99, 235, 0.9); }
        .btn-delete-file { background: #dc2626; color: white; box-shadow: 0 8px 16px -10px rgba(220, 38, 38, 0.9); }

        /* Form tambah file */
        .form-upload-box { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-top: 16px; }
        .form-control {
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            flex: 1;
            min-width: 200px;
            background: #f8fafc;
            color: #334155;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }
        .form-control:hover { border-color: #94a3b8; }
        .form-control:focus { background: #ffffff; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18); }
        .form-control::file-selector-button {
            background: var(--g-100);
            color: var(--g-800);
            border: none;
            padding: 7px 14px;
            border-radius: 10px;
            font-weight: 700;
            font-family: inherit;
            font-size: 13px;
            margin-right: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .form-control::file-selector-button:hover { background: var(--g-200); }
        .btn-upload {
            background: linear-gradient(135deg, #047857, #059669);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-family: inherit;
            font-size: 13px;
            box-shadow: 0 12px 22px -12px rgba(4, 120, 87, 0.9);
        }

        /* Tombol bawah */
        .bottom-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 22px; flex-wrap: wrap; gap: 15px; }
        .bottom-actions-left { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }

        .btn-danger-all {
            background: #dc2626;
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
            box-shadow: 0 12px 22px -12px rgba(220, 38, 38, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-danger-all:hover { transform: translateY(-2px); filter: brightness(1.08); }

        .btn-back-folder {
            background: linear-gradient(135deg, #065f46, #047857);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 14px 26px -14px rgba(6, 95, 70, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-back-folder:hover { transform: translateY(-2px); filter: brightness(1.1); }

        .back-link { color: #64748b; text-decoration: none; font-weight: 700; font-size: 13px; display: inline-block; padding: 12px 16px; border-radius: 12px; transition: background 0.2s, color 0.2s; }
        .back-link:hover { color: #334155; background: rgba(100, 116, 139, 0.12); }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; width: auto; height: auto; padding: 7px 12px; border-color: transparent; }
            .sidebar .toggle-btn::after { content: ' Tutup'; font-weight: 700; font-family: inherit; }

            .main-content { padding: 14px; }

            .top-header-flex { flex-direction: column; align-items: stretch; gap: 14px; padding: 14px; border-radius: 18px; }
            .top-header-left { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header h1 { font-size: 19px; margin-top: 2px; }
            .top-header p { font-size: 13px; }

            .btn-dark-mode { width: 100%; justify-content: center; }
            .card { padding: 20px 16px; border-radius: 20px; }

            .form-upload-box { flex-direction: column; align-items: stretch; }
            .btn-upload { width: 100%; }

            .bottom-actions { flex-direction: column; align-items: stretch; }
            .bottom-actions-left { flex-direction: column; align-items: stretch; width: 100%; }
            .btn-back-folder, .back-link, .btn-danger-all { width: 100%; text-align: center; justify-content: center; margin: 0; padding: 12px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }

        /* ================================================= */
        /* CSS MODE GELAP (DARK MODE)                        */
        /* ================================================= */
        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-header-flex { background: rgba(30, 41, 59, 0.75); border-color: #334155; box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6); }
        body.dark-mode .top-header h1 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #cbd5e1 !important; }
        body.dark-mode .card {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            border-top-color: #10b981;
            color: #f1f5f9 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6) !important;
        }
        body.dark-mode .card h3 { color: #34d399 !important; border-bottom-color: rgba(255, 255, 255, 0.1) !important; }
        body.dark-mode .info-grid { color: #cbd5e1 !important; }
        body.dark-mode .info-grid p { background: rgba(255, 255, 255, 0.04); border-color: #334155; }
        body.dark-mode .info-grid strong { color: #34d399; }
        body.dark-mode .table th { background: #334155 !important; color: #f1f5f9 !important; border-bottom-color: rgba(255, 255, 255, 0.1) !important; }
        body.dark-mode .table td { border-bottom-color: rgba(255, 255, 255, 0.08) !important; color: #cbd5e1 !important; }
        body.dark-mode .table tr:hover { background: #172033 !important; }
        body.dark-mode .readonly-banner { background: #78350f !important; color: #fde68a !important; border-color: rgba(217, 119, 6, 0.4); border-left-color: #d97706 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode .btn-download { background: #3b82f6 !important; color: white !important; }
        body.dark-mode .form-control { background: #334155 !important; color: white !important; border-color: #475569 !important; }
        body.dark-mode .form-control:focus { border-color: #34d399 !important; box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18); }
        body.dark-mode .form-control::file-selector-button { background: #064e3b; color: #a7f3d0; }
        body.dark-mode .back-link { color: #94a3b8; }
        body.dark-mode .back-link:hover { color: #e2e8f0; background: rgba(148, 163, 184, 0.14); }
        body.dark-mode .alert-success { background: rgba(16, 185, 129, 0.16); color: #a7f3d0; }
        body.dark-mode .alert-error { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="sidebar" id="sidebar">
        <div>
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <img src="<?= BASE_URL ?>/assets/img/logo_bkkside2.webp" alt="Logo">
                    <h2>SILANGKAR</h2>
                    <h3>Sistem Informasi Pemeriksaan Alat Angkut Dan Dokumen Karantina</h3>
                </div>
                <button class="toggle-btn" id="desktop-toggle-btn" onclick="toggleSidebar()">☰</button>
            </div>
            
            <div class="sidebar-profile">
                <p>Login sebagai (Pegawai):</p>
                <h4><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></h4>
                <p style="font-size: 11px; margin-top: 3px; color: #a7f3d0;"><?= htmlspecialchars($_SESSION['nama_wilayah'] ?? '-') ?></p>
            </div>

            <div class="sidebar-menu">
                <a href="<?= BASE_URL ?>/dashboard-pegawai">
                    <span class="nav-icon">🏠</span>
                    <span class="nav-text">Beranda Pegawai</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-input">
                    <span class="nav-icon">📤</span>
                    <span class="nav-text">Input Laporan</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history" class="active">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Riwayat Upload</span>
                </a>
            </div>
        </div>

        <div class="sidebar-footer">
            <div id="realtime-clock" class="clock-box">Memuat Waktu...</div>
            <div class="footer-btns">
                <a href="<?= BASE_URL ?>/profile" class="btn-action btn-profile">Atur Profil</a>
                <a href="<?= BASE_URL ?>/logout" class="btn-action btn-logout">Logout</a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Detail Laporan: <?= htmlspecialchars($report->kategori_laporan ?? '-') ?></h1>
                    <p>Kelola, tinjau, atau unggah ulang berkas dokumen laporan Anda di sini.</p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if(!$isMine): ?>
            <div class="readonly-banner">
                🔒 <strong>Mode Hanya Lihat (Read-Only):</strong> Laporan ini diunggah oleh <strong><?= htmlspecialchars($pembuatAwal) ?></strong>. Anda dapat melihat dan meninjau berkas, namun Anda tidak memiliki hak akses untuk menghapus, mengunggah, atau mengubah laporan ini.
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Informasi Laporan -->
        <div class="card">
            <h3>Informasi Permohonan</h3>
            <div class="info-grid">
                <div>
                    <p><strong>Wilayah Kerja:</strong> <?= htmlspecialchars($report->nama_wilayah ?? '-') ?></p>
                    <p><strong>Pegawai Pengunggah:</strong> <?= htmlspecialchars($pembuatAwal) ?></p>
                    <?php if($petugasPembantu !== ''): ?>
                        <p><strong>Dibantu oleh:</strong> <?= htmlspecialchars($petugasPembantu) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <p><strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($report->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($report->jam_pemeriksaan ?? '-') ?>)</p>
                    <p><strong>Waktu Upload Sistem:</strong> <?= method_exists('ReportController', 'formatIndoDateTime') ? ReportController::formatIndoDateTime($report->waktu_upload) : htmlspecialchars($report->waktu_upload) ?></p>
                </div>
            </div>
        </div>

        <!-- Daftar Berkas Dokumen yang Diunggah -->
        <div class="card">
            <h3>Daftar Berkas Dokumen yang Diunggah</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Jenis Syarat</th>
                            <th>Nama File Asli</th>
                            <th>Ukuran</th>
                            <th style="width: 280px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($files)): ?>
                            <?php foreach($files as $f): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($f->jenis_syarat ?? '-') ?></strong></td>
                                <td><?= htmlspecialchars($f->nama_file_asli ?? '-') ?></td>
                                <td><?= isset($f->ukuran_file) ? number_format($f->ukuran_file / 1024, 2) . ' KB' : '-' ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" target="_blank" class="btn btn-view">Lihat Berkas</a>
                                        
                                        <?php if ($isMine): ?>
                                            <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" download="<?= htmlspecialchars($f->nama_file_asli) ?>" class="btn btn-download">Download</a>
                                            <a href="<?= BASE_URL ?>/delete-file-pegawai?id_file=<?= $f->id_file ?>&id_report=<?= $report->id_report ?>" class="btn btn-delete-file" onclick="return confirm('Yakin ingin menghapus berkas ini?')">Hapus</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b;">Belum ada berkas dokumen yang diunggah.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tambah / Ganti Berkas Dokumen -->
        <?php if ($isMine): ?>
        <div class="card">
            <h3>Tambah / Ganti Berkas Dokumen</h3>
            <form action="<?= BASE_URL ?>/add-file-pegawai" method="POST" enctype="multipart/form-data" class="form-upload-box">
                <input type="hidden" name="id_report" value="<?= $report->id_report ?>">
                
                <select name="jenis_syarat" class="form-control" required>
                    <option value="">-- Pilih Jenis Syarat --</option>
                    <?php if (($report->kategori_laporan ?? '') === 'GENDEC'): ?>
                    <option value="Laporan GENDEC">Laporan GENDEC</option>
                    <option value="Cargo Manifest">Cargo Manifest</option>
                    <option value="Manifest Penumpang">Manifest Penumpang</option>
                    <?php endif; ?>
                    <option value="Permohonan Agen">Permohonan Agen</option>
                    <option value="Surat Tugas">Surat Tugas</option>
                    <option value="Berita Acara Pemeriksaan">Berita Acara Pemeriksaan</option>
                    <option value="Dokumentasi Kegiatan">Dokumentasi Kegiatan</option>
                    <option value="Hasil Pemeriksaan">Hasil Pemeriksaan</option>
                    <option value="COP">COP</option>
                    <option value="Berkas PRL">Berkas PRL</option>
                    <option value="Berkas RPL">Berkas RPL</option>
                    <option value="Sertifikat">Sertifikat</option>
                </select>

                <input type="file" name="new_file" class="form-control" required>
                
                <button type="submit" class="btn btn-upload">Unggah File</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- KELOMPOK TOMBOL NAVIGASI BAWAH -->
        <div class="bottom-actions">
            <div class="bottom-actions-left">
                <a href="<?= $backToFolderUrl ?>" class="btn-back-folder">
                    &larr; Kembali ke Folder <?= htmlspecialchars($pembuatAwal) ?>
                </a>
                
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode($report->kategori_laporan) ?>" class="back-link">
                    Kembali ke Menu Awal Kategori
                </a>
            </div>
            
            <?php if ($isMine): ?>
                <a href="<?= BASE_URL ?>/delete-report-pegawai?id=<?= $report->id_report ?>" class="btn-danger-all" onclick="return confirm('Apakah Anda yakin ingin menghapus seluruh laporan ini?')">
                    🗑️ Hapus Seluruh Laporan Ini
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleBtn = document.getElementById('desktop-toggle-btn');
            
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('show');
                if (sidebar.classList.contains('mobile-open')) {
                    toggleBtn.innerHTML = '';
                } else {
                    toggleBtn.innerHTML = '☰';
                }
            } else {
                sidebar.classList.toggle('collapsed');
                toggleBtn.innerHTML = '☰';
            }
        }

        function updateClock() {
            const now = new Date();
            const options = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            let timeString = now.toLocaleDateString('id-ID', options).replace(/\./g, ':');
            document.getElementById('realtime-clock').innerText = timeString + ' WITA';
        }
        setInterval(updateClock, 1000);
        updateClock();

        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('admin_theme', isDark ? 'dark' : 'light');
            updateDarkModeButton(isDark);
        }

        function updateDarkModeButton(isDark) {
            const btn = document.getElementById('darkModeBtn');
            if (btn) btn.innerHTML = isDark ? '☀️ Mode Terang' : '🌙 Mode Gelap';
        }

        if (localStorage.getItem('admin_theme') === 'dark') {
            document.body.classList.add('dark-mode');
            window.addEventListener('DOMContentLoaded', () => updateDarkModeButton(true));
        }
    </script>
</body>
</html>