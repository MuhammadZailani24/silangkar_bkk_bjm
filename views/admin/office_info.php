<?php
$active_page = 'office';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Siapkan data untuk Chart.js 
$labels = [];
$totals = [];
if (!empty($chartData)) {
    foreach ($chartData as $row) {
        $labels[] = $row['nama_wilayah'];
        $totals[] = (int)$row['total_upload'];
    }
}

// Fungsi bantu format tanggal
function formatTanggalIndo($datetime) {
    return date('d M Y, H:i', strtotime($datetime)) . ' WITA';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- PENTING: Meta Viewport agar tampilan responsif di perangkat mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda & Statistik - SILANGKAR</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .top-title { color: var(--g-900); margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }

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

        /* Kartu Konten */
        .content-card {
            background-color: #ffffff;
            border-radius: 22px;
            border: 1px solid var(--line);
            border-top: 4px solid;
            box-shadow: var(--shadow-card);
            margin-bottom: 26px;
            padding: 28px 30px;
            transition: all 0.4s ease;
        }

        .content-card:hover {
            background-color: var(--hover-bg, #f0fdfa) !important;
            box-shadow: var(--shadow-card-hover);
            transform: translateY(-2px);
        }

        .content-card h3 {
            color: var(--g-900);
            margin: 0 0 14px 0;
            border-bottom: 1px solid var(--line);
            padding-bottom: 14px;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .content-card p { color: #475569; line-height: 1.65; margin: 0 0 15px 0; font-size: 14px; max-width: 72ch; }

        /* SCROLL BOX & RESPONSIVE TABLE */
        .table-scroll-container {
            max-height: 320px;
            overflow-x: auto;
            overflow-y: auto;
            border-radius: 16px;
            border: 1px solid var(--line);
            margin-top: 15px;
            background: #ffffff;
            -webkit-overflow-scrolling: touch;
        }

        .table-scroll-container::-webkit-scrollbar { width: 8px; height: 8px; }
        .table-scroll-container::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 8px; }
        .table-scroll-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
        .table-scroll-container::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        .info-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 0; min-width: 600px; }
        .info-table th, .info-table td { padding: 14px 18px; text-align: left; border-bottom: 1px solid rgba(6, 95, 70, 0.07); font-size: 14px; }
        .info-table tbody tr:last-child td { border-bottom: none; }

        .info-table th {
            color: var(--g-800);
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.01em;
            position: sticky;
            top: 0;
            background: var(--g-50);
            z-index: 10;
            border-bottom: 1px solid var(--line);
            white-space: nowrap;
        }
        .info-table td { color: #334155; }
        .info-table tbody tr { transition: background-color 0.2s ease; }
        .info-table tbody tr:hover { background-color: rgba(16, 185, 129, 0.07); }

        .badge {
            background: var(--g-100);
            color: var(--g-800);
            padding: 5px 12px 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
        }
        .badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--g-500); }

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
            .top-title { font-size: 19px; }

            .btn-dark-mode { width: 100%; justify-content: center; }
            .content-card { padding: 20px 16px; border-radius: 18px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }

        /* CSS MODE GELAP (DARK MODE) */
        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-header-flex {
            background: rgba(30, 41, 59, 0.75);
            border-color: #334155;
            box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .top-title {
            color: #f8fafc !important;
        }
        body.dark-mode .content-card {
            background-color: #1e293b !important;
            border-left-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6) !important;
        }
        body.dark-mode .content-card h3 {
            color: #34d399 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-mode .content-card p,
        body.dark-mode .info-table td {
            color: #cbd5e1 !important;
        }
        body.dark-mode .table-scroll-container {
            border-color: #334155 !important;
            background: transparent !important;
        }
        body.dark-mode .table-scroll-container::-webkit-scrollbar-track {
            background: #0f172a !important;
        }
        body.dark-mode .table-scroll-container::-webkit-scrollbar-thumb {
            background: #475569 !important;
        }
        body.dark-mode .info-table th {
            background-color: #111827 !important;
            color: #34d399 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-mode .info-table td {
            border-bottom-color: rgba(255, 255, 255, 0.05);
        }
        body.dark-mode .info-table tr:hover {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }
        body.dark-mode .btn-dark-mode {
            background: #34d399 !important;
            color: #064e3b !important;
            box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5);
        }
        body.dark-mode .badge {
            background: #064e3b !important;
            color: #a7f3d0 !important;
        }
        body.dark-mode .badge::before {
            background: #34d399;
        }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Utama -->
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
                <a href="<?= BASE_URL ?>/admin-office" class="active">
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left" style="display: flex; align-items: center; gap: 15px;">
                <!-- Tombol Menu Mobile Khusus HP -->
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <h2 class="top-title">Beranda & Statistik Instansi</h2>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">
                🌙 Mode Gelap
            </button>
        </div>

        <!-- Bagian Grafik Statistik Modern & Live -->
        <div class="content-card" style="border-top-color: #0284c7; --hover-bg: #e0f2fe;">
            <h3>📊 Grafik Aktivitas Laporan per Wilayah Kerja</h3>
            <p>Statistik jumlah berkas laporan yang telah selesai diunggah di masing-masing wilayah kerja.</p>
            <div style="position: relative; height: 350px; width: 100%; margin-top: 20px;">
                <canvas id="wilayahChart"></canvas>
            </div>
        </div>

        <!-- Bagian Aktivitas Terbaru -->
        <div class="content-card" style="border-top-color: #10b981; --hover-bg: #dcfce7;">
            <h3>⚡ Aktivitas Upload Terbaru</h3>
            <p>Daftar 10 laporan terakhir yang baru saja diunggah oleh pegawai ke dalam sistem.</p>
            
            <div class="table-scroll-container">
                <table class="info-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Waktu Upload</th>
                            <th style="width: 30%;">Nama Pegawai</th>
                            <th style="width: 25%;">Wilayah Kerja</th>
                            <th style="width: 20%;">Kategori</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_activities)): ?>
                            <?php foreach($recent_activities as $act): ?>
                                <tr>
                                    <td><?= formatTanggalIndo($act['waktu_upload']) ?></td>
                                    <td><strong><?= htmlspecialchars($act['nama_lengkap']) ?></strong></td>
                                    <td><?= htmlspecialchars($act['nama_wilayah']) ?></td>
                                    <td><span class="badge"><?= htmlspecialchars($act['kategori_laporan']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">Belum ada aktivitas upload yang selesai.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Script Chart.js dengan Animasi Gerak Aktif -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleBtn = document.getElementById('desktop-toggle-btn');
            
            // Logika responsif: Cek apakah layar berukuran Mobile (< 768px)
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
            if (btn) {
                btn.innerHTML = isDark ? '☀️ Mode Terang' : '🌙 Mode Gelap';
            }
        }

        if (localStorage.getItem('admin_theme') === 'dark') {
            document.body.classList.add('dark-mode');
            window.addEventListener('DOMContentLoaded', () => updateDarkModeButton(true));
        }

        // Render Grafik dengan Animasi Bergerak (Bouncy & Staggered Delay)
        window.addEventListener('load', function() {
            const canvas = document.getElementById('wilayahChart');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            
            const primaryGradient = ctx.createLinearGradient(0, 0, 0, 350);
            primaryGradient.addColorStop(0, 'rgba(16, 185, 129, 0.95)');
            primaryGradient.addColorStop(1, 'rgba(5, 150, 105, 0.25)');

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [{
                        label: 'Total Berkas Laporan',
                        data: <?= json_encode($totals) ?>,
                        backgroundColor: primaryGradient,
                        borderColor: 'rgba(5, 150, 105, 1)',
                        borderWidth: 0,
                        borderRadius: 12,
                        borderSkipped: false,
                        hoverBackgroundColor: 'rgba(52, 211, 153, 1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 2500,
                        easing: 'easeOutBounce', // Efek pantulan pegas (bouncy) yang membuat batang grafik bergerak hidup
                        delay: function(context) {
                            return context.dataIndex * 250; // Batang grafik naik bergantian satu per satu secara berurutan
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#64748b',
                                font: { family: "'Segoe UI', sans-serif", weight: '600' }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { display: false },
                            ticks: {
                                stepSize: 1,
                                color: '#64748b'
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(6, 78, 59, 0.95)',
                            titleFont: { size: 14, weight: 'bold' },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>