<?php
/** @var array $reports */
/** @var string $kategori */
$kategori =$kategori ?? 'COP';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$subKategori =$_GET['sub'] ?? null;
$wilker =$_GET['wilker'] ?? null; 
$tahun =$_GET['tahun'] ?? null;
$bulan =$_GET['bulan'] ?? null;
$tanggal =$_GET['tanggal'] ?? null;
$pegawai =$_GET['pegawai'] ?? null;

$groupedData = [];$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

if (!empty($reports)) {
    usort($reports, function($a,$b) {
        $tglA = !empty($a->tanggal_pemeriksaan) ? $a->tanggal_pemeriksaan : date('Y-m-d', strtotime($a->waktu_upload));
        $tglB = !empty($b->tanggal_pemeriksaan) ? $b->tanggal_pemeriksaan : date('Y-m-d', strtotime($b->waktu_upload));
        if ($tglA ==$tglB) {
            return strtotime($b->waktu_upload) - strtotime($a->waktu_upload);
        }
        return strtotime($tglB) - strtotime($tglA);
    });

    foreach ($reports as $row) {$sub = !empty($row->sub_kategori) ?$row->sub_kategori : 'Dalam Kota';
        $w_name = !empty($row->nama_wilayah) ? $row->nama_wilayah : 'Kantor Induk';$tgl_acuan = !empty($row->tanggal_pemeriksaan) ?$row->tanggal_pemeriksaan : date('Y-m-d', strtotime($row->waktu_upload));$timestamp = strtotime($tgl_acuan);$y = date('Y', $timestamp);$m = date('m', $timestamp);$m_name = $bulanIndo[$m];
        $d = date('d-m-Y',$timestamp);
        $p_name =$row->nama_lengkap;
        
        if (!$subKategori) {
            $groupedData[$sub] = true;
        } elseif ($subKategori == $sub && !$wilker) {
            $groupedData[$w_name] = true;
        } elseif ($subKategori == $sub &&$wilker == $w_name && !$tahun) {
            $groupedData[$y] = true;
        } elseif ($subKategori == $sub &&$wilker == $w_name &&$tahun == $y && !$bulan) {
            $groupedData[$m_name] = true;
        } elseif ($subKategori == $sub &&$wilker == $w_name &&$tahun == $y &&$bulan == $m_name && !$tanggal) {
            $groupedData[$d] = true;
        } elseif ($subKategori == $sub &&$wilker == $w_name &&$tahun == $y &&$bulan == $m_name &&$tanggal == $d && !$pegawai) {
            $groupedData[$p_name] = true;
        } elseif ($subKategori ==$sub && $wilker ==$w_name && $tahun ==$y && $bulan ==$m_name && $tanggal ==$d && $pegawai ==$p_name) {
            $groupedData[] =$row;
        }
    }

    if (!$subKategori && !empty($groupedData)) {
        ksort($groupedData);
    }
}

$backUrl = BASE_URL . "/admin-category?kategori=" . urlencode($kategori);

if ($pegawai) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan) . "&tanggal=" . urlencode($tanggal);
} elseif ($tanggal) {$backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan);
} elseif ($bulan) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun);
} elseif ($tahun) {$backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker);
} elseif ($wilker) {
    $backUrl .= "&sub=" . urlencode($subKategori);
} else {
    $backUrl = BASE_URL . "/dashboard-admin";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Arsip Kategori <?= htmlspecialchars($kategori) ?> - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; }
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; min-height: 100vh; overflow-x: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        .sidebar { width: 280px; background: #065f46; color: white; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; position: sticky; top: 0; height: 100vh; overflow-y: auto; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.05); }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar.collapsed { width: 70px; }
        
        .sidebar-header { padding: 0px 15px 15px 15px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; }
        .sidebar-brand { display: flex; flex-direction: column; align-items: center; gap: 0px; width: 100%; margin-top: 0px; }
        .sidebar-brand img { width: 200px; height: 200px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); margin-top: -25px; margin-bottom: -35px; }
        .sidebar-brand h2 { font-size: 16px; margin: 0; color: #ecfdf5; letter-spacing: 0.5px; z-index: 2; }
        
        .sidebar.collapsed .sidebar-brand h2, .sidebar.collapsed .sidebar-profile, .sidebar.collapsed .nav-text, .sidebar.collapsed .clock-box, .sidebar.collapsed .footer-btns { display: none; }
        .sidebar.collapsed .sidebar-brand img { width: 35px; height: 35px; margin-top: 15px; margin-bottom: 0px; }

        .toggle-btn { position: absolute; top: 12px; right: 12px; background: #047857; border: none; color: white; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; z-index: 10; }
        .toggle-btn:hover { background: #10b981; }

        .sidebar-profile { padding: 15px 20px; background: rgba(0,0,0,0.15); border-bottom: 1px solid rgba(255,255,255,0.1); text-align: center; }
        .sidebar-profile p { margin: 0; font-size: 13px; color: #a7f3d0; }
        .sidebar-profile h4 { margin: 3px 0 0 0; font-size: 15px; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sidebar-menu { padding: 15px 0; flex: 1; overflow-y: auto; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-size: 14px; font-weight: 500; transition: background 0.2s, color 0.2s; white-space: nowrap; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #047857; color: white; }
        .sidebar-menu span.nav-icon { font-size: 18px; margin-right: 15px; min-width: 20px; text-align: center; }

        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .clock-box { font-size: 12px; color: #a7f3d0; margin-bottom: 12px; font-weight: bold; text-align: center; }
        .btn-action { display: block; text-align: center; padding: 8px; border-radius: 6px; font-size: 13px; font-weight: bold; text-decoration: none; margin-bottom: 8px; white-space: nowrap; }
        .btn-profile { background: #047857; color: white; }
        .btn-profile:hover { background: #059669; }
        .btn-logout { background: #b91c1c; color: white; }

        .main-content { flex: 1; padding: 30px; overflow-y: auto; background: transparent; min-height: 100vh; box-sizing: border-box; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        
        .top-header h2 { color: #064e3b; margin: 0; font-size: 24px; }
        .top-header p { margin: 5px 0 0 0; color: #475569; font-size: 14px; }
        
        .btn-dark-mode { background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .back-btn { background: #64748b; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block; white-space: nowrap; }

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
        
        .grid-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .card-wrapper { display: flex; flex-direction: column; gap: 0; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); overflow: hidden; border-top: 5px solid #0d9488; }
        
        .card-nav { padding: 25px; text-align: center; text-decoration: none; display: block; transition: all 0.4s ease; background: white; }
        .card-nav:hover { background-color: #f0fdfa !important; }
        .card-nav h3 { color: #064e3b; margin: 0; font-size: 20px; }
        .card-nav span { color: #0d9488; font-size: 11px; text-transform: uppercase; font-weight: bold; display: block; margin-bottom: 10px; }

        .export-actions { display: flex; gap: 10px; justify-content: center; margin-top: 10px; }
        .btn-export { flex: 1; text-align: center; padding: 10px; border-radius: 8px; font-size: 13px; font-weight: bold; text-decoration: none; color: white; display: inline-flex; justify-content: center; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); transition: transform 0.2s, opacity 0.2s; border: none; cursor: pointer; }
        .btn-export:hover { transform: translateY(-2px); opacity: 0.9; }
        .btn-pdf { background-color: #dc2626; }
        .btn-excel { background-color: #16a34a; }

        .list-vertical { display: flex; flex-direction: column; gap: 12px; }
        .card-list-date { background: white; border-left: 5px solid #10b981; padding: 18px 20px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; text-decoration: none; color: #1e293b; box-shadow: 0 4px 15px rgba(0,0,0,0.04); transition: all 0.4s ease; }
        .card-list-date:hover { background: #dcfce7 !important; transform: translateX(5px); }
        .card-list-date .date-text { font-size: 16px; font-weight: bold; display: flex; align-items: center; gap: 10px; color: #064e3b; }
        .card-list-date .date-arrow { color: #10b981; font-weight: bold; font-size: 16px; white-space: nowrap; }

        .grid-folder { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .card-folder { background: white; border: 1px solid rgba(0,0,0,0.05); border-top: 5px solid #065f46; border-radius: 12px; padding: 25px 20px; text-align: center; text-decoration: none; color: #334155; transition: all 0.4s ease; display: flex; flex-direction: column; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); }
        .card-folder:hover { background: #f4fbf7 !important; border-color: #10b981; transform: translateY(-5px); }
        .card-folder .icon { font-size: 40px; }
        .card-folder .name { font-weight: bold; font-size: 15px; color: #064e3b; word-break: break-all; }

        .grid-history { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px; margin-top: 15px; }
        .history-card { background: white; border: 1px solid rgba(0,0,0,0.05); border-radius: 10px; padding: 20px; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-left: 5px solid #0284c7; transition: all 0.4s ease; }
        .history-card:hover { background-color: #f0f9ff !important; transform: translateY(-3px); }
        
        .badge-admin { background: #e0f2fe; color: #0369a1; font-size: 11px; padding: 4px 8px; border-radius: 6px; font-weight: bold; position: absolute; top: 15px; right: 15px; }
        .doc-title { font-size: 16px; color: #064e3b; margin: 0 0 10px 0; padding-right: 90px; word-break: break-all; }
        .doc-meta { font-size: 13px; color: #475569; margin: 0 0 15px 0; line-height: 1.5; }
        .action-group { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-detail { background: #0284c7; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; }
        .btn-hapus { background: #dc2626; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }

            .main-content { padding: 15px; }
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { justify-content: space-between; align-items: center; }
            .top-header h2 { font-size: 20px; }
            .btn-dark-mode, .back-btn { width: 100%; justify-content: center; text-align: center; }
            .grid-nav, .grid-folder, .grid-history { grid-template-columns: 1fr; }
            .card-list-date { flex-direction: column; align-items: flex-start; gap: 10px; }
            .card-list-date .date-arrow { align-self: flex-end; }
            .export-actions { flex-direction: column; }
        }

        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h2 { color: #f8fafc !important; }
        body.dark-mode .card-nav, body.dark-mode .card-list-date, body.dark-mode .card-folder, body.dark-mode .history-card { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .card-wrapper { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .card-nav h3, body.dark-mode .card-list-date .date-text, body.dark-mode .card-folder .name, body.dark-mode .doc-title { color: #34d399 !important; }
        body.dark-mode .doc-meta { color: #cbd5e1 !important; }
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

    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left" style="display: flex; align-items: center; gap: 15px;">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h2>Manajemen Arsip: <?= htmlspecialchars($kategori) ?></h2>
                    <p>Telusuri laporan pegawai secara terstruktur dan rapi.</p>
                </div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
            </div>
        </div>

        <?php if ($subKategori): ?>
        <div class="search-container">
            <input type="text" id="realtimeSearch" placeholder="Cari Nama Kapal, Pegawai, atau Tanggal (Cth: TB Berkah atau 2026-10)..." autocomplete="off">
            <div id="searchResults" class="search-dropdown">
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$subKategori): ?>
            <!-- TAHAP 1: KATEGORI DENGAN TOMBOL EXPORT FILTER WILAYAH -->
            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $sub_key): ?>
                        <?php 
                            $display_sub = str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub_key); 
                        ?>
                        <div class="card-wrapper">
                            <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($sub_key) ?>" class="card-nav">
                                <span>Kategori Pemeriksaan</span>
                                <h3>📍 <?= htmlspecialchars($display_sub) ?></h3>
                            </a>
                            
                            <!-- FORM EXPORT DENGAN FILTER WILAYAH KERJA -->
                            <div style="background: rgba(0,0,0,0.02); padding: 15px; border-top: 1px solid rgba(0,0,0,0.05); text-align:left;">
                                <span style="display:block; font-size: 13px; font-weight: bold; color: #475569; margin-bottom: 8px;">Cetak Laporan (Selesai & Draft):</span>
                                <form action="<?= BASE_URL ?>/admin-export" method="GET" target="_blank">
                                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                                    <input type="hidden" name="sub" value="<?= htmlspecialchars($sub_key) ?>">
                                    
                                    <select name="id_wilayah" style="width:100%; padding:8px 10px; border-radius:6px; border:1px solid #cbd5e1; margin-bottom: 12px; font-size:13px; color: #333;">
                                        <option value="">-- Semua Wilayah Kerja --</option>
                                        <?php if(!empty($wilayahList)): foreach($wilayahList as$wil): ?>
                                            <option value="<?= $wil['id_wilayah'] ?>"><?= htmlspecialchars($wil['nama_wilayah']) ?></option>
                                        <?php endforeach; endif; ?>
                                    </select>
                                    
                                    <div class="export-actions">
                                        <button type="submit" name="format" value="pdf" class="btn-export btn-pdf">
                                            📄 Cetak PDF
                                        </button>
                                        <button type="submit" name="format" value="excel" class="btn-export btn-excel">
                                            📊 Cetak Excel
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1;">Belum ada arsip laporan yang ditemukan.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$wilker): ?>
            <div class="grid-nav">
                <?php foreach(array_keys($groupedData) as$w): ?>
                    <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($w) ?>" class="card-nav card-wrapper" style="border-top-color: #8b5cf6;">
                        <span style="color: #8b5cf6;">Wilayah Kerja</span>
                        <h3>🏢 <?= htmlspecialchars($w) ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php elseif (!$tahun): ?>
            <div class="grid-nav">
                <?php foreach(array_keys($groupedData) as$y): ?>
                    <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?=$y ?>" class="card-nav card-wrapper" style="border-top-color: #0284c7;">
                        <span style="color: #0284c7;">Tahun Arsip</span>
                        <h3>📅 <?= $y ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php elseif (!$bulan): ?>
            <div class="grid-nav">
                <?php foreach(array_keys($groupedData) as$m): ?>
                    <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($m) ?>" class="card-nav card-wrapper" style="border-top-color: #d97706;">
                        <span style="color: #d97706;">Bulan Arsip</span>
                        <h3>📁 <?= $m ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php elseif (!$tanggal): ?>
            <div class="list-vertical">
                <?php foreach(array_keys($groupedData) as$d): ?>
                    <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?=$tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($d) ?>" class="card-list-date">
                        <div class="date-text">🗓️ Tanggal Arsip: <?= $d ?></div>
                        <div class="date-arrow">Buka Folder Pegawai &rarr;</div>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php elseif (!$pegawai): ?>
            <div class="grid-folder">
                <?php foreach(array_keys($groupedData) as$p): ?>
                    <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($tanggal) ?>&pegawai=<?= urlencode($p) ?>" class="card-folder">
                        <div class="icon">📂</div>
                        <div class="name"><?= htmlspecialchars($p) ?></div>
                        <span style="font-size:11px; color:#64748b; margin-top:-5px;">Lihat Berkas Laporan</span>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-top: 5px solid #065f46;">
                <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid rgba(0,0,0,0.05); padding-bottom: 10px; font-size: 16px;">
                    📂 Arsip Milik: <?= htmlspecialchars($pegawai) ?> pada <?= htmlspecialchars($tanggal) ?>
                </h3>
                <div class="grid-history">
                    <?php if (!empty($groupedData)): ?>
                        <?php foreach($groupedData as$row): ?>
                            <div class="history-card">
                                <span class="badge-admin">Hak Akses Admin</span>

                                <h4 class="doc-title"><?= htmlspecialchars($row->nama_kapal ?: '(Kapal Tanpa Nama)') ?></h4>
                                <p class="doc-meta">
                                    <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($wilker) ?><br>
                                    <strong>Sub:</strong> <?= htmlspecialchars(str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $row->sub_kategori)) ?><br>
                                    <strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($row->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($row->jam_pemeriksaan ?? '-') ?>)
                                </p>
                                
                                <div class="action-group">
                                    <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $row->id_report ?>&kategori=<?= urlencode($kategori) ?>" class="btn-detail">Periksa & Kelola Berkas</a>
                                    <a href="<?= BASE_URL ?>/admin-delete-report?id=<?= $row->id_report ?>" class="btn-hapus" onclick="return confirm('Peringatan Admin: Apakah Anda yakin ingin menghapus laporan ini beserta semua file fisiknya?')">Hapus Laporan</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #64748b; margin-top: 10px;">Laporan tidak ditemukan atau sudah dihapus.</p>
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
                    const sub = '<?= isset($subKategori) ? urlencode($subKategori) : '' ?>'; 
                    const url = `<?= BASE_URL ?>/search-reports-api?kategori=${kategori}&sub=${sub}&keyword=${encodeURIComponent(keyword)}`;
                    
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(res => res.json())
                        .then(data => {
                            searchResults.innerHTML = '';
                            
                            if (data.length > 0) {
                                data.forEach(item => {
                                    const a = document.createElement('a');
                                    a.href = `<?= BASE_URL ?>/admin-detail-report?id=${item.id_report}`;
                                    a.className = 'search-item';
                                    
                                    const title = document.createElement('div');
                                    title.className = 'search-item-title';
                                    title.innerHTML = `🚢 ${item.nama_kapal || '(Tanpa Nama Kapal)'}`;
                                    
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