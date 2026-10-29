<?php
// File: views/admin/detail_report.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** @var object $report */
/** @var array $files */

$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$tgl_acuan = !empty($report->tanggal_pemeriksaan) ? $report->tanggal_pemeriksaan : date('Y-m-d', strtotime($report->waktu_upload));
$timestamp = strtotime($tgl_acuan);

$y = date('Y', $timestamp);
$m = date('m', $timestamp);
$m_name = $bulanIndo[$m] ?? 'Januari';
$d = date('d-m-Y', $timestamp);

$sub_kat = !empty($report->sub_kategori) ? $report->sub_kategori : 'Lainnya';
$p_name = $report->nama_lengkap ?? '-';
$kategori = $report->kategori_laporan ?? 'COP';

$adminFolderUrl = BASE_URL . "/admin-category?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kat) . "&tahun=" . $y . "&bulan=" . urlencode($m_name) . "&tanggal=" . urlencode($d) . "&pegawai=" . urlencode($p_name);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan Admin - SILANGKAR</title>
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
            min-height: 100vh;
            overflow-x: hidden;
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
            position: sticky;
            top: 0;
            height: 100vh;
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

        .sidebar.collapsed .sidebar-brand h2,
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
        .main-content { flex: 1; min-width: 0; padding: 28px 32px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }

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

        /* Kartu utama (header halaman ada di dalam kartu) */
        .card {
            background: white;
            padding: 28px 32px 30px 32px;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            box-shadow: var(--shadow-card);
            margin-bottom: 26px;
            transition: all 0.4s ease;
        }

        .top-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--line);
            flex-wrap: wrap;
            gap: 15px;
        }

        .top-header-left h2 { color: var(--g-900); margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }

        .info-box {
            background: #f0fdfa;
            border: 1px solid rgba(13, 148, 136, 0.18);
            border-left: 5px solid #0d9488;
            padding: 18px 22px;
            border-radius: 16px;
            margin-bottom: 22px;
            font-size: 14px;
            color: #334155;
            line-height: 1.95;
        }
        .info-box strong { color: var(--g-900); font-weight: 700; }

        /* Notifikasi sesi (inline style di HTML, dirapikan lewat selector atribut) */
        div[style*="background: #d1fae5"],
        div[style*="background: #fee2e2"] {
            padding: 14px 18px !important;
            border-radius: 14px !important;
            margin-bottom: 18px !important;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
        }
        div[style*="background: #d1fae5"] { border-left: 5px solid #10b981; }
        div[style*="background: #fee2e2"] { border-left: 5px solid #ef4444; }

        .card h3[style] { margin-bottom: 6px; font-weight: 800; letter-spacing: -0.01em; }

        /* Tabel berkas */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 14px; }

        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 10px; min-width: 650px; }
        th, td { padding: 14px 18px; text-align: left; border-bottom: 1px solid rgba(6, 95, 70, 0.07); font-size: 14px; }
        tbody tr:last-child td { border-bottom: none; }
        th {
            background: var(--g-50);
            color: var(--g-800);
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.01em;
            border-bottom: none;
            white-space: nowrap;
        }
        th:first-child { border-radius: 12px 0 0 12px; }
        th:last-child { border-radius: 0 12px 12px 0; }
        td { color: #334155; }
        tbody tr { transition: background-color 0.2s ease; }
        tbody tr:hover { background-color: rgba(16, 185, 129, 0.07); }

        /* Tombol */
        .action-group { display: flex; gap: 6px; align-items: center; flex-wrap: nowrap; }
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
            transition: transform 0.2s, filter 0.2s, box-shadow 0.2s;
        }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.06); }
        .btn-view { background: #0284c7; color: white; box-shadow: 0 8px 16px -10px rgba(2, 132, 199, 0.9); }
        .btn-download { background: #10b981; color: white; box-shadow: 0 8px 16px -10px rgba(16, 185, 129, 0.9); }
        .btn-delete { background: #dc2626; color: white; box-shadow: 0 8px 16px -10px rgba(220, 38, 38, 0.9); }

        .nav-back-group { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line); }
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
        .back-link { color: #64748b; text-decoration: none; font-weight: 700; font-size: 13px; padding: 12px 16px; border-radius: 12px; transition: background 0.2s, color 0.2s; }
        .back-link:hover { background: rgba(100, 116, 139, 0.12); color: #334155; }

        /* Modal hapus */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(6, 78, 59, 0.55);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
            padding: 15px;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 26px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 40px 80px -30px rgba(0, 0, 0, 0.55);
            border-top: 4px solid #dc2626;
            max-height: 92vh;
            overflow-y: auto;
        }
        .modal-content h3 { margin: 0 0 10px 0; color: var(--g-900); font-size: 19px; font-weight: 800; letter-spacing: -0.01em; }
        .modal-content p { line-height: 1.6; }
        .modal-content textarea {
            width: 100%;
            height: 100px;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            margin: 10px 0;
            font-family: inherit;
            font-size: 14px;
            background: #f8fafc;
            resize: vertical;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        .modal-content textarea:focus { background: #ffffff; border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15); }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        .btn-secondary { background: #e2e8f0; color: #334155; box-shadow: none; }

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
            .card { padding: 20px 16px; border-radius: 20px; }

            .top-flex { flex-direction: column; align-items: stretch; gap: 14px; }
            .top-header-left { justify-content: space-between; align-items: center; }
            .top-header-left h2 { font-size: 19px; }

            .btn-dark-mode { width: 100%; justify-content: center; }
            .nav-back-group { flex-direction: column; align-items: stretch; }
            .btn-back-folder, .back-link { width: 100%; text-align: center; justify-content: center; }
            .modal-content { padding: 22px 18px; border-radius: 22px; }
            .modal-actions { flex-direction: column-reverse; }
            .modal-actions .btn { width: 100%; text-align: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }

        /* DARK MODE STYLES */
        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .card {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            border-top-color: #10b981;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .top-flex { border-bottom-color: #334155; }
        body.dark-mode .nav-back-group { border-top-color: #334155; }
        body.dark-mode .top-header-left h2,
        body.dark-mode .card h3,
        body.dark-mode .modal-content h3 { color: #34d399 !important; }
        body.dark-mode .info-box { background-color: #0f172a !important; color: #cbd5e1 !important; border-color: #0d9488 !important; }
        body.dark-mode .info-box strong { color: #f1f5f9; }
        body.dark-mode table { background-color: #1e293b !important; }
        body.dark-mode th { background-color: #111827 !important; color: #34d399 !important; }
        body.dark-mode td { color: #cbd5e1 !important; border-bottom-color: rgba(255, 255, 255, 0.06) !important; }
        body.dark-mode tbody tr:hover { background-color: rgba(255, 255, 255, 0.03) !important; }
        body.dark-mode .back-link { color: #94a3b8; }
        body.dark-mode .back-link:hover { background: rgba(148, 163, 184, 0.14); color: #e2e8f0; }
        body.dark-mode .modal-content {
            background-color: #1e293b !important;
            color: #f1f5f9 !important;
            border-right: 1px solid #334155;
            border-bottom: 1px solid #334155;
            border-left: 1px solid #334155;
        }
        body.dark-mode #modalInfoText { color: #94a3b8 !important; }
        body.dark-mode .modal-content textarea { background: #0f172a; color: #f1f5f9; border-color: #334155; }
        body.dark-mode .modal-content textarea:focus { border-color: #f87171; box-shadow: 0 0 0 4px rgba(248, 113, 113, 0.18); }
        body.dark-mode .btn-secondary { background: #334155; color: #e2e8f0; }
        body.dark-mode div[style*="background: #d1fae5"] { background: rgba(16, 185, 129, 0.16) !important; color: #a7f3d0 !important; }
        body.dark-mode div[style*="background: #fee2e2"] { background: rgba(239, 68, 68, 0.16) !important; color: #fca5a5 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Admin -->
    <div class="sidebar" id="sidebar">
        <div>
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <img src="<?= BASE_URL ?>/assets/img/logo_bkkside2.webp" alt="Logo">
                    <h2>SILANGKAR<br><br>Sistem Informasi Pemeriksaan Alat Angkut Dan Dokumen Karantina</h2>
                </div>
                <button class="toggle-btn" id="desktop-toggle-btn" onclick="toggleSidebar()">☰</button>
            </div>
            
            <div class="sidebar-profile">
                <p>Login sebagai:</p>
                <h4><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?></h4>
            </div>

            <div class="sidebar-menu">
                <a href="<?= BASE_URL ?>/admin-office">
                    <span class="nav-icon">🏢</span>
                    <span class="nav-text">Beranda</span>
                </a>
                
                <a href="<?= BASE_URL ?>/admin-users">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">Manajemen User</span>
                </a>

                <a href="<?= BASE_URL ?>/dashboard-admin" class="active">
                    <span class="nav-icon">📂</span>
                    <span class="nav-text">Laporan</span>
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="card">
            <div class="top-flex">
                <div class="top-header-left">
                    <!-- Tombol Menu Mobile Khusus HP -->
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <h2>Detail Laporan: <?= htmlspecialchars($report->kategori_laporan ?? '-') ?></h2>
                </div>
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
            </div>
            
            <div class="info-box">
                <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($report->nama_wilayah ?? '-') ?><br>
                <strong>Pegawai Pengunggah:</strong> <?= htmlspecialchars($report->nama_lengkap ?? '-') ?><br>
                <strong>Nama Kapal:</strong> <?= htmlspecialchars($report->nama_kapal ?? '-') ?><br>
                <strong>Tanggal Pemeriksaan:</strong> <?= htmlspecialchars($report->tanggal_pemeriksaan ?? '-') ?><br>
                <strong>Waktu Upload Sistem:</strong> <?= method_exists('ReportController', 'formatIndoDateTime') ? ReportController::formatIndoDateTime($report->waktu_upload) : htmlspecialchars($report->waktu_upload) ?>
            </div>

            <?php if(isset($_SESSION['success'])): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <?php if(isset($_SESSION['error'])): ?>
                <div style="background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <h3 style="color: #064e3b; margin-top: 20px; font-size: 16px;">Daftar Berkas Dokumen yang Diunggah</h3>
            <div class="table-responsive">
                <table>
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
                                            <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" class="btn btn-view" target="_blank">👁️ Lihat</a>
                                            <a href="<?= BASE_URL ?>/admin-download-file?file=<?= urlencode($f->nama_file_sistem) ?>&name=<?= urlencode($f->nama_file_asli) ?>" class="btn btn-download" target="_blank">📥 Download</a>
                                            <button type="button" class="btn btn-delete" onclick="openDeleteModal(<?= $f->id_file ?>, <?= $report->id_report ?>, '<?= htmlspecialchars(addslashes($f->jenis_syarat ?? 'Berkas')) ?>')">🗑️ Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">Belum ada berkas yang diunggah.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="nav-back-group">
                <a href="<?= $adminFolderUrl ?>" class="btn-back-folder">
                    &larr; Kembali ke Folder <?= htmlspecialchars($p_name) ?> (<?= htmlspecialchars($d) ?>)
                </a>
                
                <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode($report->kategori_laporan) ?>" class="back-link">
                    Kembali ke Menu Awal Kategori
                </a>
            </div>
        </div>
    </div>

    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Hapus Berkas Dokumen</h3>
            <p id="modalInfoText" style="font-size: 13px; color: #475569; margin-bottom: 10px;"></p>
            <form action="<?= BASE_URL ?>/admin-delete-file" method="POST">
                <input type="hidden" name="id_file" id="modal_id_file">
                <input type="hidden" name="id_report" id="modal_id_report">
                <label style="font-size: 13px; font-weight: bold;">Alasan / Catatan Kesalahan:</label>
                <textarea name="alasan_hapus" required placeholder="Contoh: Dokumen kurang jelas atau salah format, mohon diunggah ulang."></textarea>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
                    <button type="submit" class="btn btn-delete">Ya, Hapus & Beritahu Pegawai</button>
                </div>
            </form>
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

        function openDeleteModal(idFile, idReport, jenisSyarat) {
            document.getElementById('modal_id_file').value = idFile;
            document.getElementById('modal_id_report').value = idReport;
            document.getElementById('modalInfoText').innerText = 'Anda akan menghapus berkas jenis: ' + jenisSyarat + '. Pegawai akan menerima pemberitahuan untuk mengunggah ulang.';
            document.getElementById('deleteModal').style.display = 'flex';
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Dark Mode Logic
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