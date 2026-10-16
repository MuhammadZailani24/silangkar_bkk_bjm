<?php
// File: views/pegawai/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../src/Models/Report.php';
global $pdo;

$notifications = [];
if (isset($pdo) && isset($_SESSION['id_user'])) {
    // Hanya mengambil notifikasi yang belum dibaca (unread) agar hilang real-time setelah diupload
    $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? AND status = 'unread' ORDER BY waktu DESC");
    $stmtNotif->execute([$_SESSION['id_user']]);
    $notifications = $stmtNotif->fetchAll();
}

// Mengambil list laporan Draft milik user login
$user_drafts = [];
if (isset($pdo) && isset($_SESSION['id_user'])) {
    $user_drafts = Report::getDraftsByUser($pdo, $_SESSION['id_user']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- PENTING: Meta Viewport agar tampilan merespons ukuran layar HP (Mobile-Friendly) -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Pegawai - SILANGKAR</title>
    <style>
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; height: 100vh; overflow: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        /* Overlay untuk Sidebar di Mobile */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* Sidebar Styling Tema Hijau Kesehatan */
        .sidebar { width: 280px; background: #065f46; color: white; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; position: relative; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.05); }
        .sidebar.collapsed { width: 70px; }
        
        /* Header Sidebar */
        .sidebar-header { 
            padding: 0px 15px 15px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1); 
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
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); 
            margin-top: -25px; 
            margin-bottom: -35px; 
        }
        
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
        .btn-logout { background: #b91c1c; color: white; }

        /* Main Content Styling */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; background: transparent; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        .top-header h1 { color: #064e3b; margin: 0 0 5px 0; font-size: 26px; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; }

        .btn-dark-mode { background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; }

        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }

        /* Kotak Notifikasi dari Admin */
        .notification-box { background: #fffbeb; border-left: 5px solid #f59e0b; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .notification-box h4 { color: #b45309; margin: 0 0 8px 0; font-size: 16px; }
        .notification-box p { color: #78350f; margin: 0 0 12px 0; font-size: 14px; line-height: 1.5; }
        .notification-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; border-top: 1px solid #fde68a; padding-top: 12px; flex-wrap: wrap; gap: 10px; }
        .notification-time { font-size: 11px; color: #92400e; }
        .btn-reupload { background: #d97706; color: white; padding: 7px 15px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-flex; align-items: center; gap: 6px; }

        .section-title { color: #064e3b; font-size: 18px; margin: 0 0 15px 0; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; }

        /* Grid Kartu Menu Utama */
        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 35px; }
        .card-modul { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); text-align: center; padding: 25px; transition: all 0.4s ease; border-top: 5px solid #0d9488; text-decoration: none; display: block; }
        .card-modul img { width: 100px; height: 100px; object-fit: contain; margin-bottom: 15px; transition: transform 0.4s; }
        .card-modul h3 { color: #064e3b; margin: 10px 0 5px 0; font-size: 20px; }
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.4; }
        .subtitle { color: #0d9488; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; display: block; }

        /* Informasi Kantor Card */
        .info-kantor-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-left: 5px solid #065f46; margin-top: 20px; transition: all 0.4s ease; }
        .info-kantor-card h4 { color: #064e3b; margin-top: 0; margin-bottom: 10px; font-size: 18px; }
        .info-kantor-card p { color: #475569; font-size: 14px; line-height: 1.6; margin-bottom: 15px; }
        .info-meta { display: flex; gap: 25px; font-size: 13px; color: #475569; flex-wrap: wrap; }

        /* DARK MODE STYLES */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h1, body.dark-mode .section-title { color: #f8fafc !important; }
        body.dark-mode .card-modul, body.dark-mode .info-kantor-card, body.dark-mode .draft-card-item { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .card-modul h3, body.dark-mode .info-kantor-card h4 { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .info-kantor-card p, body.dark-mode .info-meta { color: #cbd5e1 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            /* Tampilkan tombol menu mobile */
            .mobile-toggle-btn { display: inline-block; }
            
            /* Sidebar bersembunyi di luar layar (slide-in) */
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            
            /* Ubah fungsi tombol tutup di sidebar saat mobile */
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }

            /* Sesuaikan padding konten utama */
            .main-content { padding: 15px; }
            
            /* Tata Letak Header Mobile */
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { flex-direction: row; justify-content: space-between; align-items: flex-start; }
            .top-header h1 { font-size: 22px; margin-top: 5px; }
            .top-header p { font-size: 13px; }
            
            /* Pastikan elemen grid menjadi 1 kolom yang rapi ke bawah */
            .grid-container { grid-template-columns: 1fr; gap: 15px; }
            
            /* Ubah arah elemen di dalam kartu (Tombol aksi draf & notif menjadi menyamping/penuh) */
            .notification-footer { flex-direction: column; align-items: stretch; gap: 10px; text-align: center; }
            .btn-reupload { justify-content: center; width: 100%; box-sizing: border-box; }
            
            .draft-card-item > div { flex-direction: column !important; align-items: stretch !important; gap: 10px !important; }
            .draft-card-item a { width: 100%; text-align: center; box-sizing: border-box; }
            
            /* Jarak info meta (Wilayah, Sistem) di footer */
            .info-meta { flex-direction: column; gap: 10px; }
            .btn-dark-mode { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Mobile -->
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
                <a href="<?= BASE_URL ?>/dashboard-pegawai" class="active">
                    <span class="nav-icon">🏠</span>
                    <span class="nav-text">Beranda Pegawai</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-input">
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
                <!-- Tombol Menu Khusus Tampil di HP -->
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Dashboard Pegawai</h1>
                    <p>Wilayah Kerja: <strong><?= htmlspecialchars($_SESSION['nama_wilayah'] ?? '-') ?></strong></p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Notifikasi dari Admin di Beranda dengan Tombol Menuju Detail Laporan -->
        <?php if (!empty($notifications)): ?>
            <?php foreach($notifications as $notif): ?>
                <div class="notification-box">
                    <h4>⚠️ Pemberitahuan Penting dari Administrator</h4>
                    <p><?= htmlspecialchars($notif->pesan) ?></p>
                    <div class="notification-footer">
                        <span class="notification-time">Waktu: <?= htmlspecialchars($notif->waktu) ?></span>
                        <?php if (!empty($notif->id_report)): ?>
                            <a href="<?= BASE_URL ?>/detail-report?id=<?= $notif->id_report ?>" class="btn-reupload">📤 Upload Ulang ke Detail Laporan</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- KOTAK DRAFT -->
        <?php if (count($user_drafts) > 0): ?>
        <div style="background: #fffbeb; border-left: 5px solid #f59e0b; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
            <h3 style="color: #b45309; margin-top: 0; display: flex; align-items: center; gap: 8px; font-size: 18px;">
                📝 Draft Laporan Belum Selesai
            </h3>
            <p style="color: #92400e; font-size: 14px; margin-bottom: 15px;">Anda memiliki beberapa laporan yang tersimpan sebagai draft karena file belum lengkap. Segera selesaikan unggahan:</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                <?php foreach($user_drafts as $draft): ?>
                <div class="draft-card-item" style="background: white; border: 1px solid #fde68a; padding: 18px; border-radius: 8px;">
                    <span style="background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold;"><?= htmlspecialchars($draft->kategori_laporan) ?> - <?= htmlspecialchars($draft->sub_kategori) ?></span>
                    <h4 style="margin: 12px 0 5px 0; color: #1e293b; font-size: 16px;"><?= htmlspecialchars($draft->nama_kapal ?: '(Nama Kapal Belum Diisi)') ?></h4>
                    <p style="font-size: 12px; color: #64748b; margin: 0 0 15px 0;">Terakhir Disimpan: <?= htmlspecialchars($draft->waktu_upload) ?></p>
                    
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <a href="<?= BASE_URL ?>/form-input?id_draft=<?= $draft->id_report ?>" style="background: #f59e0b; color: white; text-decoration: none; padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center; flex: 1;">Selesaikan Draft ➔</a>
                        <a href="<?= BASE_URL ?>/delete-report-pegawai?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin membuang draft ini? Seluruh file di dalamnya akan ikut terhapus permanen.');" style="background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; text-decoration: none; padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center;">🗑️ Hapus</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <h3 class="section-title">Menu Utama Pegawai (Aksi Cepat)</h3>
        <div class="grid-container">
            <a href="<?= BASE_URL ?>/pegawai-input" class="card-modul" style="border-top-color: #0d9488; --hover-bg: #f0fdfa;">
                <span class="subtitle" style="color: #0d9488;">Aksi Cepat</span>
                 <img src="<?= BASE_URL ?>/assets/img/logo_aksicepatinput.webp" alt="Logo Input" class="hero-logo">
                 <h3>Input Laporan Baru</h3>
                <p>Unggah dokumen permohonan dan hasil pemeriksaan alat angkat / kekarantinaan.</p>
            </a>

            <a href="<?= BASE_URL ?>/pegawai-history" class="card-modul" style="border-top-color: #10b981; --hover-bg: #dcfce7;">
                <span class="subtitle" style="color: #10b981;">Arsip</span>
                 <img src="<?= BASE_URL ?>/assets/img/logo_aksicepatriwayat.webp" alt="Logo Riwayat" class="hero-logo">
                 <h3>Riwayat Upload</h3>
                <p>Lihat status laporan yang telah dikirim, tambahkan file, atau pantau catatan dari admin.</p>
            </a>
        </div>

        <h3 class="section-title">Informasi Tentang Kantor</h3>
        <div class="info-kantor-card">
            <h4>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h4>
            <p>
                Instansi pemerintah yang bertanggung jawab dalam penyelenggaraan kekarantinaan kesehatan di wilayah kerja Pelabuhan/Bandara Banjarmasin dan sekitarnya. Bertugas melaksanakan pengawasan alat angkut, muatan, orang, serta penerbitan dokumen kesehatan seperti COP, PHQC, Sanitasi Kapal, dan SP3K secara profesional dan transparan.
            </p>
            <div class="info-meta">
                <span>📍 <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($_SESSION['nama_wilayah'] ?? 'Banjarmasin') ?></span>
                <span>🌐 <strong>Sistem:</strong> SILANGKAR Terintegrasi Digital</span>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleBtn = document.getElementById('desktop-toggle-btn');
            
            // Logika responsif: Cek apakah dibuka di layar HP (< 768px)
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('show');
                // Hilangkan simbol burger pada tombol tutup saat di mobile
                if (sidebar.classList.contains('mobile-open')) {
                    toggleBtn.innerHTML = '';
                } else {
                    toggleBtn.innerHTML = '☰';
                }
            } else {
                // Perilaku Desktop normal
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

        // Dark Mode Logic (Sinkron Global dengan Admin via localStorage)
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