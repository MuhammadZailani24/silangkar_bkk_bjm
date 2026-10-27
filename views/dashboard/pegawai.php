<?php
// File: views/pegawai/dashboard.php (atau nama file Anda)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- PENTING: Meta Viewport agar tampilan responsif di perangkat mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pegawai - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; }
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; transition: background 0.3s ease, color 0.3s ease; }
        
        .header-bar { background: #ffffff; padding: 20px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-top: 5px solid #065f46; transition: all 0.4s ease; }
        .header-bar h2 { color: #064e3b; margin: 0; font-size: 24px; }
        .header-info { display: flex; flex-direction: column; gap: 5px; }
        
        .logout-btn { background: #b91c1c; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; transition: opacity 0.3s; text-align: center; }
        .logout-btn:hover { opacity: 0.85; }
        .profile-btn { background: #0d9488; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; margin-right: 5px; transition: opacity 0.3s; text-align: center; }
        .profile-btn:hover { opacity: 0.85; }
        
        .btn-dark-mode {
            background: #047857; color: white; border: none; padding: 8px 15px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; justify-content: center; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; margin-right: 5px;
        }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-1px); }

        .content { margin-top: 20px; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        
        /* Grid Kategori */
        .category-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .cat-card { 
            background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); text-align: center; border-top: 5px solid #0d9488; 
            transition: all 0.4s ease;
        }
        .cat-card:hover { 
            background-color: #f0fdfa !important; 
            transform: translateY(-5px); 
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.12); 
        }
        .cat-card h4 { color: #064e3b; margin: 0 0 15px 0; font-size: 18px; }
        .btn-cat { background: #0d9488; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; display: inline-block; margin: 3px; transition: background 0.3s; }
        .btn-cat:hover { background: #0f766e; }
        
        .kategori-title { color: #064e3b; border-bottom: 3px solid #0d9488; padding-bottom: 5px; margin-top: 35px; display: inline-block; font-size: 18px; }
        
        /* Responsive Table Wrapper */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); }
        
        table { width: 100%; border-collapse: collapse; background: white; border-top: 5px solid #065f46; min-width: 600px; /* Minimal lebar agar tidak berantakan */ }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(0,0,0,0.05); font-size: 14px; }
        th { background: #f8fafc; color: #064e3b; font-weight: 600; white-space: nowrap; }
        tr:hover { background-color: #f4f9f6; }

        .clock-display { font-weight: bold; color: #064e3b; font-size: 14px; margin-bottom: 8px; }
        .badge-wilayah { background: #0d9488; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px; margin-left: 5px; display: inline-block; }
        .btn-detail { background: #0284c7; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; transition: opacity 0.3s; display: inline-block; white-space: nowrap; }
        .btn-detail:hover { opacity: 0.85; }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            body { padding: 12px; }
            .header-bar { flex-direction: column; align-items: stretch; text-align: left; gap: 15px; padding: 15px; }
            .header-bar h2 { font-size: 20px; }
            .header-bar > div:last-child { text-align: left !important; }
            
            .header-action-buttons { display: flex; flex-direction: column; gap: 8px; width: 100%; margin-top: 10px; }
            .btn-dark-mode, .profile-btn, .logout-btn { width: 100%; margin: 0; }
            
            .btn-cat { display: block; width: 100%; margin: 6px 0; }
            .category-grid { grid-template-columns: 1fr; gap: 15px; }
            
            .badge-wilayah { margin-left: 0; margin-top: 5px; }
            .clock-display { font-size: 13px; border-bottom: 1px solid rgba(0,0,0,0.05); padding-bottom: 8px; }
        }

        /* ================================================= */
        /* CSS MODE GELAP (DARK MODE)                        */
        /* ================================================= */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .header-bar { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .header-bar h2, body.dark-mode .kategori-title, body.dark-mode .clock-display { color: #34d399 !important; }
        body.dark-mode .cat-card { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .cat-card h4 { color: #34d399 !important; }
        body.dark-mode table { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode th { background-color: #111827 !important; color: #34d399 !important; border-bottom-color: #334155 !important; }
        body.dark-mode td { color: #cbd5e1 !important; border-bottom-color: #334155 !important; }
        body.dark-mode tr:hover { background-color: rgba(255,255,255,0.03) !important; }
        body.dark-mode h3 { color: #f8fafc !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
        
        @media (max-width: 768px) {
            body.dark-mode .clock-display { border-bottom-color: rgba(255,255,255,0.1); }
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <div class="header-info">
            <h2>Portal Pegawai - SILANGKAR</h2>
            <p style="margin: 0; color: #0d9488; font-weight: bold;">
                Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?> 
                <span class="badge-wilayah">📍 <?= htmlspecialchars($_SESSION['nama_wilayah']) ?></span>
            </p>
        </div>
        <div style="text-align: right;">
            <div id="realtime-clock" class="clock-display">Memuat Waktu...</div>
            <div class="header-action-buttons">
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                <a href="<?= BASE_URL ?>/profile" class="profile-btn">Atur Profil</a>
                <a href="<?= BASE_URL ?>/logout" class="logout-btn">Logout</a>
            </div>
        </div>
    </div>

    <div class="content">
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <h3 style="color: #064e3b; margin-bottom: 15px;">Pilih Kategori Input Laporan</h3>
        
        <div class="category-grid">
            <div class="cat-card">
                <h4>COP</h4>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('COP') ?>" class="btn-cat">Input Laporan COP</a>
            </div>
            <div class="cat-card">
                <h4>PHQC 14+</h4>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('PHQC 14+') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-cat">Dalam Kota</a>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('PHQC 14+') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-cat">Luar Kota</a>
            </div>
            <div class="cat-card">
                <h4>Sanitasi Kapal</h4>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('Sanitasi Kapal') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-cat">Dalam Kota</a>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('Sanitasi Kapal') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-cat">Luar Kota</a>
            </div>
            <div class="cat-card">
                <h4>SP3K</h4>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SP3K') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-cat">Dalam Kota</a>
                <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SP3K') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-cat">Luar Kota</a>
            </div>
        </div>

        <h3 style="color: #064e3b;">Riwayat Laporan Anda (Dipisah Per Kategori)</h3>
        
        <?php
        global $pdo;
        require_once __DIR__ . '/../../src/Models/Report.php';
        require_once __DIR__ . '/../../src/Controllers/ReportController.php';
        
        $reports = Report::getByWilayah($pdo, $_SESSION['id_wilayah']);
        
        // Grouping berdasarkan Kategori
        $grouped = [];
        foreach($reports as $r) {
            $grouped[$r->kategori_laporan][] = $r;
        }

        if (count($grouped) > 0):
            foreach($grouped as $kategori => $items):
        ?>
            <h4 class="kategori-title">Kategori: <?= htmlspecialchars($kategori) ?></h4>
            <!-- Wrapper Responsive Table -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Sub Kategori</th>
                            <th>Waktu Pemeriksaan</th>
                            <th>Waktu Upload</th>
                            <th>Aksi Manajemen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row->sub_kategori) ?></strong></td>
                            <td><?= htmlspecialchars($row->tanggal_pemeriksaan) ?> (<?= htmlspecialchars($row->jam_pemeriksaan) ?>)</td>
                            <td><?= ReportController::formatIndoDateTime($row->waktu_upload) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/detail-report?id=<?= $row->id_report ?>" class="btn-detail">Kelola / Ubah Berkas</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; else: ?>
            <div style="text-align: center; color: #64748b; margin-top: 30px; font-size: 16px;">
                Belum ada laporan yang diunggah.
            </div>
        <?php endif; ?>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            let timeString = now.toLocaleDateString('id-ID', options).replace(/\./g, ':');
            document.getElementById('realtime-clock').innerText = timeString + ' WITA';
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Dark Mode Logic yang sinkron dengan sistem admin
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