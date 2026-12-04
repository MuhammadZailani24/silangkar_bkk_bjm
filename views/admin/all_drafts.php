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
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        :root {
            --g-900: #064e3b;
            --g-800: #065f46;
            --g-700: #047857;
            --g-500: #10b981;
            --line: rgba(6, 95, 70, 0.10);
            --shadow-card: 0 1px 2px rgba(6, 78, 59, 0.05), 0 14px 34px -14px rgba(6, 78, 59, 0.16);
            --shadow-card-hover: 0 2px 4px rgba(6, 78, 59, 0.05), 0 22px 44px -16px rgba(6, 78, 59, 0.24);
        }

        * { box-sizing: border-box; }
        :focus-visible { outline: 2px solid #34d399; outline-offset: 2px; }

        body {
            background-color: #f4f9f6;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.14), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.07), transparent 60%);
            background-attachment: fixed;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Tahoma, sans-serif;
            -webkit-font-smoothing: antialiased;
            margin: 0;
            padding: 30px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 30px 32px 34px 32px;
            border-radius: 26px;
            border: 1px solid var(--line);
            border-top: 4px solid var(--g-800);
            box-shadow: var(--shadow-card);
        }

        .header-title {
            color: var(--g-900);
            margin-bottom: 24px;
            border-bottom: 1px solid var(--line);
            padding-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header-title h2 { font-size: 22px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.3; }

        .alert-error, .alert-success { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }

        .btn-back {
            background: #64748b;
            color: white;
            padding: 11px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            box-shadow: 0 8px 18px -10px rgba(100, 116, 139, 0.9);
            transition: transform 0.2s, filter 0.2s, background 0.2s;
        }
        .btn-back:hover { background: #475569; transform: translateY(-2px); }

        .draft-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 22px; }

        .draft-card {
            background: #fffbeb;
            border: 1px solid rgba(245, 158, 11, 0.28);
            border-left: 5px solid #f59e0b;
            padding: 22px;
            border-radius: 22px;
            position: relative;
            box-shadow: 0 10px 24px -18px rgba(180, 83, 9, 0.5);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .draft-card:hover { transform: translateY(-4px); box-shadow: 0 22px 36px -18px rgba(180, 83, 9, 0.5); }

        .status-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            color: white;
            letter-spacing: 0.01em;
        }
        .badge-draft { background: #dc2626; box-shadow: 0 8px 14px -8px rgba(220, 38, 38, 0.9); }
        .badge-selesai { background: #16a34a; box-shadow: 0 8px 14px -8px rgba(22, 163, 74, 0.9); }

        .cat-badge { background: #fef3c7; color: #b45309; padding: 5px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; display: inline-block; margin-bottom: 12px; }

        .draft-card h4 { margin: 0 0 12px 0; color: #1e293b; font-size: 18px; font-weight: 800; letter-spacing: -0.01em; line-height: 1.35; padding-right: 60px; }

        .info-box { font-size: 13px; color: #475569; margin-bottom: 16px; background: rgba(255, 255, 255, 0.85); padding: 14px 16px; border-radius: 14px; border: 1px dashed #cbd5e1; line-height: 1.5; }
        .info-box span { display: block; margin-bottom: 8px; }
        .info-box span:last-child { margin-bottom: 0; }
        .info-box strong { color: #334155; }

        .action-btns { display: flex; gap: 10px; }
        .btn-lihat {
            background: #0284c7;
            color: white;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            flex: 1;
            box-shadow: 0 10px 20px -12px rgba(2, 132, 199, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-lihat:hover { transform: translateY(-2px); filter: brightness(1.07); }
        .btn-hapus {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fca5a5;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            transition: transform 0.2s, background 0.2s;
        }
        .btn-hapus:hover { background: #fecaca; transform: translateY(-2px); }

        .empty-state { text-align: center; padding: 56px 24px; color: #64748b; font-size: 16px; line-height: 1.6; background: #f8fafc; border-radius: 20px; border: 1.5px dashed #cbd5e1; }

        @media (max-width: 768px) {
            body { padding: 14px; }
            .container { padding: 20px 16px 24px 16px; border-radius: 20px; }
            .header-title { flex-direction: column; align-items: stretch; }
            .header-title h2 { font-size: 19px; }
            .btn-back { text-align: center; display: block; }
            .draft-grid { grid-template-columns: 1fr; }
            .draft-card { border-radius: 18px; }
            .action-btns { flex-direction: column; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header-title">
        <h2 style="margin:0;">🗂️ Riwayat Seluruh Penugasan (Draft) Anda</h2>
        <a href="<?= BASE_URL ?>/dashboard-admin" class="btn-back">⬅ Kembali ke Dashboard</a>
    </div>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert-success"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert-error">⚠️ <?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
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
                    <a data-post-action="1" href="<?= BASE_URL ?>/admin-delete-report?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin menghapus riwayat penugasan ini secara permanen?');" class="btn-hapus">🗑️ Hapus</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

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