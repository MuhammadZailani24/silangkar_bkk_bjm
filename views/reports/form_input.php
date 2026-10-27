<?php
// File: views/reports/form_input.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../src/Models/Report.php';
global $pdo;

$id_draft = $_GET['id_draft'] ?? '';
$draft_data = null;
$uploaded_files = [];

// Jika ini adalah draft yang dilanjutkan
if (!empty($id_draft)) {
    $draft_data = Report::getById($pdo, $id_draft);
    if ($draft_data) {
        // PERUBAHAN: Saat pegawai membuka/melanjutkan draft (termasuk draft dari admin),
        // perbarui id_user menjadi pegawai yang sedang login agar di detail tertulis nama pegawai pengunggah yang benar.
        if (isset($_SESSION['id_user']) && strtolower($_SESSION['role'] ?? '') === 'pegawai') {
            $pdo->prepare("UPDATE reports_master SET id_user = ? WHERE id_report = ?")->execute([$_SESSION['id_user'], $id_draft]);
            $draft_data = Report::getById($pdo, $id_draft); // Ambil ulang data terbaru
        }

        $kategori = $draft_data->kategori_laporan;
        $sub = $draft_data->sub_kategori;
        $existing_files = Report::getFilesByReportId($pdo, $id_draft);
        foreach($existing_files as $f) {
            $uploaded_files[$f->jenis_syarat][] = $f;
        }
    }
} else {
    $kategori = $_GET['kategori'] ?? 'COP';
    $sub = $_GET['sub'] ?? 'Tidak Ada';
}

$display_sub = str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub);

if ($kategori === 'SSCC') {
    if ($sub === 'Dalam Kota') {
        $rules = [
            'Surat Tugas' => true,
            'Permohonan Agen' => true,
            'SPK' => true,
            'Dokumentasi' => true,
            'Hasil Pemeriksaan' => true,
            'Berita Acara Pemeriksaan' => true,
            'Sertifikat SSCC' => true
        ];
    } else {
        $rules = [
            'Surat Tugas' => true,
            'Permohonan Agen' => true,
            'SPK' => true,
            'Dokumentasi' => true,
            'Hasil Pemeriksaan' => true,
            'Berita Acara Pemeriksaan' => true,
            'Sertifikat SSCC' => true,
            'Berkas RPL' => false 
        ];
    }
} elseif ($kategori === 'SSCEC') {
    if ($sub === 'Dalam Kota') {
        $rules = [
            'Permohonan Agen' => true, 
            'Surat Tugas' => true, 
            'Berita Acara Pemeriksaan' => true, 
            'Dokumentasi Kegiatan' => true, 
            'Hasil Pemeriksaan Atau Rekomendasi' => true, 
            'Sertifikat' => false 
        ];
    } else {
        $rules = [
            'Permohonan Agen' => true, 
            'Surat Tugas' => true, 
            'Berita Acara Pemeriksaan' => true, 
            'Dokumentasi Kegiatan' => true, 
            'Hasil Pemeriksaan Atau Rekomendasi' => true, 
            'Sertifikat' => false, 
            'Berkas RPL' => false  
        ];
    }
} else {
    $rules = ReportController::getRules($kategori, $sub);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Laporan - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; }
        body { background-color: #e0f2fe; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 800px; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 10px 30px rgba(2, 62, 138, 0.08); margin: auto; }
        h2 { color: #023e8a; margin-top: 0; line-height: 1.4; }
        .badge-sub { background: #2a9d8f; color: white; padding: 4px 10px; border-radius: 6px; font-size: 14px; display: inline-block; margin-top: 5px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; color: #023e8a; font-weight: 600; margin-bottom: 6px; }
        input[type="text"], input[type="date"], input[type="file"] { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; background-color: #f9fafb; font-size: 14px; }
        .file-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .wajib { color: #ef4444; font-weight: bold; }
        .opsional { color: #64748b; font-size: 12px; }
        
        .btn-submit { background-color: #0077b6; color: white; border: none; padding: 14px 24px; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; width: 100%; margin-bottom: 12px; transition: background 0.3s; }
        .btn-submit:hover { background-color: #023e8a; }
        
        .btn-draft { background-color: #f59e0b; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-size: 15px; font-weight: bold; cursor: pointer; width: 100%; transition: background 0.3s; }
        .btn-draft:hover { background-color: #d97706; }

        .back-link { display: inline-block; margin-top: 20px; color: #0077b6; text-decoration: none; font-weight: bold; }
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px; }

        .draft-file-item { display: flex; justify-content: space-between; align-items: center; background: white; padding: 8px 12px; margin-bottom: 6px; border-radius: 6px; border: 1px solid #d1d5db; font-size: 13px; }
        .draft-file-name { color: #0369a1; font-weight: 500; word-break: break-all; margin-right: 10px; }
        .draft-file-delete { color: #dc2626; text-decoration: none; font-weight: bold; background: #fee2e2; padding: 8px 12px; border-radius: 4px; white-space: nowrap; transition: 0.2s; text-align: center; }

        @media (max-width: 768px) {
            body { padding: 10px; }
            .container { padding: 20px 15px; }
            h2 { font-size: 22px; }
            .draft-file-item { flex-direction: column; align-items: stretch; gap: 10px; }
            .draft-file-delete { width: 100%; }
            .btn-submit { font-size: 15px; padding: 12px 20px; }
            .btn-draft { font-size: 14px; padding: 12px 20px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><?= !empty($id_draft) ? 'Lanjutkan Draft:' : 'Form Input Laporan:' ?> <?= htmlspecialchars($kategori) ?> 
            <?php if($sub !== 'Tidak Ada'): ?>
                <span class="badge-sub"><?= htmlspecialchars($display_sub) ?></span>
            <?php endif; ?>
        </h2>

        <?php if(!empty($id_draft)): ?>
            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 10px 15px; margin-bottom: 20px; font-size: 13px; color: #92400e;">
                ℹ️ Anda sedang melanjutkan draft bersama milik Wilayah Kerja Anda. Jika Anda menyimpan atau men-submit laporan ini, nama Anda akan tercatat sebagai pegawai pengunggah.
            </div>
        <?php endif; ?>

        <p style="color: #64748b; font-size: 14px; margin-bottom: 25px;">Unggah dokumen pendukung sesuai syarat. Setiap syarat dapat diunggah hingga 10 file sekaligus.</p>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/process-upload" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_draft" value="<?= htmlspecialchars($id_draft) ?>">
            <input type="hidden" name="kategori_laporan" value="<?= htmlspecialchars($kategori) ?>">
            
            <input type="hidden" name="sub_kategori" value="<?= htmlspecialchars($sub) ?>">

            <div class="form-group">
                <label>Nama Kapal <span class="wajib">*</span></label>
                <input type="text" name="nama_kapal" required placeholder="Masukkan nama kapal yang diperiksa" value="<?= htmlspecialchars($draft_data->nama_kapal ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Tanggal Pemeriksaan <span class="wajib">*</span></label>
                <input type="date" name="tanggal_pemeriksaan" required value="<?= htmlspecialchars($draft_data->tanggal_pemeriksaan ?? date('Y-m-d')) ?>">
            </div>

            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin-bottom: 20px;">

            <?php foreach($rules as $syarat => $is_wajib): 
                $is_already_uploaded = !empty($uploaded_files[$syarat]);
                $is_wajib_html = ($is_wajib && !$is_already_uploaded) ? 'required' : '';
            ?>
                <div class="file-box">
                    <label>
                        <?= htmlspecialchars($syarat) ?> 
                        <?php if($is_wajib): ?>
                            <span class="wajib">(Wajib)</span>
                        <?php else: ?>
                            <span class="opsional">(Opsional)</span>
                        <?php endif; ?>
                    </label>

                    <?php if($is_already_uploaded): ?>
                        <div style="margin: 10px 0; padding: 12px; border: 1px solid #bbf7d0; border-radius: 6px; background-color: #f0fdf4;">
                            <strong style="color: #166534; display: block; margin-bottom: 8px; font-size: 13px;">✔ Berkas tersimpan di draft:</strong>
                            <ul style="list-style-type: none; padding-left: 0; margin: 0;">
                                <?php foreach($uploaded_files[$syarat] as $file): ?>
                                    <li class="draft-file-item">
                                        <span class="draft-file-name">
                                            📄 <?= htmlspecialchars($file->nama_file_asli) ?>
                                        </span>
                                        <a href="<?= BASE_URL ?>/delete-file-pegawai?id_file=<?= $file->id_file ?>&id_report=<?= $id_draft ?>&from=draft" onclick="return confirm('Yakin ingin menghapus file ini dari draft?');" class="draft-file-delete">
                                            🗑️ Hapus
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <input type="file" name="files[<?= htmlspecialchars($syarat) ?>][]" multiple <?= $is_wajib_html ?>>
                    <small style="color: #64748b; margin-top: 6px; display: block;">Maksimal 10 file (Format: PDF / Gambar) - Tambahkan file jika perlu</small>
                </div>
            <?php endforeach; ?>

            <button type="submit" name="action" value="submit" class="btn-submit">🚀 Kirim Laporan Pemeriksaan (Selesai)</button>
            <button type="submit" name="action" value="draft" class="btn-draft" formnovalidate>💾 Simpan ke Draft (Bisa Dilanjutkan Nanti)</button>
        </form>

        <a href="<?= BASE_URL ?>/pegawai-input" class="back-link">&larr; Kembali ke Pilihan Kategori</a>
    </div>
</body>
</html>