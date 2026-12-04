<?php
// File: views/public_documents.php
require_once __DIR__ . '/../src/Models/AdminDocument.php';
$jenis = isset($_GET['jenis']) ? trim($_GET['jenis']) : 'SOP';
if (!in_array($jenis, ['SOP','Format Surat Tugas'], true)) { http_response_code(403); exit; }
$documents = AdminDocument::getByJenis($pdo, $jenis);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar <?= htmlspecialchars($jenis) ?> - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        body { 
            background-color: #f4f9f6; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 0; 
            color: #334155; 
            transition: background 0.3s ease, color 0.3s ease; 
        }
        
        .hero { 
            background: linear-gradient(135deg, #022c22 0%, #065f46 50%, #047857 100%); 
            color: white; 
            padding: 40px 20px; 
            text-align: center; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .hero h1 { margin: 0 0 5px 0; font-size: 28px; letter-spacing: 0.5px; }
        .hero p { margin: 0; font-size: 14px; color: #a7f3d0; }

        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .card-container { 
            background: white; 
            border-radius: 12px; 
            padding: 30px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.04); 
            border-top: 5px solid #0d9488; 
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }
        
        .header-box { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid rgba(0,0,0,0.06); padding-bottom: 15px; flex-wrap: wrap; gap: 12px; }
        .header-box h2 { color: #064e3b; margin: 0; font-size: 20px; }
        
        .header-actions { display: flex; align-items: center; gap: 10px; }
        .back-btn { background: #475569; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; transition: opacity 0.2s; }
        .back-btn:hover { opacity: 0.85; }

        /* Tombol Dark Mode */
        .btn-dark-mode {
            background: #047857; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; transition: background 0.3s, transform 0.2s;
        }
        .btn-dark-mode:hover { background: #059669; transform: translateY(-1px); }

        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(0,0,0,0.06); font-size: 14px; vertical-align: middle; transition: color 0.3s ease; }
        th { background: #f8fafc; color: #064e3b; font-weight: bold; }
        tr:hover { background: #f0fdfa; }
        
        /* Mengatur tombol agar sejajar menyamping */
        .action-cell { display: flex; gap: 6px; align-items: center; white-space: nowrap; }
        .btn-view { background: #0d9488; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; transition: opacity 0.2s; }
        .btn-view:hover { opacity: 0.85; }
        .btn-download { background: #10b981; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; transition: opacity 0.2s; }
        .btn-download:hover { opacity: 0.85; }
        
        .empty-text { color: #64748b; text-align: center; padding: 30px; font-style: italic; }

        /* ================================================= */
        /* CSS MODE GELAP (DARK MODE)                          */
        /* ================================================= */
        body.dark-mode { background-color: #0f172a !important; color: #f1f5f9 !important; }
        body.dark-mode .hero { background: linear-gradient(135deg, #022c22 0%, #065f46 50%, #047857 100%) !important; }
        body.dark-mode .card-container { background-color: #1e293b !important; border-color: #34d399 !important; color: #f1f5f9 !important; box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important; }
        body.dark-mode .header-box { border-bottom-color: rgba(255,255,255,0.1) !important; }
        body.dark-mode .header-box h2 { color: #34d399 !important; }
        body.dark-mode th { background: #334155 !important; color: #f1f5f9 !important; border-bottom-color: rgba(255,255,255,0.1) !important; }
        body.dark-mode td { border-bottom-color: rgba(255,255,255,0.1) !important; color: #cbd5e1 !important; }
        body.dark-mode tr:hover { background: #172033 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; }
    </style>
</head>
<body>

    <div class="hero">
        <h1>SILANGKAR</h1>
        <p>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
    </div>

    <div class="container">
        <div class="card-container">
            <div class="header-box">
                <h2>Daftar Dokumen: <?= htmlspecialchars($jenis) ?></h2>
                <div class="header-actions">
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                    <a href="<?= BASE_URL ?>/home" class="back-btn">&larr; Kembali ke Beranda</a>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th>Nama Dokumen</th>
                        <th style="width: 15%;">Ukuran</th>
                        <th style="width: 25%;">Waktu Unggah</th>
                        <th style="width: 20%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($documents) > 0): $no=1; foreach($documents as $doc): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($doc->nama_file_asli) ?></strong></td>
                        <td><?= number_format($doc->ukuran_file / 1024, 2) ?> KB</td>
                        <td><?= $doc->waktu_upload ?></td>
                        <td>
                            <div class="action-cell">
                                <a href="<?= BASE_URL ?>/admin-download-document?id=<?= (int)$doc->id_doc ?>&amp;inline=1" target="_blank" class="btn-view">Lihat</a>
                                <a href="<?= BASE_URL ?>/admin-download-document?id=<?= (int)$doc->id_doc ?>" class="btn-download">Download</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="5" class="empty-text">Belum ada dokumen yang diunggah untuk kategori ini.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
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

        // Fitur Auto-Refresh Halaman setiap 3 detik (3000 milidetik)
        setTimeout(function() {
            window.location.reload();
        }, 3000);
        
    </script>
</body>
</html>