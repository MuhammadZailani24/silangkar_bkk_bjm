<?php
// File: views/admin/documents.php
/** @var array $documents */
/** @var string $jenis */
$jenis = $jenis ?? 'SOP';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola <?= htmlspecialchars($jenis) ?> - SILANGKAR</title>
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

        .top-header h2 { color: var(--g-900); margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }

        /* Notifikasi sesi */
        .alert-success, .alert-error { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }

        /* Kotak unggah */
        .upload-box {
            background: white;
            padding: 24px 28px;
            border-radius: 22px;
            border: 1px solid var(--line);
            border-top: 4px solid #0d9488;
            box-shadow: var(--shadow-card);
            margin-bottom: 26px;
            transition: all 0.4s ease;
        }
        .upload-box:hover { background-color: #f0fdfa !important; box-shadow: 0 18px 38px -16px rgba(13, 148, 136, 0.3); }
        .upload-box h3 { color: var(--g-900); margin: 0 0 16px 0; font-size: 17px; font-weight: 800; letter-spacing: -0.01em; }
        .upload-form { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .upload-form input[type="file"] {
            padding: 10px 12px;
            border: 1.5px dashed rgba(6, 95, 70, 0.35);
            border-radius: 14px;
            background: #f8fafc;
            flex: 1;
            min-width: 200px;
            font-family: inherit;
            font-size: 13px;
            color: #475569;
            transition: border-color 0.2s, background 0.2s;
        }
        .upload-form input[type="file"]:hover { border-color: #10b981; background: #f0fdf4; }
        .upload-form input[type="file"]::file-selector-button {
            background: var(--g-100);
            color: var(--g-800);
            border: none;
            padding: 8px 14px;
            border-radius: 10px;
            font-weight: 700;
            font-family: inherit;
            font-size: 13px;
            margin-right: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .upload-form input[type="file"]::file-selector-button:hover { background: var(--g-200); }
        .btn-upload {
            background: #0d9488;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-family: inherit;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 12px 22px -12px rgba(13, 148, 136, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-upload:hover { transform: translateY(-2px); filter: brightness(1.08); }

        /* Tabel dokumen */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 14px; }

        .table-card {
            background: white;
            padding: 10px 14px 14px 14px;
            border-radius: 22px;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            box-shadow: var(--shadow-card);
            overflow: hidden;
            transition: all 0.4s ease;
        }
        .table-card:hover { background-color: #f4fbf7 !important; box-shadow: var(--shadow-card-hover); }

        table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 650px; }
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

        /* Tombol aksi */
        .action-group { display: flex; gap: 6px; align-items: center; flex-wrap: nowrap; }
        .btn-view, .btn-download, .btn-delete {
            color: white;
            padding: 7px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            white-space: nowrap;
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-view { background: #0284c7; box-shadow: 0 8px 16px -10px rgba(2, 132, 199, 0.9); }
        .btn-download { background: #10b981; box-shadow: 0 8px 16px -10px rgba(16, 185, 129, 0.9); }
        .btn-delete { background: #ef4444; box-shadow: 0 8px 16px -10px rgba(239, 68, 68, 0.9); }
        .btn-view:hover, .btn-download:hover, .btn-delete:hover { transform: translateY(-2px); filter: brightness(1.06); }

        .back-btn {
            background: #64748b;
            color: white;
            padding: 10px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            display: inline-block;
            white-space: nowrap;
            box-shadow: 0 8px 18px -10px rgba(100, 116, 139, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .back-btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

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
            .top-header-left { justify-content: space-between; align-items: center; }
            .top-header h2 { font-size: 19px; }

            .upload-box { padding: 18px 16px; border-radius: 18px; }
            .table-card { padding: 8px 10px 12px 10px; border-radius: 18px; }
            .upload-form { flex-direction: column; align-items: stretch; }
            .upload-form input[type="file"], .btn-upload { width: 100%; }

            .back-btn, .btn-dark-mode { width: 100%; text-align: center; justify-content: center; }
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
        body.dark-mode .top-header-flex { background: rgba(30, 41, 59, 0.75); border-color: #334155; box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6); }
        body.dark-mode .top-header h2 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #94a3b8 !important; }
        body.dark-mode .upload-box, body.dark-mode .table-card {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .upload-box:hover, body.dark-mode .table-card:hover { background-color: #243044 !important; }
        body.dark-mode .table-card { border-top-color: #10b981; }
        body.dark-mode .upload-box h3 { color: #34d399 !important; }
        body.dark-mode th { background-color: #111827 !important; color: #34d399 !important; }
        body.dark-mode td { color: #cbd5e1 !important; border-bottom-color: rgba(255, 255, 255, 0.06) !important; }
        body.dark-mode tbody tr:hover { background-color: rgba(255, 255, 255, 0.03) !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode .upload-form input[type="file"] { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }
        body.dark-mode .upload-form input[type="file"]:hover { border-color: #34d399 !important; }
        body.dark-mode .upload-form input[type="file"]::file-selector-button { background: #064e3b; color: #a7f3d0; }
        body.dark-mode .upload-form input[type="file"]::file-selector-button:hover { background: #047857; }
        body.dark-mode .alert-success { background: rgba(16, 185, 129, 0.16); color: #a7f3d0; }
        body.dark-mode .alert-error { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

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

                <a href="<?= BASE_URL ?>/dashboard-admin">
                    <span class="nav-icon">📂</span>
                    <span class="nav-text">Laporan</span>
                </a>

                <a href="<?= BASE_URL ?>/admin-dokumen-operasional" class="active">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Dokumen Operasional</span>
                </a>
            </div>
        </div>

        <div class="sidebar-footer">
            <div id="realtime-clock" class="clock-box">Memuat Waktu...</div>
            <div class="footer-btns">
                <a href="<?= BASE_URL ?>/profile" class="btn-action btn-profile">Atur Profil</a>
                <a data-post-action="1" href="<?= BASE_URL ?>/logout" class="btn-action btn-logout">Logout</a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left" style="display: flex; align-items: center; gap: 15px;">
                <!-- Tombol Menu Mobile Khusus HP -->
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h2>Manajemen Dokumen: <?= htmlspecialchars($jenis) ?></h2>
                    <p style="margin: 5px 0 0 0; color: #475569; font-size: 13px;">Unggah dan kelola file dokumen resmi yang dapat diunduh oleh pengguna.</p>
                </div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                <a href="<?= BASE_URL ?>/admin-dokumen-operasional" class="back-btn">&larr; Kembali ke Dokumen Operasional</a>
            </div>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="upload-box">
            <h3>Unggah Berkas <?= htmlspecialchars($jenis) ?> Baru</h3>
            <form action="<?= BASE_URL ?>/admin-upload-document" method="POST" enctype="multipart/form-data" class="upload-form">
                <?= csrf_input() ?>
                <input type="hidden" name="jenis_doc" value="<?= htmlspecialchars($jenis) ?>">
                <input type="file" name="doc_file" required>
                <button type="submit" class="btn-upload">Upload Dokumen</button>
            </form>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama File Asli</th>
                            <th>Ukuran File</th>
                            <th>Waktu Unggah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($documents) && count($documents) > 0): $no = 1; foreach($documents as $doc): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($doc->nama_file_asli) ?></strong></td>
                            <td><?= number_format($doc->ukuran_file / 1024, 2) ?> KB</td>
                            <td><?= htmlspecialchars($doc->waktu_upload) ?></td>
                            <td>
                                <div class="action-group">
                                    <a href="<?= BASE_URL ?>/admin-download-document?id=<?= (int)$doc->id_doc ?>&amp;inline=1" target="_blank" class="btn-view">Lihat</a>
                                    <a href="<?= BASE_URL ?>/admin-download-document?id=<?= (int)$doc->id_doc ?>" class="btn-download">Download</a>
                                    <a data-post-action="1" href="<?= BASE_URL ?>/admin-delete-document?id=<?= $doc->id_doc ?>&jenis=<?= urlencode($jenis) ?>" onclick="return confirm('Yakin ingin menghapus dokumen ini?')" class="btn-delete">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748b; padding: 30px;">Belum ada dokumen yang diunggah untuk kategori ini.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
<script>
document.addEventListener('click', function(event) {
    const link = event.target.closest('a[data-post-action]');
    if (!link || event.defaultPrevented) return;
    event.preventDefault();
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = link.href;
    const token = document.createElement('input');
    token.type = 'hidden'; token.name = '_csrf';
    token.value = <?= json_encode(csrf_token()) ?>;
    form.appendChild(token); document.body.appendChild(form); form.submit();
});
</script>
</body>
</html>