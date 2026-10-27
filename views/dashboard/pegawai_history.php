<?php
$kategori = $_GET['kategori'] ?? null;
$subKategori = $_GET['sub'] ?? null;
$wilker = $_GET['wilker'] ?? null;
$tahun = $_GET['tahun'] ?? null;
$bulan = $_GET['bulan'] ?? null;
$tanggal = $_GET['tanggal'] ?? null;
$pegawai = $_GET['pegawai'] ?? null;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_user_id = $_SESSION['id_user'] ?? 0;

$backUrl = BASE_URL . "/pegawai-history";
if ($pegawai) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan) . "&tanggal=" . urlencode($tanggal);
} elseif ($tanggal) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan);
} elseif ($bulan) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun);
} elseif ($tahun) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker);
} elseif ($wilker) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori);
} elseif ($subKategori) {
    $backUrl .= "?kategori=" . urlencode($kategori);
}

// PERUBAHAN: FORMATTING UNTUK TAMPILAN SAJA (TANPA MENGUBAH DATA PARAMETER DI URL)
$displaySubKategori = $subKategori ? str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $subKategori) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; }
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; height: 100vh; overflow: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        .sidebar { width: 280px; background: #065f46; color: white; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; position: relative; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.05); }
        .sidebar.collapsed { width: 70px; }
        
        .sidebar-header { padding: 0px 15px 15px 15px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; }
        .sidebar-brand { display: flex; flex-direction: column; align-items: center; gap: 0px; width: 100%; margin-top: 0px; }
        .sidebar-brand img { width: 200px; height: 200px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); margin-top: -25px; margin-bottom: -35px; }
        .sidebar-brand h2 { font-size: 16px; margin: 0; color: #ecfdf5; letter-spacing: 0.5px; z-index: 2; }
        .sidebar-brand h3 { font-size: 11px; margin: 2px 0 0 0; color: #a7f3d0; letter-spacing: 0.5px; }
        
        .sidebar.collapsed .sidebar-brand h2, 
        .sidebar.collapsed .sidebar-brand h3,
        .sidebar.collapsed .sidebar-profile, 
        .sidebar.collapsed .nav-text, 
        .sidebar.collapsed .clock-box,
        .sidebar.collapsed .footer-btns { display: none; }
        .sidebar.collapsed .sidebar-brand img { width: 35px; height: 35px; margin-top: 15px; margin-bottom: 0px; }

        .toggle-btn { position: absolute; top: 12px; right: 12px; background: #047857; border: none; color: white; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; z-index: 10; }
        .toggle-btn:hover { background: #10b981; }

        .sidebar-profile { padding: 15px 20px; background: rgba(0,0,0,0.15); border-bottom: 1px solid rgba(255,255,255,0.1); text-align: center; }
        .sidebar-profile p { margin: 0; font-size: 13px; color: #a7f3d0; }
        .sidebar-profile h4 { margin: 3px 0 0 0; font-size: 15px; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sidebar-menu { padding: 15px 0; flex: 1; overflow-y: auto; }
        .sidebar-menu::-webkit-scrollbar { width: 4px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-size: 14px; font-weight: 500; transition: background 0.2s, color 0.2s; white-space: nowrap; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #047857; color: white; }
        .sidebar-menu span.nav-icon { font-size: 18px; margin-right: 15px; min-width: 20px; text-align: center; }

        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .clock-box { font-size: 12px; color: #a7f3d0; margin-bottom: 12px; font-weight: bold; text-align: center; }
        .btn-action { display: block; text-align: center; padding: 8px; border-radius: 6px; font-size: 13px; font-weight: bold; text-decoration: none; margin-bottom: 8px; white-space: nowrap; }
        .btn-profile { background: #047857; color: white; }
        .btn-profile:hover { background: #059669; }
        .btn-logout { background: #b91c1c; color: white; }

        .main-content { flex: 1; padding: 30px; overflow-y: auto; background: transparent; }
        
        .top-header { margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        .top-header-content h2 { color: #064e3b; margin: 0 0 5px 0; font-size: 26px; }
        .top-header-content p { color: #475569; margin: 0; font-size: 14px; }
        
        .header-action-wrapper { display: flex; align-items: center; gap: 12px; }
        .back-btn { background: #475569; color: white; padding: 9px 15px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block; transition: opacity 0.3s; }
        .back-btn:hover { opacity: 0.85; }

        .btn-dark-mode { background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .search-container { position: relative; margin-bottom: 30px; width: 100%; max-width: 600px; }
        #realtimeSearch { width: 100%; padding: 14px 20px 14px 45px; border-radius: 8px; border: 2px solid #cbd5e1; font-size: 15px; outline: none; transition: all 0.3s; box-shadow: 0 4px 10px rgba(0,0,0,0.03); background: #ffffff url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%2364748b" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/></svg>') no-repeat 15px center; }
        #realtimeSearch:focus { border-color: #0d9488; box-shadow: 0 4px 15px rgba(13, 148, 136, 0.15); }
        .search-dropdown { position: absolute; top: 100%; left: 0; right: 0; background: white; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 350px; overflow-y: auto; z-index: 1000; display: none; margin-top: 8px; border: 1px solid #e2e8f0; }
        .search-dropdown.show { display: block; animation: slideDown 0.2s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .search-item { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; display: flex; flex-direction: column; text-decoration: none; color: #334155; transition: background 0.2s; }
        .search-item:last-child { border-bottom: none; }
        .search-item:hover { background: #f0fdfa; }
        .search-item-title { font-weight: bold; color: #064e3b; font-size: 15px; display: flex; align-items: center; gap: 8px; }
        .search-item-meta { font-size: 12px; color: #64748b; margin-top: 6px; display: flex; gap: 12px; flex-wrap: wrap; }
        .search-empty { padding: 15px; text-align: center; color: #64748b; font-size: 14px; font-style: italic; }
        .search-badge-mine { background: #d1fae5; color: #065f46; font-size: 10px; padding: 2px 6px; border-radius: 4px; font-weight: bold; }

        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
        .card-modul { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); text-align: center; padding: 25px; transition: all 0.4s ease; border-top: 5px solid #0d9488; text-decoration: none; display: block; }
        .card-modul:hover { background-color: #f0fdfa !important; transform: translateY(-7px); box-shadow: 0 12px 25px rgba(13, 148, 136, 0.12); }
        .card-modul img { width: 90px; height: 90px; object-fit: contain; margin-bottom: 15px; transition: transform 0.4s; }
        .card-modul:hover img { transform: scale(1.08); }
        .card-modul h3 { color: #064e3b; margin: 10px 0 5px 0; font-size: 20px; }
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.4; }
        .subtitle { color: #0d9488; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; display: block; }

        .grid-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; }
        .card-nav { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); padding: 25px; text-align: center; text-decoration: none; display: block; transition: all 0.4s ease; border-top: 5px solid #0d9488; }
        .card-nav:hover { transform: translateY(-5px); background-color: #f0fdfa; box-shadow: 0 8px 20px rgba(13, 148, 136, 0.1); }
        .card-nav.sub { border-top-color: #10b981; }
        .card-nav.wilker { border-top-color: #8b5cf6; } 
        .card-nav.year { border-top-color: #0284c7; }
        .card-nav.month { border-top-color: #d97706; }
        .card-nav h3 { color: #064e3b; margin: 0; font-size: 20px; }
        .card-nav span { color: #475569; font-size: 12px; text-transform: uppercase; font-weight: bold; display: block; margin-bottom: 10px; }

        .list-vertical { display: flex; flex-direction: column; gap: 12px; }
        .card-list-date { background: white; border-left: 5px solid #0d9488; padding: 18px 20px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; text-decoration: none; color: #1e293b; box-shadow: 0 2px 8px rgba(0,0,0,0.03); transition: all 0.3s ease; }
        .card-list-date:hover { background: #f0fdfa; transform: translateX(5px); }
        .card-list-date .date-text { font-size: 16px; font-weight: bold; display: flex; align-items: center; gap: 10px; color: #064e3b; }
        .card-list-date .date-arrow { color: #0d9488; font-weight: bold; font-size: 16px; }

        .grid-folder { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .card-folder { background: white; border: 1px solid rgba(0,0,0,0.06); border-radius: 12px; padding: 25px 20px; text-align: center; text-decoration: none; color: #334155; transition: all 0.3s ease; display: flex; flex-direction: column; align-items: center; gap: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
        .card-folder:hover { background: #f0fdfa; border-color: #0d9488; transform: translateY(-4px); box-shadow: 0 8px 20px rgba(13, 148, 136, 0.1); }
        .card-folder .icon { font-size: 40px; }
        .card-folder .name { font-weight: bold; font-size: 15px; color: #064e3b; }

        .grid-history { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; margin-top: 15px; }
        .history-card { background: white; border: 1px solid rgba(0,0,0,0.06); border-radius: 10px; padding: 20px; position: relative; box-shadow: 0 2px 8px rgba(0,0,0,0.03); transition: all 0.3s ease; }
        .history-card:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.06); }
        .history-card.mine { border-left: 5px solid #10b981; }
        .history-card.others { border-left: 5px solid #94a3b8; background: #f8fafc; }
        
        .badge-mine { background: #d1fae5; color: #065f46; font-size: 11px; padding: 4px 8px; border-radius: 6px; font-weight: bold; position: absolute; top: 15px; right: 15px; }
        .badge-others { background: #e2e8f0; color: #475569; font-size: 11px; padding: 4px 8px; border-radius: 6px; font-weight: bold; position: absolute; top: 15px; right: 15px; }
        
        .doc-title { font-size: 16px; color: #064e3b; margin: 0 0 10px 0; padding-right: 70px; word-break: break-all; font-weight: bold; }
        .doc-meta { font-size: 13px; color: #475569; margin: 0 0 15px 0; line-height: 1.5; }
        
        .btn-kelola { background: #0d9488; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; transition: opacity 0.3s; }
        .btn-kelola:hover { opacity: 0.85; }
        .btn-readonly { background: #e2e8f0; color: #334155; padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-decoration: none; transition: opacity 0.3s; }
        .btn-readonly:hover { opacity: 0.85; }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }
            .main-content { padding: 15px; }
            .top-header { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header-content h2 { font-size: 22px; margin-top: 5px; }
            .top-header-content p { font-size: 13px; }
            .header-action-wrapper { flex-direction: column; align-items: stretch; gap: 10px; }
            .back-btn, .btn-dark-mode { width: 100%; text-align: center; justify-content: center; }
            .grid-container, .grid-nav, .grid-history, .grid-folder { grid-template-columns: 1fr; gap: 15px; }
            .card-list-date { flex-direction: column; align-items: stretch; gap: 10px; text-align: center; }
        }

        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header-content h2 { color: #f8fafc !important; }
        body.dark-mode .top-header-content p { color: #cbd5e1 !important; }
        body.dark-mode .card-modul, body.dark-mode .card-nav, body.dark-mode .card-list-date, body.dark-mode .card-folder, body.dark-mode .history-card { background-color: #1e293b !important; border-color: #334155 !important; color: #f1f5f9 !important; }
        body.dark-mode .card-modul h3, body.dark-mode .card-nav h3, body.dark-mode .card-folder .name, body.dark-mode .date-text, body.dark-mode .doc-title { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .card-nav span, body.dark-mode .doc-meta { color: #cbd5e1 !important; }
        body.dark-mode .history-card.others { background-color: #172033 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
        
        body.dark-mode #realtimeSearch { background-color: #1e293b; color: #f1f5f9; border-color: #334155; }
        body.dark-mode .search-dropdown { background-color: #1e293b; border-color: #334155; }
        body.dark-mode .search-item { border-bottom-color: #334155; color: #cbd5e1; }
        body.dark-mode .search-item:hover { background-color: #0f172a; }
        body.dark-mode .search-item-title { color: #34d399; }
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
        <?php if ($subKategori): ?>
        <div class="search-container">
            <input type="text" id="realtimeSearch" placeholder="Cari Nama Kapal, Pegawai, atau Tanggal (Cth: TB Berkah atau 2026-10)..." autocomplete="off">
            <div id="searchResults" class="search-dropdown">
                <!-- Hasil AJAX Dropdown -->
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$kategori): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Riwayat Laporan Transparan</h2>
                        <p>Pilih kategori di bawah ini untuk melihat arsip dokumen secara bertingkat.</p>
                    </div>
                </div>
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
            </div>

            <div class="grid-container">
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('COP') ?>" class="card-modul">
                    <span class="subtitle">Riwayat Kategori</span>
                    <img src="<?= BASE_URL ?>/assets/img/logo_cop.webp" alt="COP">
                    <h3>Riwayat COP</h3>
                    <p>Certificate of Pratique<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('PHQC 14+') ?>" class="card-modul">
                    <span class="subtitle">Riwayat Kategori</span>
                    <img src="<?= BASE_URL ?>/assets/img/logo_phqc14+.webp" alt="PHQC 14+">
                    <h3>Riwayat PHQC 14+</h3>
                    <p>Port Health Quarantine Clearance<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SSCEC') ?>" class="card-modul">
                    <span class="subtitle">Riwayat Kategori</span>
                    <img src="<?= BASE_URL ?>/assets/img/logo_sscec.webp" alt="SSCEC">
                    <h3>Riwayat SSCEC</h3>
                    <p>Ship Sanitation Control Exemption<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SSCC') ?>" class="card-modul">
                    <span class="subtitle">Riwayat Kategori</span>
                    <img src="<?= BASE_URL ?>/assets/img/logo_sscc.webp" alt="SSCC">
                    <h3>Riwayat SSCC</h3>
                    <p>Ship Sanitation Control Certificate<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SP3K') ?>" class="card-modul">
                    <span class="subtitle">Riwayat Kategori</span>
                    <img src="<?= BASE_URL ?>/assets/img/logo_sp3k.webp" alt="SP3K">
                    <h3>Riwayat SP3K</h3>
                    <p>Sertifikat Pengawasan Obat & Alat<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
            </div>

        <?php elseif (!$subKategori): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Kategori: <?= htmlspecialchars($kategori) ?></h2>
                        <p>Pilih Sub Kategori Pemeriksaan (NON RPL atau RPL).</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= BASE_URL ?>/pegawai-history" class="back-btn">&larr; Kembali ke Kategori</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $sub): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($sub) ?>" class="card-nav sub">
                            <span>Sub Kategori</span>
                            <h3>📍 <?= htmlspecialchars(str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub)) ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk kategori ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$wilker): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2><?= htmlspecialchars($kategori) ?> &rsaquo; <?= htmlspecialchars($displaySubKategori) ?></h2>
                        <p>Pilih Wilayah Kerja (Wilker) Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $w): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($w) ?>" class="card-nav wilker">
                            <span>Wilayah Kerja</span>
                            <h3>🏢 <?= htmlspecialchars($w) ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk lokasi ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tahun): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Wilker: <?= htmlspecialchars($wilker) ?></h2>
                        <p>Pilih Tahun Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $y): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $y ?>" class="card-nav year">
                            <span>Tahun Arsip</span>
                            <h3>📅 <?= $y ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk wilayah kerja ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$bulan): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Tahun: <?= htmlspecialchars($tahun) ?> (<?= htmlspecialchars($wilker) ?>)</h2>
                        <p>Pilih Bulan Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $m): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($m) ?>" class="card-nav month">
                            <span>Bulan Arsip</span>
                            <h3>📁 <?= $m ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data bulan pada tahun ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tanggal): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Bulan: <?= htmlspecialchars($bulan) ?> <?= htmlspecialchars($tahun) ?></h2>
                        <p>Pilih Tanggal Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="list-vertical">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $d): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($d) ?>" class="card-list-date">
                            <div class="date-text">🗓️ Tanggal Arsip: <?= $d ?></div>
                            <div class="date-arrow">Lihat Folder Pegawai &rarr;</div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data tanggal pada bulan ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$pegawai): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Arsip Tanggal: <?= htmlspecialchars($tanggal) ?></h2>
                        <p>Pilih folder pegawai untuk melihat berkas laporan yang diunggah.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-folder">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as$p): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($tanggal) ?>&pegawai=<?= urlencode($p) ?>" class="card-folder">
                            <div class="icon">📁</div>
                            <div class="name"><?= htmlspecialchars($p) ?></div>
                            <span style="font-size:11px; color:#64748b; margin-top:-5px;">Buka Laporan</span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data pegawai pada tanggal ini.</p>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Folder Pegawai: <?= htmlspecialchars($pegawai) ?></h2>
                        <p>Menampilkan laporan tanggal <?= htmlspecialchars($tanggal) ?> yang diunggah oleh <?= htmlspecialchars($pegawai) ?>.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
                <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid rgba(0,0,0,0.06); padding-bottom: 10px; font-size: 16px;">
                    📂 Arsip Milik: <?= htmlspecialchars($pegawai) ?>
                </h3>
                <div class="grid-history">
                    <?php if (!empty($groupedData)): ?>
                        <?php foreach($groupedData as$row): ?>
                            <?php $isMine = ($row->id_user ==$current_user_id); ?>
                            
                            <div class="history-card <?= $isMine ? 'mine' : 'others' ?>">
                                <?php if($isMine): ?>
                                    <span class="badge-mine">Milik Anda</span>
                                <?php else: ?>
                                    <span class="badge-others">Milik Rekan</span>
                                <?php endif; ?>

                                <h4 class="doc-title"><?= htmlspecialchars($row->nama_kapal ?: '(Kapal Tanpa Nama)') ?></h4>
                                <p class="doc-meta">
                                    <strong>Sub Kategori:</strong> <?= htmlspecialchars($displaySubKategori) ?><br>
                                    <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($wilker) ?><br>
                                    <strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($row->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($row->jam_pemeriksaan ?? '-') ?>)
                                </p>
                                
                                <?php if($isMine): ?>
                                    <a href="<?= BASE_URL ?>/detail-report?id=<?= $row->id_report ?>" class="btn-kelola">✏️ Kelola / Edit Berkas</a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/detail-report?id=<?= $row->id_report ?>" class="btn-readonly">👁️ Lihat Laporan (Read-Only)</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #64748b; margin-top: 10px;">Laporan tidak ditemukan.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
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

        // ==========================================
        // SCRIPT AJAX LIVE SEARCH / AUTOCOMPLETE (PEGAWAI)
        // ==========================================
        const searchInput = document.getElementById('realtimeSearch');
        const searchResults = document.getElementById('searchResults');
        
        if (searchInput) {
            let debounceTimer;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer); 
                const keyword = this.value.trim();
                
                if (keyword.length < 2) {
                    searchResults.classList.remove('show');
                    return;
                }
                
                debounceTimer = setTimeout(() => {
                    const kategori = '<?= urlencode($kategori) ?>';
                    const sub = '<?= urlencode($subKategori) ?>';
                    const url = `<?= BASE_URL ?>/pegawai-search-api?kategori=${kategori}&sub=${sub}&keyword=${encodeURIComponent(keyword)}`;
                    
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(res => res.json())
                        .then(data => {
                            searchResults.innerHTML = '';
                            
                            if (data.length > 0) {
                                data.forEach(item => {
                                    const a = document.createElement('a');
                                    a.href = `<?= BASE_URL ?>/detail-report?id=${item.id_report}`;
                                    a.className = 'search-item';
                                    
                                    const title = document.createElement('div');
                                    title.className = 'search-item-title';
                                    let badgeHtml = item.is_mine ? '<span class="search-badge-mine" style="margin-left: 8px;">Milik Anda</span>' : '';
                                    title.innerHTML = `🚢 ${item.nama_kapal || '(Tanpa Nama Kapal)'} ${badgeHtml}`;
                                    
                                    const meta = document.createElement('div');
                                    meta.className = 'search-item-meta';
                                    meta.innerHTML = `<span>👤 ${item.nama_lengkap}</span> 
                                                      <span>📅 Periksa: ${item.tanggal_pemeriksaan || '-'}</span> 
                                                      <span>📁 Waktu: ${item.waktu_upload}</span>`;
                                    
                                    a.appendChild(title);
                                    a.appendChild(meta);
                                    searchResults.appendChild(a);
                                });
                            } else {
                                searchResults.innerHTML = '<div class="search-empty">Tidak ada laporan yang cocok dengan pencarian Anda.</div>';
                            }
                            
                            searchResults.classList.add('show');
                        })
                        .catch(err => console.error('Error in AJAX Search:', err));
                }, 300); 
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.classList.remove('show');
                }
            });
        }
    </script>
</body>
</html>