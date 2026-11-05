<?php
// File: views/reports/form_input.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../src/Models/Report.php';
global $pdo;

// ==========================================================================
// AUTO PATCH DATABASE (khusus GENDEC)
// Mencari kolom `jenis_syarat` di database aktif. Jika tipenya ENUM/SET atau
// VARCHAR yang terlalu pendek (sehingga menolak "Cargo Manifest" &
// "Manifest Penumpang"), kolom otomatis diubah menjadi VARCHAR(150).
// Data lama tidak hilang. Berjalan sekali per sesi, gagal pun halaman tetap jalan.
// ==========================================================================
if (!function_exists('gendec_auto_patch_db')) {
    function gendec_auto_patch_db($pdo) {
        if (!empty($_SESSION['_gendec_patch_ok'])) return;
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') return;

            $cols = $pdo->query(
                "SELECT TABLE_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE, COLUMN_DEFAULT
                   FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'jenis_syarat'"
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($cols as $c) {
                $tipe  = strtolower($c['DATA_TYPE']);
                $panjang = (int)$c['CHARACTER_MAXIMUM_LENGTH'];
                $perlu = in_array($tipe, ['enum', 'set'], true)
                      || (in_array($tipe, ['varchar', 'char'], true) && $panjang < 100);
                if (!$perlu) continue;

                $tabel = str_replace('`', '``', $c['TABLE_NAME']);
                $null  = ($c['IS_NULLABLE'] === 'YES') ? 'NULL' : 'NOT NULL';
                $def   = ($c['COLUMN_DEFAULT'] !== null) ? ' DEFAULT ' . $pdo->quote($c['COLUMN_DEFAULT']) : '';
                $pdo->exec("ALTER TABLE `{$tabel}` MODIFY `jenis_syarat` VARCHAR(150) {$null}{$def}");
            }
            $_SESSION['_gendec_patch_ok'] = true;
        } catch (Throwable $e) {
            error_log('[SILANGKAR] Auto patch GENDEC gagal: ' . $e->getMessage());
        }
    }
}

$id_draft = $_GET['id_draft'] ?? '';
$draft_data = null;
$uploaded_files = [];

// Jika ini adalah draft yang dilanjutkan
if (!empty($id_draft)) {
    $draft_data = Report::getById($pdo, $id_draft);
    if ($draft_data) {
        if (isset($_SESSION['id_user']) && strtolower($_SESSION['role'] ?? '') === 'pegawai') {
            $pdo->prepare("UPDATE reports_master SET id_user = ? WHERE id_report = ?")->execute([$_SESSION['id_user'], $id_draft]);
            $draft_data = Report::getById($pdo, $id_draft); 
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

// GENDEC: syarat lama dipertahankan + tambah Cargo Manifest & Manifest Penumpang
if ($kategori === 'GENDEC') {
    gendec_auto_patch_db($pdo);
    if (!is_array($rules)) { $rules = []; }
    foreach (['Cargo Manifest', 'Manifest Penumpang'] as $syarat_baru) {
        if (!array_key_exists($syarat_baru, $rules)) {
            $rules[$syarat_baru] = true; // true = Wajib, ubah ke false jika ingin Opsional
        }
    }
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
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        :root {
            --b-900: #023e8a;
            --b-600: #0077b6;
            --b-100: #e0f2fe;
            --teal: #2a9d8f;
            --line: rgba(2, 62, 138, 0.10);
            --shadow-card: 0 1px 2px rgba(2, 62, 138, 0.05), 0 18px 40px -16px rgba(2, 62, 138, 0.20);
        }

        * { box-sizing: border-box; }
        :focus-visible { outline: 2px solid var(--b-600); outline-offset: 2px; }

        body {
            background-color: #e0f2fe;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(0, 119, 182, 0.16), transparent 60%),
                radial-gradient(700px 380px at 10% 110%, rgba(42, 157, 143, 0.14), transparent 60%);
            background-attachment: fixed;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            -webkit-font-smoothing: antialiased;
            margin: 0;
            padding: 28px 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 800px;
            background: #ffffff;
            padding: 34px 36px 38px 36px;
            border-radius: 28px;
            border: 1px solid var(--line);
            border-top: 4px solid var(--b-600);
            box-shadow: var(--shadow-card);
            margin: auto;
        }

        h2 { color: var(--b-900); margin-top: 0; line-height: 1.4; font-size: 24px; font-weight: 800; letter-spacing: -0.02em; }
        .badge-sub { background: var(--teal); color: white; padding: 5px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; display: inline-block; margin-top: 5px; letter-spacing: 0; vertical-align: middle; box-shadow: 0 8px 16px -10px rgba(42, 157, 143, 0.9); }

        .form-group { margin-bottom: 22px; }
        label { display: block; color: var(--b-900); font-weight: 700; font-size: 14px; margin-bottom: 8px; line-height: 1.5; }

        input[type="text"], input[type="date"], input[type="file"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            background-color: #f9fafb;
            font-size: 14px;
            font-family: inherit;
            color: #1e293b;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }
        input[type="text"]::placeholder { color: #94a3b8; }
        input[type="text"]:hover, input[type="date"]:hover { border-color: #94a3b8; }
        input[type="text"]:focus, input[type="date"]:focus { outline: none; background-color: #ffffff; border-color: var(--b-600); box-shadow: 0 0 0 4px rgba(0, 119, 182, 0.16); }

        input[type="file"] { border: 1.5px dashed rgba(2, 62, 138, 0.30); background-color: #ffffff; padding: 10px 12px; color: #475569; cursor: pointer; }
        input[type="file"]:hover { border-color: var(--b-600); background-color: #f0f9ff; }
        input[type="file"]::file-selector-button {
            background: var(--b-100);
            color: var(--b-900);
            border: none;
            padding: 8px 14px;
            border-radius: 10px;
            font-weight: 700;
            font-family: inherit;
            font-size: 13px;
            margin-right: 12px;
            cursor: pointer;
            transition: background 0.2s;
        }
        input[type="file"]::file-selector-button:hover { background: #bae6fd; }

        .file-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 18px 20px; border-radius: 18px; margin-bottom: 16px; transition: border-color 0.25s, box-shadow 0.25s; }
        .file-box:hover { border-color: rgba(0, 119, 182, 0.35); box-shadow: 0 14px 28px -20px rgba(2, 62, 138, 0.45); }
        .wajib { color: #ef4444; font-weight: 700; }
        .opsional { color: #64748b; font-size: 12px; font-weight: 500; }

        .btn-submit {
            background: linear-gradient(135deg, var(--b-600), var(--b-900));
            color: white;
            border: none;
            padding: 15px 24px;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            width: 100%;
            margin-bottom: 12px;
            box-shadow: 0 16px 30px -14px rgba(2, 62, 138, 0.8);
            transition: transform 0.2s, filter 0.2s, box-shadow 0.2s;
        }
        .btn-submit:hover { background: linear-gradient(135deg, var(--b-600), var(--b-900)); filter: brightness(1.1); transform: translateY(-2px); }

        .btn-draft {
            background-color: #f59e0b;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            width: 100%;
            box-shadow: 0 14px 26px -14px rgba(217, 119, 6, 0.9);
            transition: transform 0.2s, background 0.3s;
        }
        .btn-draft:hover { background-color: #d97706; transform: translateY(-2px); }

        .back-link { display: inline-block; margin-top: 22px; color: var(--b-600); text-decoration: none; font-weight: 700; padding: 10px 16px; border-radius: 12px; transition: background 0.2s, color 0.2s; }
        .back-link:hover { background: var(--b-100); color: var(--b-900); }

        .alert-error, .alert-success { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }

        /* Info draft & berkas tersimpan (inline style di HTML, dirapikan lewat selector atribut) */
        div[style*="background: #fef3c7"] { border-radius: 14px !important; padding: 14px 18px !important; line-height: 1.6; border: 1px solid rgba(245, 158, 11, 0.25); border-left: 4px solid #f59e0b !important; }
        div[style*="border: 1px solid #bbf7d0"] { border-radius: 14px !important; padding: 14px 16px !important; }

        .draft-file-item { display: flex; justify-content: space-between; align-items: center; background: white; padding: 9px 12px; margin-bottom: 8px; border-radius: 12px; border: 1px solid #d1d5db; font-size: 13px; }
        .draft-file-item:last-child { margin-bottom: 0; }
        .draft-file-name { color: #0369a1; font-weight: 600; word-break: break-all; margin-right: 10px; }
        .draft-file-delete { color: #dc2626; text-decoration: none; font-weight: 700; background: #fee2e2; padding: 8px 14px; border-radius: 10px; white-space: nowrap; transition: background 0.2s, transform 0.2s; text-align: center; }
        .draft-file-delete:hover { background: #fecaca; transform: translateY(-1px); }

        @media (max-width: 768px) {
            body { padding: 10px; }
            .container { padding: 22px 16px 26px 16px; border-radius: 22px; }
            h2 { font-size: 21px; }
            .file-box { padding: 16px 14px; border-radius: 16px; }
            .draft-file-item { flex-direction: column; align-items: stretch; gap: 10px; }
            .draft-file-delete { width: 100%; }
            .btn-submit { font-size: 15px; padding: 13px 20px; }
            .btn-draft { font-size: 14px; padding: 12px 20px; }
            .back-link { display: block; text-align: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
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
                <label><?= ($kategori === 'GENDEC') ? 'Nama Pesawat' : 'Nama Kapal' ?> <span class="wajib">*</span></label>
                <input type="text" name="nama_kapal" required placeholder="Masukkan nama <?= ($kategori === 'GENDEC') ? 'pesawat' : 'kapal' ?> yang diperiksa" value="<?= htmlspecialchars($draft_data->nama_kapal ?? '') ?>">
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
                    
                    <input type="file" name="files[<?= htmlspecialchars($syarat) ?>][]" multiple <?= $is_wajib_html ?> accept=".pdf, .xls, .xlsx, .doc, .docx, image/*">
                    <small style="color: #64748b; margin-top: 6px; display: block;">Maksimal 10 file (Format: PDF / Excel / Word / Gambar) - Tambahkan file jika perlu</small>
                </div>
            <?php endforeach; ?>

            <button type="submit" name="action" value="submit" class="btn-submit">🚀 Kirim Laporan Pemeriksaan (Selesai)</button>
            <button type="submit" name="action" value="draft" class="btn-draft" formnovalidate>💾 Simpan ke Draft (Bisa Dilanjutkan Nanti)</button>
        </form>

        <a href="<?= BASE_URL ?>/pegawai-input" class="back-link">&larr; Kembali ke Pilihan Kategori</a>
    </div>
</body>
</html>