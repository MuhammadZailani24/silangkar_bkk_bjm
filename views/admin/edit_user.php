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
        * { box-sizing: border-box; }
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; min-height: 100vh; overflow-x: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        /* Overlay untuk Sidebar di Mobile */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* Sidebar Admin */
        .sidebar { width: 280px; background: #065f46; color: white; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; position: sticky; top: 0; height: 100vh; overflow-y: auto; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.05); }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar.collapsed { width: 70px; }
        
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
        
        .sidebar-brand h2 { 
            font-size: 16px; 
            margin: 0; 
            color: #ecfdf5; 
            letter-spacing: 0.5px; 
            z-index: 2; 
        }

        .sidebar.collapsed .sidebar-brand h2, 
        .sidebar.collapsed .sidebar-profile, 
        .sidebar.collapsed .nav-text, 
        .sidebar.collapsed .clock-box,
        .sidebar.collapsed .footer-btns { display: none; }
        
        .sidebar.collapsed .sidebar-brand img { 
            width: 35px; 
            height: 35px; 
            margin-top: 15px; 
            margin-bottom: 0px; 
        }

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
        .btn-logout { background: #b91c1c; color: white; display: block; text-align: center; padding: 8px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; }

        .main-content { flex: 1; padding: 30px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        
        .top-header h1 { color: #064e3b; margin: 0 0 5px 0; font-size: 24px; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; }

        .btn-dark-mode {
            background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s;
        }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .card { 
            background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); margin-top: 25px; max-width: 600px; border-top: 5px solid #065f46; transition: all 0.4s ease;
        }

        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; font-size: 13px; color: #334155; margin-bottom: 5px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; box-sizing: border-box; outline: none; background: #fff; }
        
        .form-actions { display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .btn-submit { background: #065f46; color: white; padding: 10px 20px; border-radius: 6px; font-weight: bold; border: none; cursor: pointer; font-size: 14px; flex: 1; min-width: 120px; }
        .btn-back { background: #64748b; color: white; padding: 10px 15px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: bold; display: inline-block; text-align: center; }

        /* ================================================= */
        /* CSS AJAX TOAST NOTIFICATION                       */
        /* ================================================= */
        #ajaxToast {
            visibility: hidden;
            min-width: 250px;
            background-color: #0d9488;
            color: #fff;
            text-align: center;
            border-radius: 8px;
            padding: 16px;
            position: fixed;
            z-index: 10000;
            right: 30px;
            bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            font-size: 14px;
            font-weight: bold;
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
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
            transition: background 0.2s;
        }
        .toast-refresh-btn:hover { background-color: #f0fdfa; }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }

            .main-content { padding: 15px; }
            
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { justify-content: space-between; align-items: center; }
            .top-header h1 { font-size: 20px; }
            
            .btn-dark-mode { width: 100%; justify-content: center; }
            .card { padding: 15px; max-width: 100%; }
            .form-actions { flex-direction: column-reverse; }
            .btn-back, .btn-submit { width: 100%; text-align: center; }

            #ajaxToast { right: 15px; bottom: 15px; left: 15px; min-width: auto; flex-direction: column; text-align: center; }
        }

        /* DARK MODE STYLES */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h1 { color: #f8fafc !important; }
        body.dark-mode .card { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .form-group label { color: #cbd5e1 !important; }
        body.dark-mode .form-control { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #334155 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
        body.dark-mode #ajaxToast { background-color: #064e3b; color: #d1fae5; }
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
</body>
</html>