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
        * { box-sizing: border-box; }
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; min-height: 100vh; overflow-x: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        /* Overlay untuk Sidebar di Mobile */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* Sidebar Admin Tema Hijau */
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
        .btn-logout { background: #b91c1c; color: white; }

        /* Main Content Layout */
        .main-content { flex: 1; padding: 30px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        
        .top-title { color: #064e3b; margin: 0; font-size: 26px; }
        
        .btn-dark-mode {
            background: #047857;
            color: white;
            border: none;
            padding: 9px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: background 0.3s, transform 0.2s;
        }
        .btn-dark-mode:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        /* Kartu Konten */
        .content-card { 
            background-color: #ffffff; 
            border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.04); 
            margin-bottom: 25px; 
            border-top: 5px solid; 
            padding: 30px; 
            transition: all 0.4s ease;
        }
        
        .content-card:hover {
            background-color: var(--hover-bg, #f0fdfa) !important; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }

        .content-card h3 { color: #064e3b; margin-top: 0; border-bottom: 2px solid rgba(0,0,0,0.05); padding-bottom: 10px; font-size: 18px; display: flex; align-items: center; gap: 10px; }
        .content-card p { color: #475569; line-height: 1.6; margin-bottom: 15px; font-size: 14px; }
        
        /* SCROLL BOX & RESPONSIVE TABLE */
        .table-scroll-container {
            max-height: 320px;
            overflow-x: auto;
            overflow-y: auto;
            border-radius: 8px;
            border: 1px solid rgba(0,0,0,0.05);
            margin-top: 15px;
            background: #ffffff;
            -webkit-overflow-scrolling: touch;
        }

        .table-scroll-container::-webkit-scrollbar { width: 8px; height: 8px; }
        .table-scroll-container::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 8px; }
        .table-scroll-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
        .table-scroll-container::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        .info-table { width: 100%; border-collapse: collapse; margin-top: 0; min-width: 600px; }
        .info-table th, .info-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(0,0,0,0.05); font-size: 14px; }
        
        .info-table th { 
            color: #064e3b; 
            font-weight: 600; 
            position: sticky; 
            top: 0; 
            background: #ffffff; 
            z-index: 10;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            white-space: nowrap;
        }
        .info-table td { color: #334155; }
        
        .badge { background: #d1fae5; color: #065f46; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: bold; display: inline-block; white-space: nowrap; }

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
            .top-title { font-size: 22px; margin-top: 5px; }
            
            .btn-dark-mode { width: 100%; justify-content: center; }
            .content-card { padding: 20px 15px; }
        }

        /* CSS MODE GELAP (DARK MODE) */
        body.dark-mode {
            background-color: #0f172a !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-title {
            color: #f8fafc !important;
        }
        body.dark-mode .content-card {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3) !important;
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
            box-shadow: 0 1px 2px rgba(255,255,255,0.05);
        }
        body.dark-mode .info-table tr:hover {
            background-color: rgba(255,255,255,0.03) !important;
        }
        body.dark-mode .btn-dark-mode {
            background: #34d399 !important;
            color: #064e3b !important;
        }
        body.dark-mode .badge {
            background: #064e3b !important;
            color: #a7f3d0 !important;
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