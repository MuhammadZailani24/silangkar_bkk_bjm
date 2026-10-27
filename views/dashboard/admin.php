<?php
/** @var array $reports */
/** @var string $search */
$search = $search ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- PENTING: Meta Viewport agar tampilan responsif di perangkat mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; }
        body { background-color: #e0f2fe; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; }
        
        .header-bar { background: #ffffff; padding: 20px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .header-bar h2 { color: #023e8a; margin: 0; }
        .header-buttons { display: flex; gap: 5px; }
        .logout-btn { background: #b91c1c; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; text-align: center; transition: background 0.3s; }
        .logout-btn:hover { background: #991b1b; }
        .profile-btn { background: #0077b6; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block; text-align: center; transition: background 0.3s; }
        .profile-btn:hover { background: #023e8a; }
        
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }

        /* Search Bar */
        .search-box { background: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); display: flex; gap: 10px; align-items: center; }
        .search-box input { flex: 1; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
        .search-box button { background: #0077b6; color: white; border: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; cursor: pointer; transition: background 0.3s; }
        .search-box button:hover { background: #023e8a; }
        .btn-reset { background: #64748b; color: white; padding: 10px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; display: flex; align-items: center; justify-content: center; transition: background 0.3s; }
        .btn-reset:hover { background: #475569; }

        .kategori-title { color: #023e8a; border-bottom: 3px solid #0077b6; padding-bottom: 5px; margin-top: 30px; display: inline-block; }
        
        /* Responsive Table Wrapper */
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin-bottom: 20px; background: white; }
        
        table { width: 100%; border-collapse: collapse; min-width: 800px; /* Lebar minimum agar tidak hancur saat digeser */ }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { background: #0077b6; color: white; white-space: nowrap; }
        tr:hover { background-color: #f8fafc; }
        
        .badge-wilayah { background: #2a9d8f; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px; display: inline-block; white-space: nowrap; }
        .btn-detail { background: #0284c7; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; white-space: nowrap; transition: opacity 0.3s; }
        .btn-detail:hover { opacity: 0.85; }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            body { padding: 10px; }
            
            .header-bar { flex-direction: column; align-items: stretch; gap: 15px; padding: 15px; text-align: left; }
            .header-bar h2 { font-size: 20px; }
            .header-buttons { flex-direction: column; gap: 10px; }
            .profile-btn, .logout-btn { width: 100%; margin: 0; }
            
            .search-box { flex-direction: column; padding: 15px; }
            .search-box input, .search-box button, .btn-reset { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <div>
            <h2>Panel Administrator - SILANGKAR</h2>
            <p style="margin: 5px 0 0 0; color: #64748b; font-size: 14px;">Monitoring Laporan Seluruh Wilayah Kerja</p>
        </div>
        <div class="header-buttons">
            <a href="<?= BASE_URL ?>/profile" class="profile-btn">Atur Profil</a>
            <a href="<?= BASE_URL ?>/logout" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="content">
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Form Pencarian -->
        <form action="<?= BASE_URL ?>/dashboard-admin" method="GET" class="search-box">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari berdasarkan Kategori, Nama Pegawai, atau Wilayah Kerja...">
            <button type="submit">Cari Laporan</button>
            <?php if(!empty($search)): ?>
                <a href="<?= BASE_URL ?>/dashboard-admin" class="btn-reset">Reset</a>
            <?php endif; ?>
        </form>

        <h3 style="color: #023e8a;">Daftar Laporan Masuk</h3>

        <?php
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
                            <th>Wilayah Kerja</th>
                            <th>Pegawai Pengunggah</th>
                            <th>Sub Kategori</th>
                            <th>Waktu Pemeriksaan</th>
                            <th>Waktu Upload</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $row): ?>
                        <tr>
                            <td><span class="badge-wilayah">📍 <?= htmlspecialchars($row->nama_wilayah) ?></span></td>
                            <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong></td>
                            <td><?= htmlspecialchars($row->sub_kategori) ?></td>
                            <td><?= htmlspecialchars($row->tanggal_pemeriksaan) ?> (<?= htmlspecialchars($row->jam_pemeriksaan) ?>)</td>
                            <td><?= ReportController::formatIndoDateTime($row->waktu_upload) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $row->id_report ?>" class="btn-detail">Periksa Berkas</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; else: ?>
            <div style="background: white; padding: 30px; text-align: center; border-radius: 8px; color: #64748b; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                Tidak ada laporan ditemukan.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>