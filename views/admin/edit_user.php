<?php
// File: views/admin/edit_user.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$u_id = is_object($user) ? ($user->id_user ?? '') : ($user['id_user'] ?? '');
$u_nama = is_object($user) ? ($user->nama_lengkap ?? '') : ($user['nama_lengkap'] ?? '');
$u_username = is_object($user) ? ($user->username ?? '') : ($user['username'] ?? '');
$u_wilayah = is_object($user) ? ($user->id_wilayah ?? '') : ($user['id_wilayah'] ?? '');
$u_role = is_object($user) ? ($user->role ?? '') : ($user['role'] ?? '');
$wilayahList = $wilayahList ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - SILANGKAR</title>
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

        .top-header h1 { color: var(--g-900); margin: 0 0 4px 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; line-height: 1.5; }

        /* Kartu form */
        .card {
            background: white;
            padding: 30px 32px;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            box-shadow: var(--shadow-card);
            margin-top: 0;
            max-width: 640px;
            transition: all 0.4s ease;
        }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: 700; font-size: 13px; color: #334155; margin-bottom: 7px; line-height: 1.5; }
        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
            outline: none;
            background: #f8fafc;
            color: #0f172a;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        .form-control::placeholder { color: #94a3b8; }
        .form-control:hover { border-color: #94a3b8; }
        .form-control:focus { background: #ffffff; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18); }

        .form-actions { display: flex; gap: 12px; margin-top: 26px; flex-wrap: wrap; }
        .btn-submit {
            background: linear-gradient(135deg, #065f46, #047857);
            color: white;
            padding: 13px 22px;
            border-radius: 12px;
            font-weight: 700;
            font-family: inherit;
            border: none;
            cursor: pointer;
            font-size: 14px;
            flex: 1;
            min-width: 120px;
            box-shadow: 0 14px 26px -14px rgba(6, 95, 70, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-submit:hover { transform: translateY(-2px); filter: brightness(1.1); }
        .btn-back {
            background: #64748b;
            color: white;
            padding: 13px 22px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            display: inline-block;
            text-align: center;
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-back:hover { transform: translateY(-2px); filter: brightness(1.1); }

        /* ================================================= */
        /* CSS AJAX TOAST NOTIFICATION                       */
        /* ================================================= */
        #ajaxToast {
            visibility: hidden;
            min-width: 260px;
            background-color: #0d9488;
            color: #fff;
            text-align: center;
            border-radius: 18px;
            padding: 16px 18px;
            position: fixed;
            z-index: 10000;
            right: 30px;
            bottom: 30px;
            box-shadow: 0 20px 44px -14px rgba(13, 148, 136, 0.7);
            font-size: 14px;
            font-weight: 700;
            transform: translateY(100px);
            opacity: 0;
            transition: transform 0.5s ease, opacity 0.5s ease, visibility 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }
        #ajaxToast.show {
            visibility: visible;
            transform: translateY(0);
            opacity: 1;
        }
        .toast-refresh-btn {
            background-color: #ffffff;
            color: #0d9488;
            border: none;
            padding: 8px 14px;
            border-radius: 999px;
            cursor: pointer;
            font-weight: 700;
            font-family: inherit;
            font-size: 12px;
            transition: background 0.2s, transform 0.2s;
        }
        .toast-refresh-btn:hover { background-color: #f0fdfa; transform: translateY(-1px); }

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
            .top-header h1 { font-size: 19px; }

            .btn-dark-mode { width: 100%; justify-content: center; }
            .card { padding: 20px 16px; max-width: 100%; border-radius: 20px; }
            .form-actions { flex-direction: column-reverse; }
            .btn-back, .btn-submit { width: 100%; text-align: center; }

            #ajaxToast { right: 15px; bottom: 15px; left: 15px; min-width: auto; flex-direction: column; text-align: center; }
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
        body.dark-mode .top-header h1 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #94a3b8; }
        body.dark-mode .card {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            border-top-color: #10b981;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .form-group label { color: #cbd5e1 !important; }
        body.dark-mode .form-control { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #334155 !important; }
        body.dark-mode .form-control:hover { border-color: #475569 !important; }
        body.dark-mode .form-control:focus { border-color: #34d399 !important; box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18); }
        body.dark-mode .form-control::placeholder { color: #64748b; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode #ajaxToast { background-color: #064e3b; color: #d1fae5; box-shadow: 0 20px 44px -14px rgba(0, 0, 0, 0.7); }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Toast Notification untuk AJAX -->
    <div id="ajaxToast">
        <span id="toastMessage">🔔 Ada pengguna baru terdeteksi!</span>
        <button class="toast-refresh-btn" onclick="window.location.reload();">Muat Ulang</button>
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
                
                <a href="<?= BASE_URL ?>/admin-users" class="active">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">Manajemen User</span>
                </a>

                <a href="<?= BASE_URL ?>/dashboard-admin">
                    <span class="nav-icon">📂</span>
                    <span class="nav-text">Laporan</span>
                </a>

                <a href="<?= BASE_URL ?>/admin-dokumen-operasional">
                    <span class="nav-icon">📂</span>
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
                    <h1>Edit Data User</h1>
                    <p>Perbarui informasi akun pegawai atau admin.</p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <div class="card">
            <form action="<?= BASE_URL ?>/admin-update-user" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="id_user" value="<?= htmlspecialchars($u_id) ?>">

                <div class="form-group">
                    <label>Nama Lengkap:</label>
                    <input type="text" name="nama_lengkap" class="form-control" required value="<?= htmlspecialchars($u_nama) ?>">
                </div>

                <div class="form-group">
                    <label>Username / NIP:</label>
                    <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($u_username) ?>">
                </div>

                <div class="form-group">
                    <label>Wilayah Kerja:</label>
                    <select name="id_wilayah" class="form-control" required>
                        <option value="">-- Pilih Wilayah Kerja --</option>
                        <?php foreach ($wilayahList as $w): ?>
                            <option value="<?= $w['id_wilayah'] ?>" <?= ($u_wilayah == $w['id_wilayah']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($w['nama_wilayah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Role / Hak Akses:</label>
                    <select name="role" class="form-control" required>
                        <option value="pegawai" <?= (strtolower($u_role) === 'pegawai') ? 'selected' : '' ?>>Pegawai</option>
                        <option value="admin" <?= (strtolower($u_role) === 'admin') ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Password Baru <small style="color: #64748b; font-weight: normal;">(Kosongkan jika tidak ingin mengubah password)</small>:</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password baru jika ingin mengubah">
                </div>

                <div class="form-actions">
                    <a href="<?= BASE_URL ?>/admin-users" class="btn-back">Batal</a>
                    <button type="submit" class="btn-submit">💾 Simpan Perubahan</button>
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

        // =======================================================
        // FITUR AJAX AUTO-REFRESH & POLLING (Tanpa Merusak Form)
        // =======================================================
        
        // Fungsi ini akan mengecek endpoint backend setiap 10 detik.
        // Pastikan Anda membuat route/controller di backend (misal: /api/check-users) 
        // yang merespon dengan JSON: { "has_new": true, "message": "Ada pengguna baru!" }
        
        function checkForNewUsers() {
            // Ubah URL di bawah ini sesuai dengan route API aplikasi Anda
            const apiUrl = '<?= BASE_URL ?>/api/check-new-users'; 

            fetch(apiUrl, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => {
                if (response.ok) return response.json();
                throw new Error('Network response was not ok.');
            })
            .then(data => {
                // Jika server mendeteksi ada perubahan data user, tampilkan notifikasi
                if (data && data.has_new === true) {
                    showAjaxToast(data.message || '🔔 Terdeteksi aktivitas pengguna baru!');
                }
            })
            .catch(error => {
                // Berjalan dalam senyap (silent fail) agar tidak mengganggu admin jika API belum siap
                console.log('AJAX Polling standby...');
            });
        }

        function showAjaxToast(message) {
            const toast = document.getElementById("ajaxToast");
            const msgElement = document.getElementById("toastMessage");
            msgElement.innerText = message;
            toast.classList.add("show");
            
            // Notifikasi otomatis menghilang setelah 10 detik jika tidak di-klik
            setTimeout(() => {
                toast.classList.remove("show");
            }, 10000);
        }

        // Jalankan polling setiap 10 detik (10000 ms)
        setInterval(checkForNewUsers, 10000);
        
        // (Opsional) Hapus baris di bawah ini jika Anda TIDAK ingin mengecek seketika saat halaman dimuat
        // checkForNewUsers(); 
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