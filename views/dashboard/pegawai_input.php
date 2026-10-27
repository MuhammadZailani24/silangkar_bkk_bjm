<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Laporan - SILANGKAR</title>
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
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        .top-header h2 { color: #064e3b; margin: 0 0 5px 0; font-size: 26px; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; }

        .btn-dark-mode { background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
        .card-modul { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); text-align: center; padding: 25px; transition: all 0.4s ease; border-top: 5px solid #0d9488; cursor: pointer; position: relative; }
        .card-modul:hover { background-color: #f0fdfa !important; transform: translateY(-7px); box-shadow: 0 12px 25px rgba(13, 148, 136, 0.12); }
        .card-modul img { width: 90px; height: 90px; object-fit: contain; margin-bottom: 15px; transition: transform 0.4s; }
        .card-modul:hover img { transform: scale(1.08); }
        .card-modul h3 { color: #064e3b; margin: 10px 0 5px 0; font-size: 20px; }
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.4; }
        .subtitle { color: #0d9488; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; display: block; }
        
        .wilayah-options { display: none; margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(0,0,0,0.08); animation: fadeIn 0.3s ease; }
        .card-modul.active .wilayah-options { display: block; }
        .btn-wilayah { background: #0d9488; color: white; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; margin: 3px; transition: background 0.3s; width: calc(50% - 10px); }
        .btn-wilayah:hover { background: #0f766e; }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }
            .main-content { padding: 15px; }
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header h2 { font-size: 22px; margin-top: 5px; }
            .top-header p { font-size: 13px; }
            .grid-container { grid-template-columns: 1fr; gap: 15px; }
            .btn-dark-mode { width: 100%; justify-content: center; }
            .btn-wilayah { width: 100%; margin: 5px 0; }
        }

        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h2 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #cbd5e1 !important; }
        body.dark-mode .card-modul { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .card-modul h3 { color: #34d399 !important; }
        body.dark-mode .card-modul p { color: #cbd5e1 !important; }
        body.dark-mode .wilayah-options { border-top-color: #334155 !important; }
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
                <a href="<?= BASE_URL ?>/pegawai-input" class="active">
                    <span class="nav-icon">📤</span>
                    <span class="nav-text">Input Laporan</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history">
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
                    <h2>Modul Input Laporan Pemeriksaan</h2>
                    <p>Klik kartu kategori di bawah ini untuk memilih dan mengunggah dokumen pemeriksaan.</p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <div class="grid-container">
            <!-- COP -->
            <div class="card-modul" onclick="toggleWilayah(event, this)">
                <span class="subtitle">Kategori Utama</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_cop.webp" alt="COP">
                <h3>COP</h3>
                <p>Certificate of Pratique<br>Klik untuk memilih Wilayah Kerja</p>
                <div class="wilayah-options">
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('COP') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">NON RPL</a>
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('COP') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">RPL</a>
                </div>
            </div>

            <!-- PHQC 14+ -->
            <div class="card-modul" onclick="toggleWilayah(event, this)">
                <span class="subtitle">Kategori Utama</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_phqc14+.webp" alt="PHQC 14+">
                <h3>PHQC 14+</h3>
                <p>Port Health Quarantine Clearance<br>Klik untuk memilih Wilayah Kerja</p>
                <div class="wilayah-options">
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('PHQC 14+') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">NON RPL</a>
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('PHQC 14+') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">RPL</a>
                </div>
            </div>

            <!-- SSCEC -->
            <div class="card-modul" onclick="toggleWilayah(event, this)">
                <span class="subtitle">Kategori Utama</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_sscec.webp" alt="SSCEC">
                <h3>SSCEC</h3>
                <p>Ship Sanitation Control Exemption<br>Klik untuk memilih Wilayah Kerja</p>
                <div class="wilayah-options">
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SSCEC') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">NON RPL</a>
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SSCEC') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">RPL</a>
                </div>
            </div>

            <!-- SSCC -->
            <div class="card-modul" onclick="toggleWilayah(event, this)">
                <span class="subtitle">Kategori Utama</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_sscc.webp" alt="SSCC">
                <h3>SSCC</h3>
                <p>Ship Sanitation Control Certificate<br>Klik untuk memilih Wilayah Kerja</p>
                <div class="wilayah-options">
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SSCC') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">NON RPL</a>
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SSCC') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">RPL</a>
                </div>
            </div>

            <!-- SP3K -->
            <div class="card-modul" onclick="toggleWilayah(event, this)">
                <span class="subtitle">Kategori Utama</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_sp3k.webp" alt="SP3K">
                <h3>SP3K</h3>
                <p>Sertifikat Pengawasan Obat & Alat<br>Klik untuk memilih Wilayah Kerja</p>
                <div class="wilayah-options">
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SP3K') ?>&sub=<?= urlencode('Dalam Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">NON RPL</a>
                    <a href="<?= BASE_URL ?>/form-input?kategori=<?= urlencode('SP3K') ?>&sub=<?= urlencode('Luar Kota') ?>" class="btn-wilayah" onclick="event.stopPropagation()">RPL</a>
                </div>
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

        function toggleWilayah(event, element) {
            const cards = document.getElementsByClassName('card-modul');
            for(let c of cards) {
                if(c !== element) c.classList.remove('active');
            }
            element.classList.toggle('active');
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