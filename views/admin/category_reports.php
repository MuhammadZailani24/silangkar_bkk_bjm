<?php
/** @var array $reports */
/** @var string $kategori */
$kategori = $kategori ?? 'COP';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$subKategori = $_GET['sub'] ?? null;

// Kategori yang tidak punya sub kategori (langsung ke Wilayah Kerja)
$kategoriTanpaSub = ['GENDEC', 'OMKABA'];

// BYPASS UNTUK GENDEC & OMKABA: Secara paksa mendefinisikan subKategori agar langsung melompat ke Wilayah Kerja
if (in_array($kategori, $kategoriTanpaSub, true) && empty($subKategori)) {
    $subKategori = 'Tidak Ada';
}

$wilker = $_GET['wilker'] ?? null; 
$tahun = $_GET['tahun'] ?? null;
$bulan = $_GET['bulan'] ?? null;
$tanggal = $_GET['tanggal'] ?? null;
$pegawai = $_GET['pegawai'] ?? null;

/**
 * Mengambil daftar unik nama petugas dari satu baris laporan.
 */
function ekstrakDaftarPetugas($row): array {
    $rawParts = [];
    foreach (['nama_pembuat_awal', 'nama_pembuat', 'nama_lengkap', 'petugas_pembantu', 'daftar_petugas'] as $field) {
        if (!empty($row->{$field}) && is_string($row->{$field})) {
            $split = explode(',', $row->{$field});
            $rawParts = array_merge($rawParts, $split);
        }
    }

    $result = [];
    $seen = [];
    foreach ($rawParts as $part) {
        $clean = trim((string)$part);
        if ($clean === '' || $clean === '-') {
            continue;
        }
        $key = mb_strtolower($clean, 'UTF-8');
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $result[] = $clean;
        }
    }

    if (empty($result)) {
        $result[] = 'Tanpa Nama Pegawai';
    }

    return $result;
}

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
        // FIX GENDEC: GENDEC tidak punya sub kategori. Di database nilainya bisa tersimpan 'Dalam Kota'/'Luar Kota',
        // sehingga tidak cocok dengan bypass 'Tidak Ada' dan laporan hilang dari daftar. Samakan agar selalu cocok.
        if (in_array($kategori, $kategoriTanpaSub, true)) {
            $sub = 'Tidak Ada';
        }
        $w_name = !empty($row->nama_wilayah) ? $row->nama_wilayah : 'Kantor Induk';
        $tgl_acuan = !empty($row->tanggal_pemeriksaan) ? $row->tanggal_pemeriksaan : date('Y-m-d', strtotime($row->waktu_upload));
        $timestamp = strtotime($tgl_acuan);
        $y = date('Y', $timestamp);
        $m = date('m', $timestamp);
        $m_name = $bulanIndo[$m];
        $d = date('d-m-Y', $timestamp);
        $petugasList = ekstrakDaftarPetugas($row);
        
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
            foreach ($petugasList as $p_name) {
                $groupedData[$p_name] = true;
            }
        } elseif ($subKategori == $sub && $wilker == $w_name && $tahun == $y && $bulan == $m_name && $tanggal == $d && in_array($pegawai, $petugasList, true)) {
            $groupedData[] = $row;
        }
    }

    if (!$subKategori && !empty($groupedData)) {
        ksort($groupedData);
    } elseif ($subKategori && $wilker && $tahun && $bulan && $tanggal && !$pegawai && !empty($groupedData)) {
        ksort($groupedData, SORT_NATURAL | SORT_FLAG_CASE);
    }
}

$backUrl = BASE_URL . "/admin-category?kategori=" . urlencode($kategori);

if ($pegawai) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan) . "&tanggal=" . urlencode($tanggal);
} elseif ($tanggal) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun) . "&bulan=" . urlencode($bulan);
} elseif ($bulan) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker) . "&tahun=" . urlencode($tahun);
} elseif ($tahun) {
    $backUrl .= "&sub=" . urlencode($subKategori) . "&wilker=" . urlencode($wilker);
} elseif ($wilker) {
    if (in_array($kategori, $kategoriTanpaSub, true)) {
        $backUrl = BASE_URL . "/dashboard-admin";
    } else {
        $backUrl .= "&sub=" . urlencode($subKategori);
    }
} else {
    $backUrl = BASE_URL . "/dashboard-admin";
}

$todayDate = date('Y-m-d');
$firstMonthDate = date('Y-m-01');
$lastMonthDate = date('Y-m-t');
$firstYearDate = date('Y-01-01');
$lastYearDate = date('Y-12-31');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Arsip Kategori <?= htmlspecialchars($kategori) ?> - SILANGKAR</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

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
            min-height: 100vh;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        :focus-visible { outline: 2px solid var(--g-400); outline-offset: 2px; }

        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(6, 78, 59, 0.55); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); z-index: 99; opacity: 0; transition: opacity 0.3s ease; }
        .sidebar-overlay.show { display: block; opacity: 1; }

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
            position: sticky;
            top: 0;
            height: 100vh;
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

        .sidebar.collapsed .sidebar-brand h2,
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

        .main-content { flex: 1; min-width: 0; padding: 28px 32px; background: transparent; min-height: 100vh; overflow-y: auto; box-sizing: border-box; }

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

        .top-header h2 { color: var(--g-900); margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header p { margin: 4px 0 0 0; color: #475569; font-size: 14px; line-height: 1.5; }

        .back-btn {
            background: #64748b;
            color: white;
            padding: 10px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            display: inline-block;
            white-space: nowrap;
            box-shadow: 0 8px 18px -10px rgba(100, 116, 139, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .back-btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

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

        .grid-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 22px; }
        .card-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0;
            background: white;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #0d9488;
            box-shadow: var(--shadow-card);
            overflow: hidden;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }
        .card-wrapper:hover { box-shadow: var(--shadow-card-hover); }
        a.card-wrapper:hover { transform: translateY(-5px); }

        .card-nav { padding: 28px 24px; text-align: center; text-decoration: none; display: block; transition: all 0.4s ease; background: white; }
        .card-nav:hover { background-color: #f0fdfa !important; }
        .card-nav h3 { color: var(--g-900); margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.01em; }
        .card-nav span {
            color: #0d9488;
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

        .export-box {
            background: rgba(6, 95, 70, 0.04);
            padding: 16px 20px 20px 20px;
            border-top: 1px solid var(--line);
            text-align: left;
        }
        .export-box-title {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 10px;
        }
        .export-field-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
        }
        .export-control {
            width: 100%;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            margin-bottom: 10px;
            font-size: 13px;
            font-family: inherit;
            color: #334155;
            background: #ffffff;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .export-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.16);
        }
        .date-range-box {
            display: none;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 10px;
        }
        .date-range-box.show {
            display: grid;
        }
        .date-range-box .export-control {
            margin-bottom: 0;
            padding: 8px 9px;
            font-size: 12px;
        }

        .export-actions { display: flex; gap: 10px; justify-content: center; margin-top: 8px; }
        .btn-export {
            flex: 1;
            text-align: center;
            padding: 11px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            font-family: inherit;
            text-decoration: none;
            color: white;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            transition: transform 0.2s, filter 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-export:hover { transform: translateY(-2px); filter: brightness(1.07); }
        .btn-pdf { background-color: #dc2626; box-shadow: 0 10px 20px -12px rgba(220, 38, 38, 0.9); }
        .btn-excel { background-color: #16a34a; box-shadow: 0 10px 20px -12px rgba(22, 163, 74, 0.9); }

        p[style*="background: white"] {
            border-radius: 18px !important;
            padding: 22px 24px !important;
            border: 1px solid var(--line);
            box-shadow: var(--shadow-card);
            line-height: 1.6;
        }

        .list-vertical { display: flex; flex-direction: column; gap: 12px; }
        .card-list-date {
            background: white;
            border: 1px solid var(--line);
            border-left: 5px solid #10b981;
            padding: 18px 22px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #1e293b;
            box-shadow: var(--shadow-card);
            transition: all 0.4s ease;
        }
        .card-list-date:hover { background: #dcfce7 !important; transform: translateX(5px); box-shadow: var(--shadow-card-hover); }
        .card-list-date .date-text { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--g-900); }
        .card-list-date .date-arrow { color: #10b981; font-weight: 700; font-size: 14px; white-space: nowrap; }

        .grid-folder { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; }
        .card-folder {
            background: white;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
            border-radius: 22px;
            padding: 26px 20px;
            text-align: center;
            text-decoration: none;
            color: #334155;
            transition: all 0.4s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-card);
        }
        .card-folder:hover { background: #f4fbf7 !important; border-color: #10b981; transform: translateY(-5px); box-shadow: var(--shadow-card-hover); }
        .card-folder .icon { font-size: 40px; }
        .card-folder .name { font-weight: 700; font-size: 15px; color: var(--g-900); word-break: break-word; }

        div[style*="border-top: 5px solid #065f46"] {
            border-radius: 24px !important;
            padding: 26px 28px !important;
            border-top-width: 4px !important;
            border-right: 1px solid var(--line) !important;
            border-bottom: 1px solid var(--line) !important;
            border-left: 1px solid var(--line) !important;
            box-shadow: var(--shadow-card) !important;
        }
        div[style*="border-top: 5px solid #065f46"] > h3 {
            border-bottom: 1px solid var(--line) !important;
            padding-bottom: 14px !important;
            margin-bottom: 4px !important;
            font-size: 17px !important;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        .grid-history { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; margin-top: 18px; }
        .history-card {
            background: white;
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 22px;
            position: relative;
            box-shadow: var(--shadow-card);
            border-left: 5px solid #0284c7;
            transition: all 0.4s ease;
        }
        .history-card:hover { background-color: #f0f9ff !important; transform: translateY(-3px); box-shadow: var(--shadow-card-hover); }

        .badge-admin { background: #e0f2fe; color: #0369a1; font-size: 11px; padding: 5px 11px; border-radius: 999px; font-weight: 700; position: absolute; top: 18px; right: 18px; }
        .doc-title { font-size: 16px; font-weight: 800; color: var(--g-900); margin: 0 0 10px 0; padding-right: 110px; word-break: break-word; }
        .doc-meta { font-size: 13px; color: #475569; margin: 0 0 18px 0; line-height: 1.7; }
        .action-group { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-detail, .btn-hapus {
            color: white;
            padding: 9px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-detail { background: #0284c7; box-shadow: 0 8px 16px -10px rgba(2, 132, 199, 0.9); }
        .btn-hapus { background: #dc2626; box-shadow: 0 8px 16px -10px rgba(220, 38, 38, 0.9); }
        .btn-detail:hover, .btn-hapus:hover { transform: translateY(-2px); filter: brightness(1.06); }

        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; width: auto; height: auto; padding: 7px 12px; border-color: transparent; }
            .sidebar .toggle-btn::after { content: ' Tutup'; font-weight: 700; font-family: inherit; }

            .main-content { padding: 14px; }
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 14px; padding: 14px; border-radius: 18px; }
            .top-header-left { justify-content: space-between; align-items: center; }
            .top-header h2 { font-size: 19px; }
            .btn-dark-mode, .back-btn { width: 100%; justify-content: center; text-align: center; }
            .grid-nav, .grid-folder, .grid-history { grid-template-columns: 1fr; }
            .card-wrapper, .card-folder, .history-card { border-radius: 20px; }
            .card-list-date { flex-direction: column; align-items: flex-start; gap: 10px; }
            .card-list-date .date-arrow { align-self: flex-end; }
            .date-range-box { grid-template-columns: 1fr; }
            .export-actions { flex-direction: column; }
            div[style*="border-top: 5px solid #065f46"] { padding: 18px 16px !important; border-radius: 20px !important; }
            .doc-title { padding-right: 0; margin-top: 30px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }

        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-header-flex { background: rgba(30, 41, 59, 0.75); border-color: #334155; box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6); }
        body.dark-mode .top-header h2 { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #94a3b8; }
        body.dark-mode .card-nav { background-color: #1e293b !important; }
        body.dark-mode .card-list-date {
            background-color: #1e293b !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-mode .card-folder {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            border-top-color: #10b981;
        }
        body.dark-mode .history-card {
            background-color: #1e293b !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
        }
        body.dark-mode .card-wrapper {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .card-nav h3, body.dark-mode .card-list-date .date-text, body.dark-mode .card-folder .name, body.dark-mode .doc-title { color: #34d399 !important; }
        body.dark-mode .doc-meta { color: #cbd5e1 !important; }
        body.dark-mode .badge-admin { background: rgba(14, 165, 233, 0.18); color: #7dd3fc; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }

        body.dark-mode .export-box { background: rgba(255, 255, 255, 0.03); border-top-color: #334155; }
        body.dark-mode .export-box-title,
        body.dark-mode .export-field-label { color: #94a3b8; }
        body.dark-mode .export-control { background: #0f172a; color: #f1f5f9; border-color: #334155; }
        body.dark-mode .export-control:focus { border-color: #34d399; box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.18); }

        body.dark-mode p[style*="background: white"] { background: #1e293b !important; color: #94a3b8 !important; border-color: #334155; box-shadow: none; }
        body.dark-mode div[style*="border-top: 5px solid #065f46"] {
            background: #1e293b !important;
            border-top-color: #10b981 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
        }
        body.dark-mode div[style*="border-top: 5px solid #065f46"] > h3 { color: #34d399 !important; border-bottom-color: #334155 !important; }

        body.dark-mode #realtimeSearch { background-color: #1e293b; color: #f1f5f9; border-color: #334155; }
        body.dark-mode #realtimeSearch:focus { border-color: #34d399; box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.18); }
        body.dark-mode .search-dropdown { background-color: #1e293b; border-color: #334155; box-shadow: 0 24px 50px -18px rgba(0, 0, 0, 0.7); }
        body.dark-mode .search-item { border-bottom-color: #334155; color: #cbd5e1; }
        body.dark-mode .search-item:hover { background-color: #0f172a; }
        body.dark-mode .search-item-title { color: #34d399; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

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

                <a href="<?= BASE_URL ?>/admin-dokumen-operasional">
                    <span class="nav-icon">📂</span>
                    <span class="nav-text">Dokumen Operasional</span>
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

    <div class="main-content">
        <div class="top-header-flex">
            <div class="top-header-left" style="display: flex; align-items: center; gap: 15px;">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h2>Manajemen Arsip: <?= htmlspecialchars($kategori) ?></h2>
                    <p>Telusuri laporan pegawai secara terstruktur dan rapi.</p>
                </div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
                <a href="<?= $backUrl ?>" class="back-btn">&larr; Kembali</a>
            </div>
        </div>

        <?php if ($subKategori): ?>
        <div class="search-container">
            <input type="text" id="realtimeSearch" placeholder="Cari Nama Kapal, Pegawai, atau Tanggal (Cth: TB Berkah atau 2026-10)..." autocomplete="off">
            <div id="searchResults" class="search-dropdown">
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$subKategori): ?>
            <!-- TAHAP 1: KATEGORI DENGAN TOMBOL EXPORT -->
            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $sub_key): ?>
                        <?php 
                            $display_sub = str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $sub_key); 
                        ?>
                        <div class="card-wrapper">
                            <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($sub_key) ?>" class="card-nav">
                                <span>Kategori Pemeriksaan</span>
                                <h3>📍 <?= htmlspecialchars($display_sub) ?></h3>
                            </a>
                            
                            <div class="export-box">
                                <span class="export-box-title">Cetak Laporan (Selesai & Draft):</span>
                                <form action="<?= BASE_URL ?>/admin-export" method="GET" target="_blank" class="export-form">
                                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                                    <input type="hidden" name="sub" value="<?= htmlspecialchars($sub_key) ?>">
                                    
                                    <label class="export-field-label">Wilayah Kerja:</label>
                                    <select name="id_wilayah" class="export-control">
                                        <option value="">-- Semua Wilayah Kerja --</option>
                                        <?php if(!empty($wilayahList)): foreach($wilayahList as $wil): ?>
                                            <option value="<?= $wil['id_wilayah'] ?>"><?= htmlspecialchars($wil['nama_wilayah']) ?></option>
                                        <?php endforeach; endif; ?>
                                    </select>

                                    <label class="export-field-label">Periode Waktu:</label>
                                    <select name="periode" class="export-control periode-select" onchange="handlePeriodeChange(this)">
                                        <option value="all">Semua Waktu</option>
                                        <option value="today">Hari Ini</option>
                                        <option value="month">Bulan Ini</option>
                                        <option value="year">Tahun Ini</option>
                                        <option value="range">Rentang Waktu</option>
                                    </select>

                                    <div class="date-range-box">
                                        <div>
                                            <label class="export-field-label">Dari Tanggal</label>
                                            <input type="date" name="tgl_mulai" class="export-control tgl-mulai" value="<?= $todayDate ?>">
                                        </div>
                                        <div>
                                            <label class="export-field-label">Sampai Tanggal</label>
                                            <input type="date" name="tgl_selesai" class="export-control tgl-selesai" value="<?= $todayDate ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="export-actions">
                                        <button type="submit" name="format" value="pdf" class="btn-export btn-pdf">
                                            📄 Cetak PDF
                                        </button>
                                        <button type="submit" name="format" value="excel" class="btn-export btn-excel">
                                            📊 Cetak Excel
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1; padding: 20px; background: white; border-radius: 8px;">Belum ada arsip laporan yang ditemukan.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$wilker): ?>
            <!-- TAHAP 2: WILAYAH KERJA -->
            <div class="grid-nav">
                
                <!-- TOMBOL EKSPOR KHUSUS GENDEC & OMKABA YANG TADI TER-BYPASS -->
                <?php if (in_array($kategori, $kategoriTanpaSub, true)): ?>
                <div class="card-wrapper" style="border-top-color: #ef4444;">
                    <div class="card-nav" style="background: white; cursor: default; padding-bottom: 10px;">
                        <span style="color: #ef4444;">Aksi Administrator</span>
                        <h3 style="color: #064e3b; margin-top: 5px;">🖨️ Cetak Seluruh Laporan <?= htmlspecialchars($kategori) ?></h3>
                    </div>
                    <div class="export-box">
                        <form action="<?= BASE_URL ?>/admin-export" method="GET" target="_blank" class="export-form">
                            <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                            <input type="hidden" name="sub" value="<?= htmlspecialchars($subKategori) ?>">

                            <label class="export-field-label">Wilayah Kerja:</label>
                            <select name="id_wilayah" class="export-control">
                                <option value="">-- Semua Wilayah Kerja --</option>
                                <?php if(!empty($wilayahList)): foreach($wilayahList as $wil): ?>
                                    <option value="<?= $wil['id_wilayah'] ?>"><?= htmlspecialchars($wil['nama_wilayah']) ?></option>
                                <?php endforeach; endif; ?>
                            </select>

                            <label class="export-field-label">Periode Waktu:</label>
                            <select name="periode" class="export-control periode-select" onchange="handlePeriodeChange(this)">
                                <option value="all">Semua Waktu</option>
                                <option value="today">Hari Ini</option>
                                <option value="month">Bulan Ini</option>
                                <option value="year">Tahun Ini</option>
                                <option value="range">Rentang Waktu</option>
                            </select>

                            <div class="date-range-box">
                                <div>
                                    <label class="export-field-label">Dari Tanggal</label>
                                    <input type="date" name="tgl_mulai" class="export-control tgl-mulai" value="<?= $todayDate ?>">
                                </div>
                                <div>
                                    <label class="export-field-label">Sampai Tanggal</label>
                                    <input type="date" name="tgl_selesai" class="export-control tgl-selesai" value="<?= $todayDate ?>">
                                </div>
                            </div>

                            <div class="export-actions">
                                <button type="submit" name="format" value="pdf" class="btn-export btn-pdf">📄 Cetak PDF</button>
                                <button type="submit" name="format" value="excel" class="btn-export btn-excel">📊 Cetak Excel</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $w): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($w) ?>" class="card-nav card-wrapper" style="border-top-color: #8b5cf6;">
                            <span style="color: #8b5cf6;">Wilayah Kerja</span>
                            <h3>🏢 <?= htmlspecialchars($w) ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1; padding: 20px; background: white; border-radius: 8px; font-weight: bold;">
                        ⚠️ Belum ada arsip laporan <?= htmlspecialchars($kategori) ?> yang tersimpan di sistem.
                    </p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tahun): ?>
            <!-- TAHAP 3: TAHUN -->
            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $y): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $y ?>" class="card-nav card-wrapper" style="border-top-color: #0284c7;">
                            <span style="color: #0284c7;">Tahun Arsip</span>
                            <h3>📅 <?= $y ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1; padding: 20px; background: white; border-radius: 8px;">Belum ada arsip laporan pada wilayah kerja ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$bulan): ?>
            <!-- TAHAP 4: BULAN -->
            <div class="grid-nav">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $m): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($m) ?>" class="card-nav card-wrapper" style="border-top-color: #d97706;">
                            <span style="color: #d97706;">Bulan Arsip</span>
                            <h3>📁 <?= $m ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1; padding: 20px; background: white; border-radius: 8px;">Belum ada arsip laporan pada tahun ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$tanggal): ?>
            <!-- TAHAP 5: TANGGAL -->
            <div class="list-vertical">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $d): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($d) ?>" class="card-list-date">
                            <div class="date-text">🗓️ Tanggal Arsip: <?= $d ?></div>
                            <div class="date-arrow">Buka Folder Pegawai &rarr;</div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; padding: 20px; background: white; border-radius: 8px;">Belum ada arsip laporan pada bulan ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif (!$pegawai): ?>
            <!-- TAHAP 6: PEGAWAI PENGUNGGAH -->
            <div class="grid-folder">
                <?php if (!empty($groupedData)): ?>
                    <?php foreach(array_keys($groupedData) as $p): ?>
                        <a href="?kategori=<?= urlencode($kategori) ?>&sub=<?= urlencode($subKategori) ?>&wilker=<?= urlencode($wilker) ?>&tahun=<?= $tahun ?>&bulan=<?= urlencode($bulan) ?>&tanggal=<?= urlencode($tanggal) ?>&pegawai=<?= urlencode($p) ?>" class="card-folder">
                            <div class="icon">📂</div>
                            <div class="name"><?= htmlspecialchars($p) ?></div>
                            <span style="font-size:11px; color:#64748b; margin-top:-5px;">Lihat Berkas Laporan</span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #64748b; grid-column: 1/-1; padding: 20px; background: white; border-radius: 8px;">Tidak ada pegawai yang mengunggah pada tanggal ini.</p>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- TAHAP AKHIR: LIST KARTU DOKUMEN -->
            <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-top: 5px solid #065f46;">
                <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid rgba(0,0,0,0.05); padding-bottom: 10px; font-size: 16px;">
                    📂 Arsip Milik: <?= htmlspecialchars($pegawai) ?> pada <?= htmlspecialchars($tanggal) ?>
                </h3>
                <div class="grid-history">
                    <?php if (!empty($groupedData)): ?>
                        <?php foreach($groupedData as $row): ?>
                            <?php
                                $semuaPetugas = ekstrakDaftarPetugas($row);
                                $pembuatTampil = $row->nama_pembuat_awal ?? ($row->nama_lengkap ?? ($semuaPetugas[0] ?? '-'));
                                $pembantuList = array_values(array_filter($semuaPetugas, function($nama) use ($pembuatTampil) {
                                    return mb_strtolower($nama, 'UTF-8') !== mb_strtolower((string)$pembuatTampil, 'UTF-8');
                                }));
                                $pembantuTampil = !empty($pembantuList) ? implode(', ', $pembantuList) : trim((string)($row->petugas_pembantu ?? ''));
                            ?>
                            <div class="history-card">
                                <span class="badge-admin">Hak Akses Admin</span>

                                <h4 class="doc-title"><?= htmlspecialchars($row->nama_kapal ?: '(Kapal Tanpa Nama)') ?></h4>
                                <p class="doc-meta">
                                    <strong>Pembuat:</strong> <?= htmlspecialchars($pembuatTampil) ?><br>
                                    <?php if($pembantuTampil !== ''): ?>
                                        <strong>Dibantu oleh:</strong> <?= htmlspecialchars($pembantuTampil) ?><br>
                                    <?php endif; ?>
                                    <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($wilker) ?><br>
                                    <strong>Sub:</strong> <?= htmlspecialchars((in_array($kategori, $kategoriTanpaSub, true) || $row->sub_kategori === 'Tidak Ada') ? '-' : str_replace(['Dalam Kota', 'Luar Kota'], ['NON RPL', 'RPL'], $row->sub_kategori)) ?><br>
                                    <strong>Waktu Pemeriksaan:</strong> <?= htmlspecialchars($row->tanggal_pemeriksaan ?? '-') ?> (<?= htmlspecialchars($row->jam_pemeriksaan ?? '-') ?>)
                                </p>
                                
                                <div class="action-group">
                                    <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $row->id_report ?>&kategori=<?= urlencode($kategori) ?>" class="btn-detail">Periksa & Kelola Berkas</a>
                                    <a href="<?= BASE_URL ?>/admin-delete-report?id=<?= $row->id_report ?>" class="btn-hapus" onclick="return confirm('Peringatan Admin: Apakah Anda yakin ingin menghapus laporan ini beserta semua file fisiknya?')">Hapus Laporan</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #64748b; margin-top: 10px;">Laporan tidak ditemukan atau sudah dihapus.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const EXPORT_PRESETS = {
            today: { start: '<?= $todayDate ?>', end: '<?= $todayDate ?>' },
            month: { start: '<?= $firstMonthDate ?>', end: '<?= $lastMonthDate ?>' },
            year:  { start: '<?= $firstYearDate ?>', end: '<?= $lastYearDate ?>' }
        };

        function handlePeriodeChange(selectEl) {
            const form = selectEl.closest('form');
            if (!form) return;

            const rangeBox = form.querySelector('.date-range-box');
            const startInput = form.querySelector('.tgl-mulai');
            const endInput = form.querySelector('.tgl-selesai');
            const val = selectEl.value;

            if (val === 'range') {
                if (rangeBox) rangeBox.classList.add('show');
                if (startInput) startInput.disabled = false;
                if (endInput) endInput.disabled = false;
            } else {
                if (rangeBox) rangeBox.classList.remove('show');
                if (EXPORT_PRESETS[val]) {
                    if (startInput) {
                        startInput.value = EXPORT_PRESETS[val].start;
                        startInput.disabled = false;
                    }
                    if (endInput) {
                        endInput.value = EXPORT_PRESETS[val].end;
                        endInput.disabled = false;
                    }
                } else {
                    if (startInput) {
                        startInput.value = '';
                        startInput.disabled = true;
                    }
                    if (endInput) {
                        endInput.value = '';
                        endInput.disabled = true;
                    }
                }
            }
        }

        document.querySelectorAll('.export-form').forEach(form => {
            const sel = form.querySelector('.periode-select');
            if (sel) handlePeriodeChange(sel);

            form.addEventListener('submit', function(e) {
                const selPeriode = form.querySelector('.periode-select');
                const startInput = form.querySelector('.tgl-mulai');
                const endInput = form.querySelector('.tgl-selesai');

                if (selPeriode && selPeriode.value === 'range') {
                    const sVal = startInput ? startInput.value : '';
                    const eVal = endInput ? endInput.value : '';
                    if (!sVal || !eVal) {
                        e.preventDefault();
                        alert('Silakan isi tanggal mulai dan tanggal sampai untuk rentang waktu.');
                        return;
                    }
                    if (sVal > eVal) {
                        e.preventDefault();
                        alert('Tanggal mulai tidak boleh lebih besar dari tanggal sampai.');
                    }
                }
            });
        });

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
                    const sub = '<?= (in_array($kategori, $kategoriTanpaSub, true) || !isset($subKategori)) ? '' : urlencode($subKategori) ?>'; 
                    const url = `${searchApiBase}/search-reports-api?kategori=${kategori}&sub=${sub}&keyword=${encodeURIComponent(keyword)}&_=${Date.now()}`;
                    
                    const myReq = ++searchReqId;
                    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                        .then(res => res.text().then(text => parseSearchResponse(res, text, url)))
                        .then(data => {
                            if (myReq !== searchReqId) return;
                            searchResults.innerHTML = '';
                            
                            if (data.length > 0) {
                                data.forEach(item => {
                                    const a = document.createElement('a');
                                    a.href = `<?= BASE_URL ?>/admin-detail-report?id=${item.id_report}`;
                                    a.className = 'search-item';
                                    
                                    const title = document.createElement('div');
                                    title.className = 'search-item-title';
                                    title.innerHTML = `🚢 ${item.nama_kapal || '(Tanpa Nama Kapal)'}`;
                                    
                                    const meta = document.createElement('div');
                                    meta.className = 'search-item-meta';
                                    const petugasText = item.daftar_petugas || item.nama_lengkap || '-';
                                    meta.innerHTML = `<span>👤 ${petugasText}</span> 
                                                      <span>📅 Periksa: ${item.tanggal_pemeriksaan || '-'}</span> 
                                                      <span>📁 Waktu: ${item.waktu_upload}</span>`;
                                    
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
</body>
</html>