<?php
// File: views/admin/all_drafts.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Draft Penugasan - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        body { background-color: #f4f9f6; font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; padding: 30px; }
        .container { max-width: 1200px; margin: auto; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .header-title { color: #064e3b; margin-bottom: 25px; border-bottom: 2px solid #cbd5e1; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }

        .btn-back { background: #64748b; color: white; padding: 10px 15px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: bold; }
        .btn-back:hover { background: #475569; }

        .draft-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        
        .draft-card { background: #fffbeb; border: 1px solid #fde68a; padding: 20px; border-radius: 10px; position: relative; transition: 0.3s; }
        .draft-card:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(245, 158, 11, 0.15); }
        
        .status-badge { position: absolute; top: 15px; right: 15px; padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: bold; color: white; }
        .badge-draft { background: #dc2626; }
        .badge-selesai { background: #16a34a; }

        .cat-badge { background: #fef3c7; color: #d97706; padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: bold; display: inline-block; margin-bottom: 10px; }
        
        .draft-card h4 { margin: 0 0 10px 0; color: #1e293b; font-size: 18px; padding-right: 60px; }
        
        .info-box { font-size: 13px; color: #475569; margin-bottom: 15px; background: #f8fafc; padding: 12px; border-radius: 6px; border: 1px dashed #cbd5e1; }
        .info-box span { display: block; margin-bottom: 6px; }

        .action-btns { display: flex; gap: 10px; }
        .btn-lihat { background: #0284c7; color: white; text-decoration: none; padding: 10px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; text-align: center; flex: 1; }
        .btn-hapus { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; text-decoration: none; padding: 10px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; text-align: center; }

        .empty-state { text-align: center; padding: 50px; color: #64748b; font-size: 16px; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-title">
        <h2 style="margin:0;">🗂️ Riwayat Seluruh Penugasan (Draft) Anda</h2>
        <a href="<?= BASE_URL ?>/dashboard-admin" class="btn-back">⬅ Kembali ke Dashboard</a>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert-error">⚠️ <?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <p style="color: #475569; margin-bottom: 25px; line-height:1.5;">Halaman ini menampilkan seluruh draft penugasan yang pernah Anda buat untuk pegawai. Anda dapat memantau mana yang masih kosong dan mana yang sudah diselesaikan oleh pegawai.</p>

    <?php if (empty($all_drafts)): ?>
        <div class="empty-state">
            Belum ada satupun penugasan draft yang pernah Anda buat.
        </div>
    <?php else: ?>
        <div class="draft-grid">
            <?php foreach($all_drafts as $draft): ?>
            <div class="draft-card">
                <?php if($draft->status === 'draft'): ?>
                    <span class="status-badge badge-draft">KOSONG (DRAFT)</span>
                <?php else: ?>
                    <span class="status-badge badge-selesai">SELESAI (DIISI)</span>
                <?php endif; ?>

                <span class="cat-badge"><?= htmlspecialchars($draft->kategori_laporan) ?> - <?= htmlspecialchars($draft->sub_kategori) ?></span>
                
                <h4><?= htmlspecialchars($draft->nama_kapal ?: '(Nama Kapal Belum Diisi)') ?></h4>
                
                <div class="info-box">
                    <span>🏢 <strong>Tujuan Wilayah:</strong> <?= htmlspecialchars($draft->nama_wilayah ?? 'Kantor Induk') ?></span>
                    <span>👤 <strong>Pegawai Eksekutor:</strong> <?= htmlspecialchars($draft->nama_lengkap ?? 'Belum ada') ?></span>
                    <span>⏰ <strong>Waktu Penugasan:</strong> <?= htmlspecialchars($draft->waktu_upload) ?></span>
                </div>
                
                <div class="action-btns">
                    <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $draft->id_report ?>" class="btn-lihat">👁️ Lihat Berkas Pekerjaan</a>
                    <a href="<?= BASE_URL ?>/admin-delete-report?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin menghapus riwayat penugasan ini secara permanen?');" class="btn-hapus">🗑️ Hapus</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>