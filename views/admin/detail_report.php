<?php
// File: views/admin/detail_report.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** @var object $report */
/** @var array $files */

$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$tgl_acuan = !empty($report->tanggal_pemeriksaan) ? $report->tanggal_pemeriksaan : date('Y-m-d', strtotime($report->waktu_upload));
$timestamp = strtotime($tgl_acuan);

$y = date('Y', $timestamp);
$m = date('m', $timestamp);
$m_name = $bulanIndo[$m] ?? 'Januari';
$d = date('d-m-Y', $timestamp);

$sub_kat = !empty($report->sub_kategori) ? $report->sub_kategori : 'Lainnya';
$p_name = $report->nama_lengkap ?? '-';
$kategori = $report->kategori_laporan ?? 'COP';

$adminFolderUrl = BASE_URL . "/admin-category?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kat) . "&tahun=" . $y . "&bulan=" . urlencode($m_name) . "&tanggal=" . urlencode($d) . "&pegawai=" . urlencode($p_name);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan Admin - SILANGKAR</title>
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
        .btn-logout { background: #b91c1c; color: white; }

        /* Main Content Layout */
        .main-content { flex: 1; padding: 30px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }
        
        .card { 
            background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); margin-bottom: 25px; border-top: 5px solid #065f46; transition: all 0.4s ease;
        }

        .top-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .top-header-left { display: flex; align-items: center; gap: 15px; }
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        
        h2 { color: #064e3b; margin: 0; font-size: 22px; }

        .btn-dark-mode {
            background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s;
        }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }
        
        .info-box { 
            background: #f0fdfa; border-left: 4px solid #0d9488; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; color: #334155; line-height: 1.6;
        }

        /* Responsive Table Wrapper */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; min-width: 650px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(0,0,0,0.05); font-size: 14px; }
        th { background: #f8fafc; color: #064e3b; font-weight: 600; white-space: nowrap; }

        .action-group { display: flex; gap: 5px; align-items: center; flex-wrap: nowrap; }
        .btn { padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; cursor: pointer; border: none; white-space: nowrap; }
        .btn-view { background: #0284c7; color: white; }
        .btn-download { background: #10b981; color: white; }
        .btn-delete { background: #dc2626; color: white; }
        
        .nav-back-group { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 15px; }
        .btn-back-folder { background: #065f46; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; }
        .back-link { color: #64748b; text-decoration: none; font-weight: bold; font-size: 13px; }
        
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background: white; padding: 25px; border-radius: 10px; width: 100%; max-width: 400px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); border-top: 5px solid #dc2626; }
        .modal-content h3 { margin-top: 0; color: #064e3b; font-size: 18px; }
        .modal-content textarea { width: 100%; height: 90px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; margin: 10px 0; font-family: inherit; resize: vertical; box-sizing: border-box; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px; }
        .btn-secondary { background: #cbd5e1; color: #334155; }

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
            
            .top-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { justify-content: space-between; align-items: center; }
            h2 { font-size: 20px; }
            
            .btn-dark-mode { width: 100%; justify-content: center; }
            .nav-back-group { flex-direction: column; align-items: stretch; }
            .btn-back-folder, .back-link { width: 100%; text-align: center; justify-content: center; }
            .modal-actions { flex-direction: column-reverse; }
            .modal-actions .btn { width: 100%; text-align: center; }
        }

        /* DARK MODE STYLES */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .card { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode h2, body.dark-mode h3 { color: #34d399 !important; }
        body.dark-mode .info-box { background-color: #0f172a !important; color: #cbd5e1 !important; border-color: #0d9488 !important; }
        body.dark-mode table { background-color: #1e293b !important; }
        body.dark-mode th { background-color: #111827 !important; color: #34d399 !important; border-bottom-color: #334155 !important; }
        body.dark-mode td { color: #cbd5e1 !important; border-bottom-color: #334155 !important; }
        body.dark-mode .modal-content { background-color: #1e293b !important; color: #f1f5f9 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Admin -->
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="card">
            <div class="top-flex">
                <div class="top-header-left">
                    <!-- Tombol Menu Mobile Khusus HP -->
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <h2>Detail Laporan: <?= htmlspecialchars($report->kategori_laporan ?? '-') ?></h2>
                </div>
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
            </div>
            
            <div class="info-box">
                <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($report->nama_wilayah ?? '-') ?><br>
                <strong>Pegawai Pengunggah:</strong> <?= htmlspecialchars($report->nama_lengkap ?? '-') ?><br>
                <strong>Nama Kapal:</strong> <?= htmlspecialchars($report->nama_kapal ?? '-') ?><br>
                <strong>Tanggal Pemeriksaan:</strong> <?= htmlspecialchars($report->tanggal_pemeriksaan ?? '-') ?><br>
                <strong>Waktu Upload Sistem:</strong> <?= method_exists('ReportController', 'formatIndoDateTime') ? ReportController::formatIndoDateTime($report->waktu_upload) : htmlspecialchars($report->waktu_upload) ?>
            </div>

            <?php if(isset($_SESSION['success'])): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <?php if(isset($_SESSION['error'])): ?>
                <div style="background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <h3 style="color: #064e3b; margin-top: 20px; font-size: 16px;">Daftar Berkas Dokumen yang Diunggah</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Jenis Syarat</th>
                            <th>Nama File Asli</th>
                            <th>Ukuran</th>
                            <th style="width: 280px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($files)): ?>
                            <?php foreach($files as $f): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($f->jenis_syarat ?? '-') ?></strong></td>
                                    <td><?= htmlspecialchars($f->nama_file_asli ?? '-') ?></td>
                                    <td><?= isset($f->ukuran_file) ? number_format($f->ukuran_file / 1024, 2) . ' KB' : '-' ?></td>
                                    <td>
                                        <div class="action-group">
                                            <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" class="btn btn-view" target="_blank">👁️ Lihat</a>
                                            <a href="<?= BASE_URL ?>/admin-download-file?file=<?= urlencode($f->nama_file_sistem) ?>&name=<?= urlencode($f->nama_file_asli) ?>" class="btn btn-download" target="_blank">📥 Download</a>
                                            <button type="button" class="btn btn-delete" onclick="openDeleteModal(<?= $f->id_file ?>, <?= $report->id_report ?>, '<?= htmlspecialchars(addslashes($f->jenis_syarat ?? 'Berkas')) ?>')">🗑️ Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">Belum ada berkas yang diunggah.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="nav-back-group">
                <a href="<?= $adminFolderUrl ?>" class="btn-back-folder">
                    &larr; Kembali ke Folder <?= htmlspecialchars($p_name) ?> (<?= htmlspecialchars($d) ?>)
                </a>
                
                <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode($report->kategori_laporan) ?>" class="back-link">
                    Kembali ke Menu Awal Kategori
                </a>
            </div>
        </div>
    </div>

    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Hapus Berkas Dokumen</h3>
            <p id="modalInfoText" style="font-size: 13px; color: #475569; margin-bottom: 10px;"></p>
            <form action="<?= BASE_URL ?>/admin-delete-file" method="POST">
                <input type="hidden" name="id_file" id="modal_id_file">
                <input type="hidden" name="id_report" id="modal_id_report">
                <label style="font-size: 13px; font-weight: bold;">Alasan / Catatan Kesalahan:</label>
                <textarea name="alasan_hapus" required placeholder="Contoh: Dokumen kurang jelas atau salah format, mohon diunggah ulang."></textarea>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
                    <button type="submit" class="btn btn-delete">Ya, Hapus & Beritahu Pegawai</button>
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

        function openDeleteModal(idFile, idReport, jenisSyarat) {
            document.getElementById('modal_id_file').value = idFile;
            document.getElementById('modal_id_report').value = idReport;
            document.getElementById('modalInfoText').innerText = 'Anda akan menghapus berkas jenis: ' + jenisSyarat + '. Pegawai akan menerima pemberitahuan untuk mengunggah ulang.';
            document.getElementById('deleteModal').style.display = 'flex';
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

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
    </script>
</body>
</html>