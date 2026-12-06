<?php
/** @var array $reports */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$kategori = $_GET['kategori'] ?? null;
$subKategori = $_GET['sub'] ?? null;

// Kategori yang tidak punya sub kategori (langsung ke Wilayah Kerja)
$kategoriTanpaSub = ['GENDEC', 'OMKABA'];

// BYPASS UNTUK GENDEC & OMKABA: Secara paksa mendefinisikan subKategori agar langsung melompat
if (in_array($kategori, $kategoriTanpaSub, true) && empty($subKategori)) {
    $subKategori = 'Tidak Ada';
}

$wilker = $_GET['wilker'] ?? null;
$tahun = $_GET['tahun'] ?? null;
$bulan = $_GET['bulan'] ?? null;
$tanggal = $_GET['tanggal'] ?? null;
$pegawai = $_GET['pegawai'] ?? null;

$current_user_id = $_SESSION['id_user'] ?? 0;
$isReportEditableByUser = function($row) use ($pdo) {
    return Report::canEdit($pdo, $row);
};

$groupedData = [];
$bulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

if (!empty($reports)) {
    usort($reports, function($a, $b) {
        $tglA = !empty($a->tanggal_pemeriksaan) ? $a->tanggal_pemeriksaan : date('Y-m-d', strtotime($a->waktu_upload));
        $tglB = !empty($b->tanggal_pemeriksaan) ? $b->tanggal_pemeriksaan : date('Y-m-d', strtotime($b->waktu_upload));
        if ($tglA == $tglB) {
            return strtotime($b->waktu_upload) - strtotime($a->waktu_upload);
        }
        return strtotime($tglB) - strtotime($tglA);
    });

    foreach ($reports as $row) {
        $sub = !empty($row->sub_kategori) ? $row->sub_kategori : 'Dalam Kota';
        // FIX GENDEC & OMKABA
        if (in_array($kategori, $kategoriTanpaSub, true)) {
            $sub = 'Tidak Ada';
        }
        $w_name = !empty($row->nama_wilayah) ? $row->nama_wilayah : 'Kantor Induk';
        $tgl_acuan = !empty($row->tanggal_pemeriksaan) ? $a_tgl = $row->tanggal_pemeriksaan : date('Y-m-d', strtotime($row->waktu_upload));
        $timestamp = strtotime($tgl_acuan);
        $y = date('Y', $timestamp);
        $m = date('m', $timestamp);
        $m_name = $bulanIndo[$m];
        $d = date('d-m-Y', $timestamp);
        $p_name = Report::archiveOwnerName($row);
        
        if (!$subKategori) {
            $groupedData[$sub] = true;
        } elseif ($subKategori == $sub && !$wilker) {
            $groupedData[$w_name] = true;
        } elseif ($subKategori == $sub && $wilker == $w_name && !$tahun) {
            $groupedData[$y] = true;
        } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && !$bulan) {
            $groupedData[$m_name] = true;
        } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && !$tanggal) {
            $groupedData[$d] = true;
        } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && $tanggal == $d && !$pegawai) {
            $groupedData[$p_name] = true;
        } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && $tanggal == $d && $pegawai == $p_name) {
            $groupedData[(int)$row->id_report] = $row;
        }
    }

    if (!$subKategori && !empty($groupedData)) {
        ksort($groupedData);
    }
}

$backUrl = BASE_URL . "/pegawai-history";
if ($pegawai) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan) . "&tanggal=" . urlencode($tanggal);
} elseif ($tanggal) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan);
} elseif ($bulan) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun);
} elseif ($tahun) {
    $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker);
} elseif ($wilker) {
    if (in_array($kategori, $kategoriTanpaSub, true)) {
        $backUrl = BASE_URL . "/pegawai-history"; 
    } else {
        $backUrl .= "?kategori=" . urlencode($kategori) . "&sub=" . urlencode($subKategori);
    }
} elseif ($subKategori) {
    $backUrl .= "?kategori=" . urlencode($kategori);
}

$displaySubKategori = $subKategori ? str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $subKategori) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan - SILANGKAR</title>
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
            height: 100vh;
            overflow: hidden;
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
            position: relative;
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

        .sidebar-brand h3 {
            font-size: 11px;
            font-weight: 500;
            line-height: 1.45;
            margin: 4px 0 0 0;
            padding: 0 8px;
            color: var(--g-200);
            letter-spacing: 0.2px;
            z-index: 2;
        }

        .sidebar.collapsed .sidebar-brand h2,
        .sidebar.collapsed .sidebar-brand h3,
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
        .main-content { flex: 1; min-width: 0; padding: 28px 32px; background: transparent; overflow-y: auto; box-sizing: border-box; }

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

        /* Header halaman (di halaman ini .top-header adalah bar-nya) */
        .top-header {
            margin-bottom: 26px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .top-header-content h2 { color: var(--g-900); margin: 0 0 4px 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header-content p { color: #475569; margin: 0; font-size: 14px; line-height: 1.5; }

        .header-action-wrapper { display: flex; align-items: center; gap: 12px; }
        .back-btn {
            background: #475569;
            color: white;
            padding: 10px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            display: inline-block;
            box-shadow: 0 8px 18px -10px rgba(71, 85, 105, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .back-btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

        /* Pencarian */
        .search-container { position: relative; margin-bottom: 30px; width: 100%; max-width: 620px; }
        #realtimeSearch {
            width: 100%;
            padding: 15px 20px 15px 48px;
            border-radius: 16px;
            border: 1.5px solid #cbd5e1;
            font-size: 15px;
            font-family: inherit;
            outline: none;
            transition: all 0.3s;
            box-shadow: var(--shadow-card);
            background: #ffffff url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%2364748b" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/></svg>') no-repeat 18px center;
        }
        #realtimeSearch::placeholder { color: #94a3b8; }
        #realtimeSearch:focus { border-color: #0d9488; box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.15), var(--shadow-card); }
        .search-dropdown { position: absolute; top: 100%; left: 0; right: 0; background: white; border-radius: 18px; box-shadow: 0 24px 50px -18px rgba(6, 78, 59, 0.35); max-height: 350px; overflow-y: auto; z-index: 1000; display: none; margin-top: 8px; border: 1px solid var(--line); }
        .search-dropdown.show { display: block; animation: slideDown 0.2s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .search-item { padding: 14px 20px; border-bottom: 1px solid #f1f5f9; display: flex; flex-direction: column; text-decoration: none; color: #334155; transition: background 0.2s; }
        .search-item:last-child { border-bottom: none; }
        .search-item:hover { background: #f0fdfa; }
        .search-item-title { font-weight: 700; color: var(--g-900); font-size: 15px; display: flex; align-items: center; gap: 8px; }
        .search-item-meta { font-size: 12px; color: #64748b; margin-top: 6px; display: flex; gap: 12px; flex-wrap: wrap; }
        .search-empty { padding: 16px; text-align: center; color: #64748b; font-size: 14px; font-style: italic; }
        .search-badge-mine { background: #d1fae5; color: #065f46; font-size: 10px; padding: 3px 9px; border-radius: 999px; font-weight: 700; }

        /* Kartu kategori utama */
        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 22px; }
        .card-modul {
            background: white;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #0d9488;
            box-shadow: var(--shadow-card);
            text-align: center;
            padding: 26px 22px;
            transition: all 0.4s ease;
            text-decoration: none;
            display: block;
        }
        .card-modul:hover { background-color: #f0fdfa !important; transform: translateY(-6px); box-shadow: var(--shadow-card-hover); }
        .card-modul img { width: 90px; height: 90px; object-fit: contain; margin-bottom: 14px; transition: transform 0.4s; }
        .card-modul:hover img { transform: scale(1.08); }
        .card-modul h3 { color: var(--g-900); margin: 8px 0 6px 0; font-size: 20px; font-weight: 800; letter-spacing: -0.01em; }
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.6; }
        .subtitle {
            color: #0d9488;
            font-size: 12px;
            font-weight: 700;
            text-transform: none;
            letter-spacing: 0.01em;
            margin-bottom: 12px;
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(13, 148, 136, 0.10);
            background: color-mix(in srgb, currentColor 12%, transparent);
        }

        /* Kartu navigasi bertingkat */
        .grid-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 22px; }
        .card-nav {
            background: white;
            border-radius: 22px;
            border: 1px solid var(--line);
            border-top: 4px solid #0d9488;
            box-shadow: var(--shadow-card);
            padding: 28px 22px;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: all 0.4s ease;
        }
        .card-nav:hover { transform: translateY(-5px); background-color: #f0fdfa; box-shadow: var(--shadow-card-hover); }
        .card-nav.sub { border-top-color: #10b981; }
        .card-nav.wilker { border-top-color: #8b5cf6; }
        .card-nav.year { border-top-color: #0284c7; }
        .card-nav.month { border-top-color: #d97706; }
        .card-nav h3 { color: var(--g-900); margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.01em; }
        .card-nav span {
            color: #0f766e;
            font-size: 12px;
            text-transform: none;
            letter-spacing: 0.01em;
            font-weight: 700;
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
            background: rgba(13, 148, 136, 0.10);
            background: color-mix(in srgb, currentColor 12%, transparent);
        }
        .card-nav.sub span { color: #047857; }
        .card-nav.wilker span { color: #7c3aed; }
        .card-nav.year span { color: #0369a1; }
        .card-nav.month span { color: #b45309; }

        /* Daftar tanggal */
        .list-vertical { display: flex; flex-direction: column; gap: 12px; }
        .card-list-date {
            background: white;
            border: 1px solid var(--line);
            border-left: 5px solid #0d9488;
            padding: 18px 22px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #1e293b;
            box-shadow: var(--shadow-card);
            transition: all 0.3s ease;
        }
        .card-list-date:hover { background: #f0fdfa; transform: translateX(5px); box-shadow: var(--shadow-card-hover); }
        .card-list-date .date-text { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--g-900); }
        .card-list-date .date-arrow { color: #0d9488; font-weight: 700; font-size: 14px; }

        /* Folder pegawai */
        .grid-folder { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; }
        .card-folder {
            background: white;
            border: 1px solid var(--line);
            border-top: 4px solid #0d9488;
            border-radius: 22px;
            padding: 26px 20px;
            text-align: center;
            text-decoration: none;
            color: #334155;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-card);
        }
        .card-folder:hover { background: #f0fdfa; border-color: #0d9488; transform: translateY(-4px); box-shadow: var(--shadow-card-hover); }
        .card-folder .icon { font-size: 40px; }
        .card-folder .name { font-weight: 700; font-size: 15px; color: var(--g-900); }

        /* Kartu dokumen (tahap akhir) */
        div[style*="background: white; border-radius: 12px"] {
            border-radius: 24px !important;
            padding: 26px 28px !important;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            box-shadow: var(--shadow-card) !important;
        }
        div[style*="background: white; border-radius: 12px"] > h3 {
            border-bottom: 1px solid var(--line) !important;
            padding-bottom: 14px !important;
            margin-bottom: 4px !important;
            font-size: 17px !important;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        /* Pesan kosong (inline style di HTML) */
        p[style*="color: #64748b"] {
            background: white;
            border: 1px solid var(--line);
            border-radius: 18px !important;
            padding: 20px 24px !important;
            line-height: 1.6;
        }
        .grid-history p[style*="color: #64748b"] { grid-column: 1 / -1; }

        .grid-history { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px; margin-top: 18px; }
        .history-card {
            background: white;
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 22px;
            position: relative;
            box-shadow: var(--shadow-card);
            transition: all 0.3s ease;
        }
        .history-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-card-hover); }
        .history-card.mine { border-left: 5px solid #10b981; }
        .history-card.others { border-left: 5px solid #94a3b8; background: #f8fafc; }

        .badge-mine, .badge-others { font-size: 11px; padding: 5px 11px; border-radius: 999px; font-weight: 700; position: absolute; top: 18px; right: 18px; }
        .badge-mine { background: #d1fae5; color: #065f46; }
        .badge-others { background: #e2e8f0; color: #475569; }

        .doc-title { font-size: 16px; color: var(--g-900); margin: 0 0 10px 0; padding-right: 90px; word-break: break-all; font-weight: 800; }
        .doc-meta { font-size: 13px; color: #475569; margin: 0 0 18px 0; line-height: 1.7; }

        .btn-kelola, .btn-readonly {
            padding: 9px 16px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
            transition: transform 0.2s, filter 0.2s, background 0.2s;
        }
        .btn-kelola { background: #0d9488; color: white; box-shadow: 0 10px 20px -12px rgba(13, 148, 136, 0.9); }
        .btn-kelola:hover { transform: translateY(-2px); filter: brightness(1.08); }
        .btn-readonly { background: #e2e8f0; color: #334155; }
        .btn-readonly:hover { background: #cbd5e1; transform: translateY(-2px); }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; width: auto; height: auto; padding: 7px 12px; border-color: transparent; }
            .sidebar .toggle-btn::after { content: ' Tutup'; font-weight: 700; font-family: inherit; }
            .main-content { padding: 14px; }
            .top-header { flex-direction: column; align-items: stretch; gap: 14px; padding: 14px; border-radius: 18px; }
            .top-header-left { flex-direction: column; align-items: flex-start; gap: 10px; }
            .top-header-content h2 { font-size: 19px; margin-top: 2px; }
            .top-header-content p { font-size: 13px; }
            .header-action-wrapper { flex-direction: column; align-items: stretch; gap: 10px; }
            .back-btn, .btn-dark-mode { width: 100%; text-align: center; justify-content: center; }
            .grid-container, .grid-nav, .grid-history, .grid-folder { grid-template-columns: 1fr; gap: 16px; }
            .card-modul, .card-nav, .card-folder, .history-card { border-radius: 20px; }
            .card-list-date { flex-direction: column; align-items: stretch; gap: 10px; text-align: center; }
            div[style*="background: white; border-radius: 12px"] { padding: 18px 16px !important; border-radius: 20px !important; }
            .doc-title { padding-right: 0; margin-top: 30px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }

        /* DARK MODE */
        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-header { background: rgba(30, 41, 59, 0.75); border-color: #334155; box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6); }
        body.dark-mode .top-header-content h2 { color: #f8fafc !important; }
        body.dark-mode .top-header-content p { color: #cbd5e1 !important; }
        body.dark-mode .card-modul {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .card-nav {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .card-list-date {
            background-color: #1e293b !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .card-folder {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .history-card {
            background-color: #1e293b !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            color: #f1f5f9 !important;
        }
        body.dark-mode .card-modul h3, body.dark-mode .card-nav h3, body.dark-mode .card-folder .name, body.dark-mode .date-text, body.dark-mode .doc-title { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .doc-meta { color: #cbd5e1 !important; }
        body.dark-mode .card-nav span { color: #cbd5e1 !important; }
        body.dark-mode .history-card.others { background-color: #172033 !important; }
        body.dark-mode .badge-mine { background: rgba(16, 185, 129, 0.2); color: #a7f3d0; }
        body.dark-mode .badge-others { background: #334155; color: #cbd5e1; }
        body.dark-mode .btn-readonly { background: #334155; color: #e2e8f0; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode div[style*="background: white; border-radius: 12px"] {
            background: #1e293b !important;
            border-right-color: #334155;
            border-bottom-color: #334155;
            border-left-color: #334155;
            border-top-color: #10b981;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6) !important;
        }
        body.dark-mode div[style*="background: white; border-radius: 12px"] > h3 { color: #34d399 !important; border-bottom-color: #334155 !important; }
        body.dark-mode p[style*="color: #64748b"] { background: #1e293b; border-color: #334155; color: #94a3b8 !important; }

        body.dark-mode #realtimeSearch { background-color: #1e293b; color: #f1f5f9; border-color: #334155; }
        body.dark-mode #realtimeSearch:focus { border-color: #34d399; box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18); }
        body.dark-mode .search-dropdown { background-color: #1e293b; border-color: #334155; box-shadow: 0 24px 50px -18px rgba(0, 0, 0, 0.7); }
        body.dark-mode .search-item { border-bottom-color: #334155; color: #cbd5e1; }
        body.dark-mode .search-item:hover { background-color: #0f172a; }
        body.dark-mode .search-item-title { color: #34d399; }
        body.dark-mode .search-badge-mine { background: rgba(16, 185, 129, 0.2); color: #a7f3d0; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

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
                <a href="<?= BASE_URL ?>/pegawai-draft">
                    <span class="nav-icon">📝</span>
                    <span class="nav-text">Daftar Draft</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history" class="active">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Riwayat Upload</span>
                </a>

                <a href="<?= BASE_URL ?>/pegawai-jadwal">
    <span class="nav-icon">📅</span>
    <span class="nav-text">Jadwal Pos Pelayanan</span>
</a>
            </div>
        </div>

        <div class="sidebar-footer">
            <div id="realtime-clock" class="clock-box">Memuat Waktu...</div>
            <div class="footer-btns">
                <a href="<?= BASE_URL ?>/profile" class="btn-action btn-profile">Atur Profil</a>
                <a data-post-action="1" href="<?= BASE_URL ?>/logout" class="btn-action btn-logout">Logout</a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <?php if ($subKategori): ?>
        <div class="search-container">
            <input type="text" id="realtimeSearch" placeholder="Cari Nama Kapal, Pegawai, atau Tanggal (Cth: TB Berkah atau 2026-10)..." autocomplete="off">
            <div id="searchResults" class="search-dropdown">
                <!-- Hasil AJAX Dropdown -->
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$kategori): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Riwayat Laporan Transparan</h2>
                        <p>Pilih kategori di bawah ini untuk melihat arsip dokumen secara bertingkat.</p>
                    </div>
                </div>
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
            </div>

            <div class="grid-container">
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('COP') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_cop.webp" alt="COP">
                    <h3>Riwayat COP</h3>
                    <p>Certificate of Pratique<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('PHQC 14+') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_phqc14+.webp" alt="PHQC 14+">
                    <h3>Riwayat PHQC 14+</h3>
                    <p>Port Health Quarantine Clearance<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SSCEC') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_sscec.webp" alt="SSCEC">
                    <h3>Riwayat SSCEC</h3>
                    <p>Ship Sanitation Control Exemption<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SSCC') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_sscc.webp" alt="SSCC">
                    <h3>Riwayat SSCC</h3>
                    <p>Ship Sanitation Control Certificate<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('SP3K') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_sp3k.webp" alt="SP3K">
                    <h3>Riwayat SP3K</h3>
                    <p>Sertifikat Pengawasan Obat & Alat<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>

                <!-- OMKABA -->
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('OMKABA') ?>&sub=<?= urlencode('Tidak Ada') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_omkaba.webp" alt="OMKABA">
                    <h3>Riwayat OMKABA</h3>
                    <p>Pengawasan OMKABA<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>

                <!-- GENDEC Dipindah Paling Belakang -->
                <a href="<?= BASE_URL ?>/pegawai-history?kategori=<?= urlencode('GENDEC') ?>&sub=<?= urlencode('Tidak Ada') ?>" class="card-modul">
                    <img src="<?= BASE_URL ?>/assets/img/logo_gendec.webp" alt="GENDEC">
                    <h3>Riwayat GENDEC</h3>
                    <p>General Declaration<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                </a>
            </div>

        <?php elseif (!$subKategori): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Kategori: <?= htmlspecialchars($kategori) ?></h2>
                        <p>Pilih Sub Kategori Pemeriksaan (NON RPL atau RPL).</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= BASE_URL ?>/pegawai-history" class="back-btn">&larr; Kembali ke Kategori</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $sub): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($sub) ?>" class="card-nav sub">
                            <span>Sub Kategori</span>
                            <h3>📍 <?= htmlspecialchars(str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub)) ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk kategori ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$wilker): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2><?= htmlspecialchars($kategori) ?> <?= $subKategori !== 'Tidak Ada' ? '&rsaquo; ' . htmlspecialchars($displaySubKategori) : '' ?></h2>
                        <p>Pilih Wilayah Kerja (Wilker) Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $w): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($w) ?>" class="card-nav wilker">
                            <span>Wilayah Kerja</span>
                            <h3>🏢 <?= htmlspecialchars($w) ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk lokasi ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tahun): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Wilker: <?= htmlspecialchars($wilker) ?></h2>
                        <p>Pilih Tahun Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $y): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $y ?>" class="card-nav year">
                            <span>Tahun Arsip</span>
                            <h3>📅 <?= $y ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada arsip laporan untuk wilayah kerja ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$bulan): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Tahun: <?= htmlspecialchars($tahun) ?> (<?= htmlspecialchars($wilker) ?>)</h2>
                        <p>Pilih Bulan Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $m): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($m) ?>" class="card-nav month">
                            <span>Bulan Arsip</span>
                            <h3>📁 <?= $m ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data bulan pada tahun ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tanggal): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Bulan: <?= htmlspecialchars($bulan) ?> <?= htmlspecialchars($tahun) ?></h2>
                        <p>Pilih Tanggal Pemeriksaan.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="list-vertical">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $d): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($d) ?>" class="card-list-date">
                            <div class="date-text">🗓️ Tanggal Arsip: <?= $d ?></div>
                            <div class="date-arrow">Lihat Folder Pegawai &rarr;</div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data tanggal pada bulan ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$pegawai): ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Arsip Tanggal: <?= htmlspecialchars($tanggal) ?></h2>
                        <p>Pilih folder pegawai untuk melihat berkas laporan yang diunggah.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div class="grid-folder">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $p): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($tanggal) ?>&pegawai=<?= urlencode($p) ?>" class="card-folder">
                            <div class="icon">📁</div>
                            <div class="name"><?= htmlspecialchars($p) ?></div>
                            <span style="font-size:11px; color:#64748b; margin-top:-5px;">Buka Laporan</span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b;">Belum ada data pegawai pada tanggal ini.</p>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="top-header">
                <div class="top-header-left">
                    <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                    <div class="top-header-content">
                        <h2>Folder Pegawai: <?= htmlspecialchars($pegawai) ?></h2>
                        <p>Menampilkan laporan tanggal <?= htmlspecialchars($tanggal) ?> yang diunggah oleh <?= htmlspecialchars($pegawai) ?>.</p>
                    </div>
                </div>
                <div class="header-action-wrapper">
                    <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
                    <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                </div>
            </div>

            <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
                <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid rgba(0,0,0,0.06); padding-bottom: 10px; font-size: 16px;">
                    📂 Arsip Milik: <?= htmlspecialchars($pegawai) ?>
                </h3>
                <div class="grid-history">
                    <?php if (!empty($groupedData)): ?>
                        <?php foreach($groupedData as $row): ?>
                            <?php
                                $isMine = $isReportEditableByUser($row);
                                $pembuatTampil = $row->nama_pembuat_awal ?? ($row->nama_lengkap ?? '-');
                                $pembantuTampil = trim((string)($row->petugas_pembantu ?? ''));
                            ?>
                            
                            <div class="history-card <?= $isMine ? 'mine' : 'others' ?>">
                                <?php if($isMine): ?>
                                    <span class="badge-mine"><?= ((int)($row->id_user ?? 0) === (int)$current_user_id) ? 'Milik Anda' : 'Tim Anda' ?></span>
                                <?php else: ?>
                                    <span class="badge-others">Milik Rekan</span>
                                <?php endif; ?>

                                <h4 class="doc-title"><?= htmlspecialchars($row->nama_kapal ?: '(Kapal Tanpa Nama)') ?></h4>
                                <p class="doc-meta">
                                    <strong>Pembuat:</strong> <?= htmlspecialchars($pembuatTampil) ?><br>
                                    <?php if($pembantuTampil !== ''): ?>
                                        <strong>Dibantu oleh:</strong> <?= htmlspecialchars($pembantuTampil) ?><br>
                                    <?php endif; ?>
                                    <strong>Sub Kategori:</strong> <?= htmlspecialchars((in_array($kategori, $kategoriTanpaSub, true) || $row->sub_kategori === 'Tidak Ada') ? '-' : $displaySubKategori) ?><br>
                                    <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($wilker) ?><br>
                                    <strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($row->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($row->jam_pemeriksaan ?? '-') ?>)
                                </p>
                                
                                <?php if($isMine): ?>
                                    <a href="<?= BASE_URL ?>/detail-report?id=<?= $row->id_report ?>" class="btn-kelola">✏️ Kelola / Edit Berkas</a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/detail-report?id=<?= $row->id_report ?>" class="btn-readonly">👁️ Lihat Laporan (Read-Only)</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #64748b; margin-top: 10px;">Laporan tidak ditemukan.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function escapeSearchHtml(value) {
            const node = document.createElement('span');
            node.textContent = String(value ?? '');
            return node.innerHTML;
        }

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

        const searchApiBase = (function () {
            const raw = <?= json_encode((string) BASE_URL) ?>;
            try { return new URL(raw, window.location.origin).pathname.replace(/\/+$/, ''); }
            catch (e) { return String(raw).replace(/^https?:\/\/[^\/]+/i, '').replace(/\/+$/, ''); }
        })();
        let searchReqId = 0;

        function makeSearchError(message, hint) {
            const err = new Error(message);
            err.hint = hint || '';
            return err;
        }

        function parseSearchResponse(res, text, url) {
            const clean = String(text || '').replace(/^\uFEFF/, '').trim();
            let data = null, isJson = false;
            try { data = JSON.parse(clean); isJson = true; } catch (e) {}
            const snippet = clean.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').substring(0, 160);

            if (isJson && data && !Array.isArray(data) && data.error) {
                throw makeSearchError(
                    data.error + (data.code ? ' [' + data.code + ']' : ''),
                    data.detail ? 'Detail server: ' + data.detail : ''
                );
            }
            if (res.status === 404) {
                throw makeSearchError(
                    'Alamat API pencarian tidak ditemukan (HTTP 404).',
                    'Pastikan route API terdaftar di index.php dan URL rewrite (.htaccess / nginx try_files) aktif di server NAS. URL: ' + url
                );
            }
            if (res.status === 401 || res.status === 403) {
                throw makeSearchError('Akses ditolak (HTTP ' + res.status + '). Sesi login kemungkinan habis, silakan login ulang.', '');
            }
            if (res.status >= 500) {
                throw makeSearchError(
                    'Server NAS mengalami error (HTTP ' + res.status + ').',
                    (res.status === 502 || res.status === 504 ? 'PHP-FPM / reverse proxy NAS tidak merespons. ' : 'Cek log error PHP di NAS. ') + (snippet ? 'Respons: ' + snippet : '')
                );
            }
            if (!res.ok) {
                throw makeSearchError('Server membalas HTTP ' + res.status + '.', snippet ? 'Respons: ' + snippet : '');
            }
            if (!isJson) {
                if (res.redirected && /login/i.test(res.url || '')) {
                    throw makeSearchError('Anda diarahkan ke halaman login. Sesi habis, silakan login ulang.', '');
                }
                throw makeSearchError(
                    'Respons server bukan JSON yang valid.',
                    'Kemungkinan ada PHP warning/error atau halaman HTML dikembalikan. Awal respons: ' + (snippet || '(kosong)')
                );
            }
            if (!Array.isArray(data)) {
                throw makeSearchError('Format data dari server tidak dikenali.', 'Awal respons: ' + snippet);
            }
            return data;
        }

        function showSearchError(err) {
            let message = (err && err.message) ? err.message : 'Terjadi kesalahan tidak diketahui.';
            let hint = (err && err.hint) ? err.hint : '';
            if (err instanceof TypeError) {
                message = 'Gagal menghubungi server pencarian.';
                hint = 'Penyebab umum: koneksi ke NAS terputus, diblokir CORS / mixed content (halaman https memanggil http), atau sertifikat SSL bermasalah. Halaman: '
                     + window.location.origin + ' | API: ' + window.location.origin + searchApiBase;
            }
            searchResults.innerHTML = '';
            const box = document.createElement('div');
            box.className = 'search-empty';
            box.style.color = '#b91c1c';
            box.style.fontStyle = 'normal';
            box.style.textAlign = 'left';
            const t = document.createElement('div');
            t.style.fontWeight = '700';
            t.textContent = '⚠️ Live search gagal: ' + message;
            box.appendChild(t);
            if (hint) {
                const h = document.createElement('div');
                h.style.fontSize = '12px';
                h.style.marginTop = '6px';
                h.style.wordBreak = 'break-word';
                h.textContent = hint;
                box.appendChild(h);
            }
            searchResults.appendChild(box);
            searchResults.classList.add('show');
        }

        const searchInput = document.getElementById('realtimeSearch');
        const searchResults = document.getElementById('searchResults');
        
        if (searchInput) {
            let debounceTimer;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer); 
                const keyword = this.value.trim();
                
                if (keyword.length < 2) {
                    searchResults.classList.remove('show');
                    return;
                }
                
                debounceTimer = setTimeout(() => {
                    const kategori = '<?= urlencode($kategori) ?>';
                    const sub = '<?= in_array($kategori, $kategoriTanpaSub, true) ? '' : urlencode($subKategori) ?>';
                    const url = `${searchApiBase}/pegawai-search-api?kategori=${kategori}&sub=${sub}&keyword=${encodeURIComponent(keyword)}&_=${Date.now()}`;
                    
                    const myReq = ++searchReqId;
                    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                        .then(res => res.text().then(text => parseSearchResponse(res, text, url)))
                        .then(data => {
                            if (myReq !== searchReqId) return;
                            searchResults.innerHTML = '';
                            
                            if (data.length > 0) {
                                data.forEach(item => {
                                    const a = document.createElement('a');
                                    a.href = `<?= BASE_URL ?>/detail-report?id=${item.id_report}`;
                                    a.className = 'search-item';
                                    
                                    const title = document.createElement('div');
                                    title.className = 'search-item-title';
                                    let badgeHtml = item.is_mine ? '<span class="search-badge-mine" style="margin-left: 8px;">Milik Anda</span>' : '';
                                    title.innerHTML = `🚢 ${escapeSearchHtml(item.nama_kapal || '(Tanpa Nama Kapal)')} ${badgeHtml}`;
                                    
                                    const meta = document.createElement('div');
                                    meta.className = 'search-item-meta';
                                    const petugasText = item.daftar_petugas || item.nama_lengkap || '-';
                                    meta.innerHTML = `<span>👤 ${escapeSearchHtml(petugasText)}</span>
                                                      <span>📅 Periksa: ${escapeSearchHtml(item.tanggal_pemeriksaan || '-')}</span>
                                                      <span>📁 Waktu: ${escapeSearchHtml(item.waktu_upload)}</span>`;
                                    
                                    a.appendChild(title);
                                    a.appendChild(meta);
                                    searchResults.appendChild(a);
                                });
                            } else {
                                searchResults.innerHTML = '<div class="search-empty">Tidak ada laporan yang cocok dengan pencarian Anda.</div>';
                            }
                            
                            searchResults.classList.add('show');
                        })
                        .catch(err => {
                            if (myReq !== searchReqId) return;
                            console.error('Error in AJAX Search:', err, err && err.hint ? err.hint : '');
                            showSearchError(err);
                        });
                }, 300); 
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.classList.remove('show');
                }
            });
        }
    </script>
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