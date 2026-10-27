<?php
// File: views/reports/detail.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** @var object $report */
/** @var array $files */

// Cek apakah laporan ini milik user yang sedang login
$current_user_id = $_SESSION['id_user'] ?? 0;
$isMine = (isset($report->id_user) && $report->id_user == $current_user_id);

// ==============================================================
// LOGIKA MEMBANGUN URL KEMBALI KE FOLDER PEGAWAI YANG TEPAT
// ==============================================================
$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

// Gunakan tanggal pemeriksaan sebagai acuan (atau fallback ke waktu upload)
$tgl_acuan = !empty($report->tanggal_pemeriksaan) ? $report->tanggal_pemeriksaan : date('Y-m-d', strtotime($report->waktu_upload));
$timestamp = strtotime($tgl_acuan);

$y = date('Y', $timestamp);
$m = date('m', $timestamp);
$m_name = $bulanIndo[$m] ?? 'Januari';
$d = date('d-m-Y', $timestamp);

$sub_kat = !empty($report->sub_kategori) ? $report->sub_kategori : 'Lainnya';
$p_name = $report->nama_lengkap ?? '-';
$kategori = $report->kategori_laporan ?? 'COP';
$wilker = !empty($report->nama_wilayah) ? $report->nama_wilayah : 'Kantor Induk'; // PARAMETER WILKER YANG DITAMBAHKAN AGAR TIDAK KELUAR

// Susun URL-nya sesuai parameter di Controller yang baru
$backToFolderUrl = BASE_URL . "/pegawai-history?kategori=" . urlencode($kategori) . "&sub=" . urlencode($sub_kat) . "&wilker=" . urlencode($wilker) . "&tahun=" . $y . "&bulan=" . urlencode($m_name) . "&tanggal=" . urlencode($d) . "&pegawai=" . urlencode($p_name);
// ==============================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Meta Viewport Added -->
    <title>Detail Laporan & Berkas - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; } /* Ensure padding doesn't affect width */
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; height: 100vh; overflow: hidden; transition: background 0.3s ease, color 0.3s ease; }
        
        /* Overlay untuk Sidebar di Mobile */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

        /* Sidebar Styling Tema Hijau Kesehatan */
        .sidebar { width: 280px; background: #065f46; color: white; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; position: relative; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.05); } /* transition changed to all */
        .sidebar.collapsed { width: 70px; }
        
        /* ========================================================= */
        /* PERBAIKAN HEADER SIDEBAR (LOGO & TEKS) AGAR LEBIH RAPAT  */
        /* ========================================================= */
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
        
        .sidebar-brand h3 { 
            font-size: 11px; 
            margin: 2px 0 0 0; 
            color: #a7f3d0; 
            letter-spacing: 0.5px; 
        }
        /* ========================================================= */
        
        .sidebar.collapsed .sidebar-brand h2, 
        .sidebar.collapsed .sidebar-brand h3,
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
        .sidebar-menu::-webkit-scrollbar { width: 4px; }
        .sidebar-menu::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-size: 14px; font-weight: 500; transition: background 0.2s, color 0.2s; white-space: nowrap; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #047857; color: white; }
        .sidebar-menu span.nav-icon { font-size: 18px; margin-right: 15px; min-width: 20px; text-align: center; }

        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .clock-box { font-size: 12px; color: #a7f3d0; margin-bottom: 12px; font-weight: bold; text-align: center; }
        .btn-action { display: block; text-align: center; padding: 8px; border-radius: 6px; font-size: 13px; font-weight: bold; text-decoration: none; margin-bottom: 8px; white-space: nowrap; transition: background 0.2s; }
        .btn-profile { background: #047857; color: white; }
        .btn-profile:hover { background: #059669; }
        .btn-logout { background: #b91c1c; color: white; }

        /* Main Content */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; background: transparent; }
        
        .top-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; } /* Added flex wrapper */
        .top-header-left { display: flex; align-items: center; gap: 15px; } /* Added left wrapper */
        .mobile-toggle-btn { display: none; background: #047857; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; } /* Added mobile toggle */
        
        .top-header h1 { color: #064e3b; margin: 0 0 5px 0; font-size: 26px; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; }

        /* Tombol Dark Mode */
        .btn-dark-mode {
            background: #047857; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: background 0.3s, transform 0.2s;
        }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-2px); }

        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); margin-bottom: 25px; }
        .card h3 { color: #064e3b; margin-top: 0; margin-bottom: 15px; font-size: 18px; border-bottom: 1px solid rgba(0,0,0,0.06); padding-bottom: 10px; }

        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; font-size: 14px; color: #334155; }
        .info-grid p { margin: 5px 0; }
        
        /* Table Responsive Wrapper */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }

        .table { width: 100%; border-collapse: collapse; margin-top: 10px; min-width: 600px; /* Min width for table */ }
        .table th, .table td { padding: 12px 15px; border-bottom: 1px solid rgba(0,0,0,0.06); font-size: 14px; text-align: left; }
        .table th { background: #f8fafc; color: #1e293b; font-weight: bold; }
        .table tr:hover { background: #f0fdfa; }

        .action-group { display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
        
        .btn { padding: 6px 10px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: bold; display: inline-block; cursor: pointer; border: none; white-space: nowrap; transition: opacity 0.2s; }
        .btn-view { background: #0d9488; color: white; }
        .btn-view:hover { opacity: 0.85; }
        .btn-download { background: #2563eb; color: white; }
        .btn-download:hover { opacity: 0.85; }
        .btn-delete-file { background: #dc2626; color: white; }
        .btn-delete-file:hover { opacity: 0.85; }

        .form-upload-box { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-top: 15px; }
        .form-control { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; outline: none; flex: 1; min-width: 200px; } /* Flex properties added */
        .btn-upload { background: #059669; color: white; padding: 10px 15px; border-radius: 6px; border: none; cursor: pointer; font-weight: bold; transition: opacity 0.2s;} /* Style adjusted */
        .btn-upload:hover { opacity: 0.85; }

        /* Tombol Bawah Styling */
        .bottom-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; flex-wrap: wrap; gap: 15px; } /* Container */
        .bottom-actions-left { display: flex; align-items: center; flex-wrap: wrap; gap: 15px; }

        .btn-danger-all { background: #dc2626; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer; transition: opacity 0.2s; }
        .btn-danger-all:hover { opacity: 0.85; }

        .btn-back-folder { background: #1e293b; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; transition: opacity 0.2s; }
        .btn-back-folder:hover { opacity: 0.85; }
        
        .back-link { color: #64748b; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block; } /* Margin removed */
        .back-link:hover { color: #1e293b; }
        
        .readonly-banner { background: #fef3c7; border-left: 5px solid #f59e0b; padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #92400e; font-size: 14px; }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            
            /* Sidebar menyembunyi di kiri saat mode mobile */
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; padding: 6px 12px; }
            .sidebar .toggle-btn::after { content: ' Tutup'; }

            .main-content { padding: 15px; }
            
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 15px; }
            .top-header-left { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header h1 { font-size: 22px; margin-top: 5px; }
            .top-header p { font-size: 13px; }
            
            .btn-dark-mode { width: 100%; justify-content: center; }
            
            .form-upload-box { flex-direction: column; align-items: stretch; }
            .btn-upload { width: 100%; }
            
            .bottom-actions { flex-direction: column; align-items: stretch; }
            .bottom-actions-left { flex-direction: column; align-items: stretch; width: 100%; }
            .btn-back-folder, .back-link, .btn-danger-all { width: 100%; text-align: center; justify-content: center; margin: 0; padding: 12px;}
        }

        /* ================================================= */
        /* CSS MODE GELAP (DARK MODE)                        */
        /* ================================================= */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .top-header h1 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #cbd5e1 !important; }
        body.dark-mode .card { background-color: #1e293b !important; border-color: #334155 !important; color: #f1f5f9 !important; box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important; }
        body.dark-mode .card h3 { color: #34d399 !important; border-bottom-color: rgba(255,255,255,0.1) !important; }
        body.dark-mode .info-grid { color: #cbd5e1 !important; }
        body.dark-mode .table th { background: #334155 !important; color: #f1f5f9 !important; border-bottom-color: rgba(255,255,255,0.1) !important; }
        body.dark-mode .table td { border-bottom-color: rgba(255,255,255,0.1) !important; color: #cbd5e1 !important; }
        body.dark-mode .table tr:hover { background: #172033 !important; }
        body.dark-mode .readonly-banner { background: #78350f !important; color: #fde68a !important; border-left-color: #d97706 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
        body.dark-mode .btn-download { background: #3b82f6 !important; color: white !important; }
        body.dark-mode .form-control { background: #334155 !important; color: white !important; border-color: #475569 !important; }
    </style>
</head>
<body>

    <!-- Overlay Melayang Untuk Layar Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Pegawai -->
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
                <a href="<?= BASE_URL ?>/pegawai-input">
                    <span class="nav-icon">📤</span>
                    <span class="nav-text">Input Laporan</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history" class="active">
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left">
                <!-- Tombol Menu Mobile Khusus HP -->
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Detail Laporan: <?= htmlspecialchars($report->kategori_laporan ?? '-') ?></h1>
                    <p>Kelola, tinjau, atau unggah ulang berkas dokumen laporan Anda di sini.</p>
                </div>
            </div>
            <!-- TOMBOL DARK MODE -->
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if(!$isMine): ?>
            <div class="readonly-banner">
                🔒 <strong>Mode Hanya Lihat (Read-Only):</strong> Laporan ini diunggah oleh <strong><?= htmlspecialchars($report->nama_lengkap ?? 'Rekan Kerja') ?></strong>. Anda dapat melihat dan meninjau berkas, namun Anda tidak memiliki hak akses untuk menghapus, mengunggah, atau mengubah laporan ini.
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Informasi Laporan -->
        <div class="card">
            <h3>Informasi Permohonan</h3>
            <div class="info-grid">
                <div>
                    <p><strong>Wilayah Kerja:</strong> <?= htmlspecialchars($report->nama_wilayah ?? '-') ?></p>
                    <p><strong>Pegawai Pengunggah:</strong> <?= htmlspecialchars($report->nama_lengkap ?? '-') ?></p>
                </div>
                <div>
                    <p><strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($report->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($report->jam_pemeriksaan ?? '-') ?>)</p>
                    <p><strong>Waktu Upload Sistem:</strong> <?= method_exists('ReportController', 'formatIndoDateTime') ? ReportController::formatIndoDateTime($report->waktu_upload) : htmlspecialchars($report->waktu_upload) ?></p>
                </div>
            </div>
        </div>

        <!-- Daftar Berkas Dokumen yang Diunggah -->
        <div class="card">
            <h3>Daftar Berkas Dokumen yang Diunggah</h3>
            <div class="table-responsive">
                <table class="table">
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
                                        <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" target="_blank" class="btn btn-view">Lihat Berkas</a>
                                        
                                        <!-- TOMBOL DOWNLOAD DAN HAPUS FILE HANYA MUNCUL JIKA MILIK SENDIRI -->
                                        <?php if ($isMine): ?>
                                            <a href="<?= BASE_URL ?>/uploads/reports/<?= htmlspecialchars($f->nama_file_sistem) ?>" download="<?= htmlspecialchars($f->nama_file_asli) ?>" class="btn btn-download">Download</a>
                                            <a href="<?= BASE_URL ?>/delete-file-pegawai?id_file=<?= $f->id_file ?>&id_report=<?= $report->id_report ?>" class="btn btn-delete-file" onclick="return confirm('Yakin ingin menghapus berkas ini?')">Hapus</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b;">Belum ada berkas dokumen yang diunggah.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tambah / Ganti Berkas Dokumen -->
        <?php if ($isMine): ?>
        <div class="card">
            <h3>Tambah / Ganti Berkas Dokumen</h3>
            <form action="<?= BASE_URL ?>/add-file-pegawai" method="POST" enctype="multipart/form-data" class="form-upload-box">
                <input type="hidden" name="id_report" value="<?= $report->id_report ?>">
                
                <select name="jenis_syarat" class="form-control" required>
                    <option value="">-- Pilih Jenis Syarat --</option>
                    <option value="Permohonan Agen">Permohonan Agen</option>
                    <option value="Surat Tugas">Surat Tugas</option>
                    <option value="Berita Acara Pemeriksaan">Berita Acara Pemeriksaan</option>
                    <option value="Dokumentasi Kegiatan">Dokumentasi Kegiatan</option>
                    <option value="Hasil Pemeriksaan">Hasil Pemeriksaan</option>
                    <option value="COP">COP</option>
                    <option value="Berkas PRL">Berkas PRL</option>
                    <option value="Berkas RPL">Berkas RPL</option>
                    <option value="Sertifikat">Sertifikat</option>
                </select>

                <input type="file" name="new_file" class="form-control" required>
                
                <button type="submit" class="btn btn-upload">Unggah File</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- KELOMPOK TOMBOL NAVIGASI BAWAH -->
        <div class="bottom-actions">
            <div class="bottom-actions-left">
                <!-- TOMBOL KEMBALI KE FOLDER PEGAWAI TEPAT (Baru) -->
                <a href="<?= $backToFolderUrl ?>" class="btn-back-folder">
                    &larr; Kembali ke Folder <?= htmlspecialchars($report->nama_lengkap ?? 'Pegawai') ?>
                </a>
                
                <!-- TOMBOL RESET KE AWAL KATEGORI (Lama) -->
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode($report->kategori_laporan) ?>" class="back-link">
                    Kembali ke Menu Awal Kategori
                </a>
            </div>
            
            <?php if ($isMine): ?>
                <a href="<?= BASE_URL ?>/delete-report-pegawai?id=<?= $report->id_report ?>" class="btn-danger-all" onclick="return confirm('Apakah Anda yakin ingin menghapus seluruh laporan ini?')">
                    🗑️ Hapus Seluruh Laporan Ini
                </a>
            <?php endif; ?>
        </div>
    </div>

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

        // Dark Mode Logic (Sinkron Global via localStorage)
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