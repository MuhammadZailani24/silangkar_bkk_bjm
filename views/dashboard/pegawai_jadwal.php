<?php
// File: views/dashboard/pegawai_jadwal.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Siapkan data dokumen untuk JavaScript (dokumen terbaru otomatis di index 0)
$docsPayload = [];
if (!empty($jadwalList)) {
    foreach ($jadwalList as $doc) {
        $namaAsli = $doc->nama_file_asli ?? 'Jadwal_Pos_Pelayanan.pdf';
        $namaSistem = $doc->nama_file_sistem ?? '';
        $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
        $waktu = !empty($doc->waktu_upload) ? date('d M Y, H:i', strtotime($doc->waktu_upload)) . ' WITA' : '-';

        $docsPayload[] = [
            'id'           => (int)($doc->id_doc ?? 0),
            'nama_asli'    => $namaAsli,
            'ext'          => $ext,
            'ukuran'       => $doc->ukuran_file ?? '-',
            'waktu'        => $waktu,
            'view_url'     => !empty($namaSistem) ? BASE_URL . '/admin-download-document?inline=1&id=' . (int)$doc->id_doc : '',
            'download_url' => BASE_URL . '/pegawai-download-jadwal?id=' . (int)($doc->id_doc ?? 0),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pos Pelayanan - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <!-- PDF.js CDN agar PDF langsung terbuka & bisa di-zoom di Desktop maupun HP -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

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

        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(6, 78, 59, 0.55); backdrop-filter: blur(3px); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        .sidebar {
            width: 265px;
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
            border-radius: 0 24px 24px 0;
            box-shadow: 10px 0 40px -14px rgba(6, 78, 59, 0.45);
            flex-shrink: 0;
        }
        .sidebar.collapsed { width: 76px; }

        .sidebar-header {
            padding: 0 15px 15px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
        }
        .sidebar-brand { display: flex; flex-direction: column; align-items: center; width: 100%; }
        .sidebar-brand img {
            width: 190px; height: 190px; object-fit: contain;
            filter: drop-shadow(0 8px 16px rgba(0, 0, 0, 0.28));
            margin-top: -25px; margin-bottom: -35px;
            transition: all 0.3s ease;
        }
        .sidebar-brand h2 { font-size: 14px; font-weight: 700; margin: 0; color: var(--g-50); z-index: 2; }
        .sidebar-brand h3 { font-size: 11px; font-weight: 500; line-height: 1.45; margin: 4px 0 0 0; padding: 0 8px; color: var(--g-200); z-index: 2; }

        .sidebar.collapsed .sidebar-brand h2,
        .sidebar.collapsed .sidebar-brand h3,
        .sidebar.collapsed .sidebar-profile,
        .sidebar.collapsed .nav-text,
        .sidebar.collapsed .clock-box,
        .sidebar.collapsed .footer-btns { display: none; }
        .sidebar.collapsed .sidebar-brand img { width: 38px; height: 38px; margin-top: 18px; margin-bottom: 0; }

        .toggle-btn {
            position: absolute; top: 14px; right: 14px;
            background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.14);
            color: white; width: 34px; height: 34px; border-radius: 10px;
            cursor: pointer; font-size: 14px; z-index: 10;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .toggle-btn:hover { background: var(--g-500); }

        .sidebar-profile {
            margin: 14px 14px 4px 14px; padding: 12px 14px;
            background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 16px; text-align: left;
        }
        .sidebar-profile p { margin: 0; font-size: 12px; color: var(--g-200); }
        .sidebar-profile h4 { margin: 4px 0 0 0; font-size: 14px; font-weight: 700; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sidebar-menu { padding: 12px 0; flex: 1; overflow-y: auto; }
        .sidebar-menu a {
            position: relative; display: flex; align-items: center;
            margin: 4px 12px; padding: 8px 12px; border-radius: 14px;
            color: var(--g-100); text-decoration: none; font-size: 14px; font-weight: 600;
            white-space: nowrap; transition: all 0.2s;
        }
        .sidebar-menu a:hover { background: rgba(255, 255, 255, 0.09); color: white; transform: translateX(3px); }
        .sidebar-menu a.active {
            background: var(--g-700); color: white;
            box-shadow: 0 10px 22px -10px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255, 255, 255, 0.10);
        }
        .sidebar-menu a.active::before {
            content: ''; position: absolute; left: -12px; top: 50%;
            width: 5px; height: 22px; transform: translateY(-50%);
            border-radius: 0 6px 6px 0; background: var(--g-400);
        }
        .sidebar-menu span.nav-icon {
            font-size: 17px; margin-right: 12px; width: 36px; height: 36px; min-width: 36px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 11px; background: rgba(255, 255, 255, 0.08);
        }
        .sidebar.collapsed .sidebar-menu a { justify-content: center; padding: 8px 0; }
        .sidebar.collapsed .sidebar-menu span.nav-icon { margin-right: 0; }

        .sidebar-footer { padding: 14px; border-top: 1px solid rgba(255, 255, 255, 0.08); background: rgba(0, 0, 0, 0.18); }
        .clock-box {
            font-size: 12px; color: var(--g-200); margin-bottom: 10px; padding: 9px 10px;
            font-weight: 600; text-align: center; background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px;
        }
        .btn-action { display: block; text-align: center; padding: 9px; border-radius: 12px; font-size: 13px; font-weight: 700; text-decoration: none; margin-bottom: 8px; }
        .btn-profile { background: var(--g-700); color: white; }
        .btn-logout { background: #b91c1c; color: white; margin-bottom: 0; }

        /* MAIN CONTENT FULL AREA */
        .main-content {
            flex: 1;
            min-width: 0;
            padding: 12px 16px;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }

        .top-header-flex {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 10px; flex-wrap: wrap; gap: 10px; padding: 10px 16px;
            background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(10px);
            border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow-card);
            flex-shrink: 0;
        }
        .top-header-left { display: flex; align-items: center; gap: 12px; }
        .mobile-toggle-btn { display: none; background: var(--g-700); color: white; border: none; padding: 8px 13px; border-radius: 11px; cursor: pointer; font-size: 14px; font-weight: 700; }

        .top-header h1 { color: var(--g-900); margin: 0; font-size: 18px; font-weight: 800; }
        .top-header p { color: #475569; margin: 2px 0 0 0; font-size: 12px; }

        .btn-dark-mode {
            background: linear-gradient(135deg, var(--g-700), var(--g-600));
            color: white; border: none; padding: 8px 15px; border-radius: 999px;
            cursor: pointer; font-weight: 700; font-size: 12px; font-family: inherit;
            display: inline-flex; align-items: center; gap: 6px;
        }

        /* FULL PAGE PDF VIEWER SHELL */
        .viewer-shell {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow: hidden;
        }

        .viewer-shell.is-fullscreen {
            position: fixed;
            inset: 0;
            z-index: 9999;
            border-radius: 0;
            border: none;
        }

        .viewer-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            flex-shrink: 0;
        }

        .doc-info-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .doc-select {
            padding: 7px 10px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            color: var(--g-900);
            background: #fff;
            max-width: 280px;
            cursor: pointer;
        }

        .doc-meta-pill {
            font-size: 11.5px;
            color: #475569;
            background: #e2e8f0;
            padding: 4px 10px;
            border-radius: 999px;
            font-weight: 600;
        }

        .viewer-controls {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .control-group {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 11px;
            overflow: hidden;
        }

        .tool-btn {
            border: none;
            background: transparent;
            color: #0f172a;
            padding: 7px 11px;
            font-size: 13px;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        .tool-btn:hover:not(:disabled) { background: #e2e8f0; }
        .tool-btn:disabled { opacity: 0.38; cursor: not-allowed; }

        .page-select-inline {
            border: none;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            background: #f8fafc;
            color: var(--g-900);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 800;
            padding: 7px 8px;
            cursor: pointer;
            outline: none;
        }

        .zoom-label {
            padding: 0 9px;
            font-size: 12.5px;
            font-weight: 800;
            color: var(--g-800);
            min-width: 52px;
            text-align: center;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
        }

        .btn-secondary-tool {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 7px 11px;
            font-size: 12.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-secondary-tool:hover { background: #bae6fd; }

        .btn-download-pdf {
            background: linear-gradient(135deg, #059669, #047857);
            color: #ffffff;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
            transition: transform 0.15s, filter 0.15s;
            white-space: nowrap;
        }
        .btn-download-pdf:hover { transform: translateY(-1px); filter: brightness(1.06); }

        /* AREA PDF FULL SCREEN PER HALAMAN */
        .pdf-scroll-area {
            flex: 1;
            overflow: auto;
            background: #cbd5e1;
            padding: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            gap: 14px;
            position: relative;
        }

        .pdf-page-wrapper {
            background: #ffffff;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.22);
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            flex-shrink: 0;
        }

        .pdf-page-wrapper canvas {
            display: block;
        }

        /* BAR NAVIGASI HALAMAN DI BAGIAN BAWAH */
        .bottom-page-bar {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            padding: 8px 14px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            flex-shrink: 0;
        }

        .btn-page-nav {
            background: var(--g-700);
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-page-nav:hover:not(:disabled) { background: var(--g-600); }
        .btn-page-nav:disabled { background: #94a3b8; cursor: not-allowed; opacity: 0.65; }

        .bottom-page-text {
            font-size: 13px;
            font-weight: 800;
            color: var(--g-900);
        }

        .viewer-status {
            margin: auto;
            text-align: center;
            background: #ffffff;
            padding: 26px 30px;
            border-radius: 16px;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            box-shadow: var(--shadow-card);
            max-width: 440px;
        }

        .empty-state {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 40px 24px;
            text-align: center;
            color: #64748b;
            font-size: 15px;
            box-shadow: var(--shadow-card);
        }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; width: auto; height: auto; padding: 7px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; font-weight: 700; }
            .main-content { padding: 8px; }
            .top-header-flex { padding: 8px 12px; margin-bottom: 8px; }
            .top-header p { display: none; }
            .viewer-toolbar { padding: 8px 10px; }
            .doc-select { max-width: 100%; width: 100%; }
            .pdf-scroll-area { padding: 6px; }
        }

        /* DARK MODE */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header-flex { background: rgba(30, 41, 59, 0.88); border-color: #334155; }
        body.dark-mode .top-header h1 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #94a3b8; }
        body.dark-mode .viewer-shell,
        body.dark-mode .empty-state { background: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .viewer-toolbar,
        body.dark-mode .bottom-page-bar { background: #0f172a; border-color: #334155; }
        body.dark-mode .doc-select,
        body.dark-mode .page-select-inline { background: #1e293b; color: #f8fafc; border-color: #475569; }
        body.dark-mode .doc-meta-pill { background: #334155; color: #cbd5e1; }
        body.dark-mode .control-group { background: #1e293b; border-color: #475569; }
        body.dark-mode .tool-btn { color: #f8fafc; }
        body.dark-mode .tool-btn:hover:not(:disabled) { background: #334155; }
        body.dark-mode .zoom-label,
        body.dark-mode .bottom-page-text { color: #34d399; border-color: #475569; }
        body.dark-mode .btn-secondary-tool { background: rgba(14, 165, 233, 0.2); color: #7dd3fc; border-color: rgba(14, 165, 233, 0.35); }
        body.dark-mode .pdf-scroll-area { background: #090d16; }
        body.dark-mode .viewer-status { background: #1e293b; color: #e2e8f0; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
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
                <a href="<?= BASE_URL ?>/pegawai-draft">
                    <span class="nav-icon">📝</span>
                    <span class="nav-text">Daftar Draft</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Riwayat Upload</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-jadwal" class="active">
                    <span class="nav-icon">📅</span>
                    <span class="nav-text">Jadwal Pos Pelayanan</span>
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
            <div class="top-header-left">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Jadwal Pos Pelayanan</h1>
                    <p>Tampilan penuh per halaman dokumen jadwal pos pelayanan resmi dari Administrator.</p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if (!empty($docsPayload)): ?>
            <div class="viewer-shell" id="viewerShell">
                <div class="viewer-toolbar">
                    <div class="doc-info-group">
                        <?php if (count($docsPayload) > 1): ?>
                            <select id="docSelector" class="doc-select" onchange="selectDocument(this.value)" title="Pilih Dokumen Jadwal">
                                <?php foreach ($docsPayload as $idx => $item): ?>
                                    <option value="<?= $idx ?>">
                                        <?= $idx === 0 ? '★ [Terbaru] ' : '' ?><?= htmlspecialchars($item['nama_asli']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <strong style="font-size: 13.5px; color: inherit;">📄 <?= htmlspecialchars($docsPayload[0]['nama_asli']) ?></strong>
                        <?php endif; ?>

                        <span class="doc-meta-pill" id="docMetaInfo">
                            <?= htmlspecialchars($docsPayload[0]['waktu']) ?> • <?= htmlspecialchars($docsPayload[0]['ukuran']) ?>
                        </span>
                    </div>

                    <div class="viewer-controls">
                        <!-- Kontrol Navigasi Per Halaman -->
                        <div class="control-group" id="pageNavGroup">
                            <button type="button" class="tool-btn" id="btnPrevPage" onclick="prevPage()" title="Halaman Sebelumnya (Panah Kiri)">◀</button>
                            <select id="pageSelect" class="page-select-inline" onchange="goToPage(this.value)" title="Pilih Nomor Halaman">
                                <option value="1">Hal 1 / 1</option>
                            </select>
                            <button type="button" class="tool-btn" id="btnNextPage" onclick="nextPage()" title="Halaman Berikutnya (Panah Kanan)">▶</button>
                        </div>

                        <!-- Kontrol Zoom -->
                        <div class="control-group">
                            <button type="button" class="tool-btn" id="btnZoomOut" onclick="zoomOut()" title="Perkecil Tampilan (-)">➖</button>
                            <span class="zoom-label" id="zoomPercent">100%</span>
                            <button type="button" class="tool-btn" id="btnZoomIn" onclick="zoomIn()" title="Perbesar Tampilan (+)">➕</button>
                        </div>

                        <button type="button" class="btn-secondary-tool" onclick="fitToWidth()" title="Penuhkan Lebar Halaman">↔️ Fit Lebar</button>
                        <button type="button" class="btn-secondary-tool" id="btnToggleMode" onclick="toggleViewMode()" title="Ubah Mode Tampilan">📑 Semua Hal</button>
                        <button type="button" class="btn-secondary-tool" id="btnFullscreen" onclick="toggleFullscreen()" title="Tampilan Layar Penuh">⛶ Fullscreen</button>

                        <a id="btnDownloadDoc" href="<?= htmlspecialchars($docsPayload[0]['download_url']) ?>" class="btn-download-pdf">
                            📥 Unduh PDF
                        </a>
                    </div>
                </div>

                <div class="pdf-scroll-area" id="pdfScrollArea">
                    <div class="viewer-status" id="viewerStatus">⏳ Sedang membuka dokumen jadwal...</div>
                </div>

                <div class="bottom-page-bar" id="bottomPageBar" style="display: none;">
                    <button type="button" class="btn-page-nav" id="btnPrevBottom" onclick="prevPage()">◀ Halaman Sebelumnya</button>
                    <span class="bottom-page-text" id="bottomPageLabel">Halaman 1 dari 1</span>
                    <button type="button" class="btn-page-nav" id="btnNextBottom" onclick="nextPage()">Halaman Berikutnya ▶</button>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                📅 Belum ada dokumen <strong>Jadwal Pos Pelayanan</strong> yang diunggah oleh Administrator.
            </div>
        <?php endif; ?>
    </div>

    <script>
        const JADWAL_DOCS = <?= json_encode($docsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        if (typeof pdfjsLib !== 'undefined') {
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }

        let currentDocIndex = 0;
        let currentPdf = null;
        let currentPage = 1;
        let currentScale = 1.0;
        let viewMode = 'single'; // 'single' = Full Per Halaman (Default), 'all' = Semua Halaman
        let currentRenderToken = 0;

        const MIN_SCALE = 0.5;
        const MAX_SCALE = 3.5;
        const ZOOM_STEP = 0.2;

        function updateControlsUI() {
            const pct = Math.round(currentScale * 100);
            const label = document.getElementById('zoomPercent');
            const btnOut = document.getElementById('btnZoomOut');
            const btnIn = document.getElementById('btnZoomIn');
            if (label) label.innerText = pct + '%';
            if (btnOut) btnOut.disabled = currentScale <= MIN_SCALE + 0.01;
            if (btnIn) btnIn.disabled = currentScale >= MAX_SCALE - 0.01;

            const totalPages = currentPdf ? currentPdf.numPages : 1;
            const isSingle = (viewMode === 'single');

            const pageNavGroup = document.getElementById('pageNavGroup');
            const bottomBar = document.getElementById('bottomPageBar');
            const btnMode = document.getElementById('btnToggleMode');

            if (pageNavGroup) pageNavGroup.style.display = isSingle ? 'inline-flex' : 'none';
            if (bottomBar) bottomBar.style.display = (isSingle && totalPages > 1) ? 'flex' : 'none';
            if (btnMode) btnMode.innerHTML = isSingle ? '📑 Semua Hal' : '📄 Per Halaman';

            const prevDisabled = currentPage <= 1;
            const nextDisabled = currentPage >= totalPages;

            ['btnPrevPage', 'btnPrevBottom'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.disabled = prevDisabled;
            });
            ['btnNextPage', 'btnNextBottom'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.disabled = nextDisabled;
            });

            const pageSelect = document.getElementById('pageSelect');
            if (pageSelect && pageSelect.value != currentPage) {
                pageSelect.value = currentPage;
            }

            const bottomLabel = document.getElementById('bottomPageLabel');
            if (bottomLabel) {
                bottomLabel.innerText = 'Halaman ' + currentPage + ' dari ' + totalPages;
            }
        }

        async function renderSinglePageToContainer(pageNum, container, token, outputScale) {
            const page = await currentPdf.getPage(pageNum);
            if (token !== currentRenderToken) return;

            const viewport = page.getViewport({ scale: currentScale });

            const wrapper = document.createElement('div');
            wrapper.className = 'pdf-page-wrapper';
            wrapper.style.width = Math.floor(viewport.width) + 'px';
            wrapper.style.height = Math.floor(viewport.height) + 'px';

            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = Math.floor(viewport.width) + 'px';
            canvas.style.height = Math.floor(viewport.height) + 'px';

            wrapper.appendChild(canvas);
            container.appendChild(wrapper);

            const transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;
            await page.render({
                canvasContext: ctx,
                transform: transform,
                viewport: viewport
            }).promise;
        }

        async function renderView() {
            if (!currentPdf) return;
            const container = document.getElementById('pdfScrollArea');
            const token = ++currentRenderToken;

            container.innerHTML = '';
            updateControlsUI();

            const outputScale = window.devicePixelRatio || 1;

            if (viewMode === 'single') {
                await renderSinglePageToContainer(currentPage, container, token, outputScale);
                container.scrollTop = 0;
                container.scrollLeft = 0;
            } else {
                for (let pageNum = 1; pageNum <= currentPdf.numPages; pageNum++) {
                    if (token !== currentRenderToken) return;
                    await renderSinglePageToContainer(pageNum, container, token, outputScale);
                }
            }
        }

        async function fitToWidth() {
            if (!currentPdf) return;
            const container = document.getElementById('pdfScrollArea');
            const targetPageNum = viewMode === 'single' ? currentPage : 1;
            const page = await currentPdf.getPage(targetPageNum);
            const unscaledViewport = page.getViewport({ scale: 1.0 });

            // Gunakan hampir 100% lebar area container agar tampil full per halaman
            const availableWidth = Math.max(container.clientWidth - 24, 280);
            const idealScale = availableWidth / unscaledViewport.width;
            currentScale = Math.min(Math.max(idealScale, MIN_SCALE), MAX_SCALE);
            await renderView();
        }

        async function zoomIn() {
            if (!currentPdf || currentScale >= MAX_SCALE) return;
            currentScale = Math.min(MAX_SCALE, +(currentScale + ZOOM_STEP).toFixed(2));
            await renderView();
        }

        async function zoomOut() {
            if (!currentPdf || currentScale <= MIN_SCALE) return;
            currentScale = Math.max(MIN_SCALE, +(currentScale - ZOOM_STEP).toFixed(2));
            await renderView();
        }

        async function prevPage() {
            if (!currentPdf || currentPage <= 1) return;
            currentPage--;
            await renderView();
        }

        async function nextPage() {
            if (!currentPdf || currentPage >= currentPdf.numPages) return;
            currentPage++;
            await renderView();
        }

        async function goToPage(pageNum) {
            if (!currentPdf) return;
            const num = parseInt(pageNum, 10);
            if (num >= 1 && num <= currentPdf.numPages) {
                currentPage = num;
                await renderView();
            }
        }

        async function toggleViewMode() {
            if (!currentPdf) return;
            viewMode = (viewMode === 'single') ? 'all' : 'single';
            await renderView();
        }

        function toggleFullscreen() {
            const shell = document.getElementById('viewerShell');
            const btn = document.getElementById('btnFullscreen');
            if (!shell) return;

            if (!document.fullscreenElement && !shell.classList.contains('is-fullscreen')) {
                if (shell.requestFullscreen) {
                    shell.requestFullscreen().catch(() => {
                        shell.classList.add('is-fullscreen');
                    });
                } else {
                    shell.classList.add('is-fullscreen');
                }
                if (btn) btn.innerHTML = '✖ Tutup Fullscreen';
            } else {
                if (document.fullscreenElement && document.exitFullscreen) {
                    document.exitFullscreen();
                }
                shell.classList.remove('is-fullscreen');
                if (btn) btn.innerHTML = '⛶ Fullscreen';
            }
            setTimeout(() => { if (currentPdf) fitToWidth(); }, 180);
        }

        document.addEventListener('fullscreenchange', () => {
            const shell = document.getElementById('viewerShell');
            const btn = document.getElementById('btnFullscreen');
            if (!document.fullscreenElement && shell) {
                shell.classList.remove('is-fullscreen');
                if (btn) btn.innerHTML = '⛶ Fullscreen';
                setTimeout(() => { if (currentPdf) fitToWidth(); }, 150);
            }
        });

        async function loadDocument(index) {
            if (!JADWAL_DOCS || !JADWAL_DOCS[index]) return;
            currentDocIndex = index;
            currentPage = 1;
            const doc = JADWAL_DOCS[index];

            const metaInfo = document.getElementById('docMetaInfo');
            const btnDownload = document.getElementById('btnDownloadDoc');
            const container = document.getElementById('pdfScrollArea');
            const pageSelect = document.getElementById('pageSelect');

            if (metaInfo) metaInfo.innerText = doc.waktu + ' • ' + doc.ukuran;
            if (btnDownload) {
                btnDownload.href = doc.download_url;
                btnDownload.innerHTML = '📥 Unduh ' + (doc.ext ? doc.ext.toUpperCase() : 'File');
            }

            if (doc.ext !== 'pdf') {
                currentPdf = null;
                container.innerHTML = `
                    <div class="viewer-status">
                        <p style="margin-top:0;">File ini berformat <strong>.${doc.ext.toUpperCase()}</strong> (bukan PDF).</p>
                        <p style="margin-bottom:0;">Silakan klik tombol <strong>Unduh</strong> di kanan atas untuk membuka file.</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = '<div class="viewer-status">⏳ Sedang membuka dokumen PDF...</div>';

            try {
                const loadingTask = pdfjsLib.getDocument(doc.view_url);
                currentPdf = await loadingTask.promise;

                if (pageSelect) {
                    pageSelect.innerHTML = '';
                    for (let i = 1; i <= currentPdf.numPages; i++) {
                        const opt = document.createElement('option');
                        opt.value = i;
                        opt.textContent = 'Hal ' + i + ' / ' + currentPdf.numPages;
                        pageSelect.appendChild(opt);
                    }
                }

                await fitToWidth();
            } catch (err) {
                console.error('Gagal memuat PDF:', err);
                container.innerHTML = `
                    <div class="viewer-status">
                        <p style="margin-top:0; color:#dc2626;">⚠️ Tidak dapat menampilkan pratinjau PDF secara langsung.</p>
                        <a href="${doc.download_url}" class="btn-download-pdf" style="margin-top:8px;">📥 Unduh PDF Sekarang</a>
                    </div>
                `;
            }
        }

        function selectDocument(index) {
            loadDocument(parseInt(index, 10));
        }

        // Ctrl + Scroll Wheel untuk Zoom In / Zoom Out
        const scrollArea = document.getElementById('pdfScrollArea');
        if (scrollArea) {
            scrollArea.addEventListener('wheel', function(e) {
                if (e.ctrlKey && currentPdf) {
                    e.preventDefault();
                    if (e.deltaY < 0) zoomIn();
                    else zoomOut();
                }
            }, { passive: false });
        }

        // Panah Kiri / Kanan keyboard untuk ganti halaman
        document.addEventListener('keydown', function(e) {
            if (!currentPdf || viewMode !== 'single') return;
            if (['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;
            if (e.key === 'ArrowLeft') prevPage();
            else if (e.key === 'ArrowRight') nextPage();
        });

        // Sesuaikan ulang lebar otomatis saat ukuran layar berubah
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (currentPdf) fitToWidth();
            }, 220);
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleBtn = document.getElementById('desktop-toggle-btn');

            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('show');
                toggleBtn.innerHTML = sidebar.classList.contains('mobile-open') ? '' : '☰';
            } else {
                sidebar.classList.toggle('collapsed');
                toggleBtn.innerHTML = '☰';
                setTimeout(() => { if (currentPdf) fitToWidth(); }, 320);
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

        window.addEventListener('DOMContentLoaded', () => {
            if (localStorage.getItem('admin_theme') === 'dark') {
                document.body.classList.add('dark-mode');
                updateDarkModeButton(true);
            }
            if (JADWAL_DOCS && JADWAL_DOCS.length > 0) {
                loadDocument(0);
            }
        });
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