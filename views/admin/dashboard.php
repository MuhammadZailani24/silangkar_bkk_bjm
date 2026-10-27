<?php
// File: views/admin/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil data notifikasi unread untuk admin
global $pdo;
$admin_notifications = [];
if (isset($pdo) && isset($_SESSION['id_user'])) {
    $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? AND status = 'unread' ORDER BY waktu DESC");
    $stmtNotif->execute([$_SESSION['id_user']]);
    $admin_notifications = $stmtNotif->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    
    <!-- Favicon -->
    <!--<link rel="icon" type="image/webp" href="<?= BASE_URL ?>/assets/img/logo_bkkside2.webp">  -->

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
        
        .sidebar.collapsed .sidebar-brand h2, 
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
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-size: 14px; font-weight: 500; transition: background 0.2s, color 0.2s; white-space: nowrap; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #047857; color: white; }
        .sidebar-menu span.nav-icon { font-size: 18px; margin-right: 15px; min-width: 20px; text-align: center; }

        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .clock-box { font-size: 12px; color: #a7f3d0; margin-bottom: 12px; font-weight: bold; text-align: center; }
        .btn-action { display: block; text-align: center; padding: 8px; border-radius: 6px; font-size: 13px; font-weight: bold; text-decoration: none; margin-bottom: 8px; white-space: nowrap; }
        .btn-profile { background: #047857; color: white; }
        .btn-profile:hover { background: #059669; }
        .btn-logout { background: #b91c1c; color: white; }

        .main-content { flex: 1; padding: 30px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        
        .top-header h1 { color: #064e3b; margin: 0 0 5px 0; font-size: 26px; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; }

        .btn-dark-mode { background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s; }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }

        .card-backup { background-color: #ffffff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); margin-bottom: 25px; border-left: 5px solid #0d9488; transition: all 0.4s ease; }
        .card-backup:hover { background-color: #ccfbf1 !important; transform: translateX(5px); box-shadow: 0 8px 20px rgba(13, 148, 136, 0.12); }
        .btn-backup { background: #0d9488; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-flex; align-items: center; gap: 6px; }

        .notification-box { background: #eff6ff; border-left: 5px solid #3b82f6; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .notification-box h4 { color: #1e40af; margin: 0 0 8px 0; font-size: 16px; }
        .notification-box p { color: #1e3a8a; margin: 0 0 12px 0; font-size: 14px; line-height: 1.5; }
        .notification-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; border-top: 1px solid #bfdbfe; padding-top: 12px; flex-wrap: wrap; gap: 10px; }
        .notification-time { font-size: 11px; color: #1d4ed8; }
        .btn-check-file { background: #2563eb; color: white; padding: 7px 15px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-flex; align-items: center; gap: 6px; }

        .section-title { color: #064e3b; font-size: 18px; margin: 0 0 15px 0; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; }

        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 35px; }
        
        .card-modul { background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); text-align: center; padding: 25px; transition: all 0.4s ease; border-top: 5px solid #065f46; text-decoration: none; display: block; }
        .card-modul:hover { background-color: var(--hover-bg, #f0fdfa) !important; transform: translateY(-7px); box-shadow: 0 12px 25px rgba(0,0,0,0.08); }
        .card-modul img { width: 100px; height: 100px; object-fit: contain; margin-bottom: 15px; transition: transform 0.4s; }
        .card-modul:hover img { transform: scale(1.08); } 
        .card-modul h3 { color: #064e3b; margin: 10px 0 5px 0; font-size: 20px; }
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.4; }
        .subtitle { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; display: block; }

        .toast-notification {
            position: fixed;
            top: 25px;
            right: -400px;
            width: 320px;
            background: #ffffff;
            border-left: 6px solid #0d9488;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px;
            transition: right 0.6s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 10000;
        }
        .toast-notification.show { right: 25px; }
        .toast-icon { font-size: 28px; }
        .toast-content h4 { margin: 0 0 5px 0; color: #064e3b; font-size: 15px; }
        .toast-content p { margin: 0; color: #475569; font-size: 12px; line-height: 1.4; }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }
            .main-content { padding: 15px; }
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { flex-direction: row; justify-content: space-between; align-items: flex-start; }
            .top-header h1 { font-size: 22px; margin-top: 5px; }
            .top-header p { font-size: 13px; }
            .grid-container { grid-template-columns: 1fr; gap: 15px; }
            .btn-dark-mode { width: 100%; justify-content: center; }
            .notification-footer { flex-direction: column; align-items: stretch; text-align: center; }
            .btn-check-file { justify-content: center; width: 100%; }
            .btn-backup { justify-content: center; width: 100%; box-sizing: border-box; display: flex; }
            .toast-notification { top: 15px; width: calc(100% - 30px); }
            .toast-notification.show { right: 15px; }
        }

        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h1, body.dark-mode .section-title { color: #f8fafc !important; }
        body.dark-mode .card-backup, body.dark-mode .card-modul { background-color: #1e293b !important; color: #cbd5e1 !important; border-color: #334155 !important; }
        body.dark-mode .card-modul h3 { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .card-backup p { color: #cbd5e1 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
        body.dark-mode .notification-box { background: #1e3a8a !important; border-left-color: #3b82f6 !important; }
        body.dark-mode .notification-box h4 { color: #93c5fd !important; }
        body.dark-mode .notification-box p { color: #bfdbfe !important; }
        body.dark-mode .notification-time { color: #93c5fd !important; }
        body.dark-mode .toast-notification { background: #1e293b; border-color: #34d399; color: #f1f5f9; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        body.dark-mode .toast-content h4 { color: #34d399; }
        body.dark-mode .toast-content p { color: #cbd5e1; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div id="topRightToast" class="toast-notification">
        <div class="toast-icon">🚀</div>
        <div class="toast-content">
            <h4 id="toastTitle">Pemberitahuan Baru</h4>
            <p id="toastDesc">Sedang memuat data terbaru...</p>
        </div>
    </div>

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
            <div class="top-header-left">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Panel Administrator</h1>
                    <p>Pilih kategori modul laporan dan dokumen administrasi di bawah ini.</p>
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

        <div class="card-backup">
            <h3 style="color: #0f766e; margin-top: 0; display: flex; align-items: center; gap: 8px; font-size: 16px;">
                🛡 Sistem Backup & Keamanan Data
            </h3>
            <p style="font-size: 13px; margin-bottom: 12px; line-height: 1.5;">
                Sistem secara otomatis membuat cadangan lengkap database dan dokumen fisik setiap hari di background. Anda juga dapat mengunduh salinan backup terbaru secara manual kapan saja.
            </p>
            <a href="<?= BASE_URL ?>/admin-backup" class="btn-backup">
                📥 Download Backup Sistem (Manual)
            </a>
        </div>

        <?php if (!empty($admin_notifications)): ?>
            <?php foreach($admin_notifications as $notif): ?>
                <div class="notification-box">
                    <h4>🔔 Pemberitahuan: Unggahan Ulang Berkas Pegawai</h4>
                    <p><?= htmlspecialchars($notif->pesan) ?></p>
                    <div class="notification-footer">
                        <span class="notification-time">Waktu: <?= htmlspecialchars($notif->waktu) ?></span>
                        <?php if (!empty($notif->id_report)): ?>
                            <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $notif->id_report ?>" class="btn-check-file">🔍 Periksa & Lihat Berkas Baru</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- ============================================== -->
        <!-- TOMBOL TAMBAH DRAFT PENUGASAN (PENTING)        -->
        <!-- ============================================== -->
        <!-- ============================================== -->
        <!-- TOMBOL TAMBAH DRAFT & LIHAT SEMUA DRAFT        -->
        <!-- ============================================== -->
        <div style="margin-bottom: 30px; display: flex; gap: 15px; flex-wrap: wrap;">
            <button onclick="document.getElementById('draftModal').style.display='flex'" style="background: #f59e0b; color: white; padding: 12px 20px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 14px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: 0.3s;">
                ➕ Buat Draft Penugasan (Lempar ke Wilker)
            </button>
            
            <a href="<?= BASE_URL ?>/admin-all-drafts" style="background: #0284c7; color: white; padding: 12px 20px; border: none; border-radius: 8px; font-weight: bold; text-decoration: none; font-size: 14px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: 0.3s; display: inline-flex; align-items: center;">
                🗂️ Lihat Seluruh Riwayat Penugasan Saya
            </a>
        </div>

        <!-- KOTAK DRAFT PENUGASAN YANG DIBUAT ADMIN -->
        <?php if (!empty($admin_drafts)): ?>
        <div style="background: #fffbeb; border-left: 5px solid #f59e0b; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
            <h3 style="color: #b45309; margin-top: 0; display: flex; align-items: center; gap: 8px; font-size: 18px;">
                📝 Draft Penugasan yang Anda Buat (Menunggu Wilayah Kerja)
            </h3>
            <p style="color: #92400e; font-size: 14px; margin-bottom: 15px;">Daftar draft penugasan yang telah Anda kirimkan ke Wilayah Kerja. Anda dapat melihat isi/berkas yang masuk atau menghapusnya:</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                <?php foreach($admin_drafts as $draft): ?>
                <div style="background: white; border: 1px solid #fde68a; padding: 18px; border-radius: 8px; position: relative;">
                    <span style="background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold;"><?= htmlspecialchars($draft->kategori_laporan) ?> - <?= htmlspecialchars($draft->sub_kategori) ?></span>
                    
                    <h4 style="margin: 12px 0 5px 0; color: #1e293b; font-size: 16px;"><?= htmlspecialchars($draft->nama_kapal ?: '(Nama Kapal Belum Diisi)') ?></h4>
                    
                    <div style="font-size: 12px; color: #64748b; margin-bottom: 15px; background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px dashed #cbd5e1;">
                        <span style="display:block; margin-bottom: 4px;">🏢 <strong>Wilayah Tujuan:</strong> <?= htmlspecialchars($draft->nama_wilayah ?? 'Kantor Induk') ?></span>
                        <span style="display:block;">⏰ Dibuat: <?= htmlspecialchars($draft->waktu_upload) ?></span>
                    </div>
                    
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $draft->id_report ?>" style="background: #0284c7; color: white; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center; flex: 1;">👁️ Lihat Isi Draft</a>
                        <a href="<?= BASE_URL ?>/admin-delete-report?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin menghapus draft penugasan ini?');" style="background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center;">🗑️ Hapus</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <h3 class="section-title">Modul Laporan Pemeriksaan</h3>
        <div class="grid-container">
            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('COP') ?>" class="card-modul" style="border-top-color: #0284c7; --hover-bg: #e0f2fe;">
                <span class="subtitle" style="color: #0284c7;">Laporan Pemeriksaan</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_cop.webp" alt="COP">
                <h3>COP</h3>
                <p>Certificate of Pratique<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('PHQC 14+') ?>" class="card-modul" style="border-top-color: #4f46e5; --hover-bg: #e0e7ff;">
                <span class="subtitle" style="color: #4f46e5;">Laporan Pemeriksaan</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_phqc14+.webp" alt="PHQC 14+">
                <h3>PHQC 14+</h3>
                <p>Port Health Quarantine Clearance<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SSCEC') ?>" class="card-modul" style="border-top-color: #0891b2; --hover-bg: #cffafe;">
                <span class="subtitle" style="color: #0891b2;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sscec.webp" alt="SSCEC">
                <h3>SSCEC</h3>
                <p>Ship Sanitation Control Exemption<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SSCC') ?>" class="card-modul" style="border-top-color: #0891b2; --hover-bg: #cffafe;">
                <span class="subtitle" style="color: #0891b2;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sscc.webp" alt="SSCC">
                <h3>SSCC</h3>
                <p>Ship Sanitation Control Certificate<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SP3K') ?>" class="card-modul" style="border-top-color: #16a34a; --hover-bg: #dcfce7;">
                <span class="subtitle" style="color: #16a34a;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sp3k.webp" alt="SP3K">
                <h3>SP3K</h3>
                <p>Sertifikat Pengawasan Obat & Alat<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>
        </div>

        <h3 class="section-title">Dokumen & Standar Operasional</h3>
        <div class="grid-container">
            <a href="<?= BASE_URL ?>/admin-documents?jenis=<?= urlencode('Format Surat Tugas') ?>" class="card-modul" style="border-top-color: #d97706; --hover-bg: #fef3c7;">
                <span class="subtitle" style="color: #d97706;">Dokumen Resmi</span>
                <img src="https://cdn-icons-png.flaticon.com/512/2921/2921226.png" alt="Format Surat Tugas">
                <h3>SURAT TUGAS</h3>
                <p>Template & Format Surat Tugas Pemeriksaan<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-documents?jenis=<?= urlencode('SOP') ?>" class="card-modul" style="border-top-color: #ea580c; --hover-bg: #ffedd5;">
                <span class="subtitle" style="color: #ea580c;">Panduan Kerja</span>
                <img src="https://cdn-icons-png.flaticon.com/512/1041/1041916.png" alt="SOP">
                <h3>SOP</h3>
                <p>Standar Operasional Prosedur Pelayanan<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- MODAL DRAFT ADMIN (PENTING)                    -->
    <!-- ============================================== -->
    <div id="draftModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; justify-content: center; align-items: center;">
        <div style="background: white; width: 90%; max-width: 500px; padding: 25px; border-radius: 12px; position: relative;">
            <button onclick="document.getElementById('draftModal').style.display='none'" style="position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 20px; cursor: pointer; color: #64748b;">✖</button>
            <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Buat Draft Penugasan Baru</h3>
            
            <form action="<?= BASE_URL ?>/admin-create-draft" method="POST">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Pilih Wilayah Kerja Tujuan:</label>
                    <select name="id_wilayah" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <option value="">-- Pilih Wilayah --</option>
                        <?php if(!empty($wilayahList)): foreach($wilayahList as $wil): ?>
                            <option value="<?= $wil['id_wilayah'] ?>"><?= htmlspecialchars($wil['nama_wilayah']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Kategori Laporan:</label>
                    <select name="kategori_laporan" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <option value="COP">COP</option>
                        <option value="PHQC 14+">PHQC 14+</option>
                        <option value="SSCEC">SSCEC</option>
                        <option value="SSCC">SSCC</option>
                        <option value="SP3K">SP3K</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Jenis Kedatangan (Sub Kategori):</label>
                    <select name="sub_kategori" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <option value="Dalam Kota">NON RPL (Dalam Kota)</option>
                        <option value="Luar Kota">RPL (Luar Kota)</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Nama Kapal (Opsional/Bisa diisi nanti):</label>
                    <input type="text" name="nama_kapal" placeholder="Masukkan nama kapal jika sudah ada" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                </div>
                
                <button type="submit" style="width: 100%; background: #047857; color: white; padding: 12px; border: none; border-radius: 8px; font-weight: bold; font-size: 15px; cursor: pointer;">Kirim Penugasan Draft 🚀</button>
            </form>
        </div>
    </div>

    <!-- Scripts -->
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

        function checkNewUploads() {
            fetch('<?= BASE_URL ?>/api/check-notifications', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Cache-Control': 'no-cache' }
            })
            .then(response => {
                if(response.ok) return response.json();
                throw new Error('Network error');
            })
            .then(data => {
                if (data && data.has_new) {
                    showTopRightToast(
                        data.title || '🔔 Dokumen Baru Masuk!', 
                        data.message || 'Ada pengguna yang baru saja mengunggah file laporan.'
                    );
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 5000); 
                }
            })
            .catch(error => {
                // Ignore silent network errors on polling
            });
        }

        function showTopRightToast(title, message) {
            document.getElementById('toastTitle').innerText = title;
            document.getElementById('toastDesc').innerText = message;
            
            const toast = document.getElementById('topRightToast');
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 5000);
        }

        setInterval(checkNewUploads, 10000);
    </script>
</body>
</html>