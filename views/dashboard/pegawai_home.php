<?php
// File: views/pegawai/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../src/Models/Report.php';
global $pdo;

$notifications = [];
if (!$isDraftPage && isset($pdo) && isset($_SESSION['id_user'])) {
    $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? AND status = 'unread' ORDER BY waktu DESC");
    $stmtNotif->execute([$_SESSION['id_user']]);
    $notifications = $stmtNotif->fetchAll();
}

$selectedDraftId = $selectedDraftId ?? null;
$wilayah_drafts = $draftData['items'];
$draftTotal = $draftData['total'];
$draftPage = $draftData['page'];
$draftPages = $draftData['pages'];
$draftPerPage = $draftData['per_page'];
$draftUrl = function (int $page) use ($draftKeyword): string {
    return BASE_URL . '/pegawai-draft?' . http_build_query(['q'=>$draftKeyword,'page'=>$page]);
};
$h = static function ($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isDraftPage ? "Daftar Draft" : "Panel Pegawai" ?> - SILANGKAR</title>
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

        .top-header h1 { color: var(--g-900); margin: 0 0 4px 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; line-height: 1.5; }
        .top-header p strong { color: var(--g-800); }

        /* Notifikasi sesi */
        .alert-success, .alert-error { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }

        /* Pemberitahuan dari admin */
        .notification-box {
            background: #fffbeb;
            border: 1px solid rgba(245, 158, 11, 0.28);
            border-left: 5px solid #f59e0b;
            padding: 20px 24px;
            border-radius: 20px;
            margin-bottom: 26px;
            box-shadow: 0 14px 30px -20px rgba(180, 83, 9, 0.55);
        }
        .notification-box h4 { color: #b45309; margin: 0 0 8px 0; font-size: 16px; font-weight: 800; }
        .notification-box p { color: #78350f; margin: 0 0 12px 0; font-size: 14px; line-height: 1.6; }
        .notification-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; border-top: 1px solid #fde68a; padding-top: 14px; flex-wrap: wrap; gap: 10px; }
        .notification-time { font-size: 12px; font-weight: 500; color: #92400e; }
        .btn-reupload {
            background: #d97706;
            color: white;
            padding: 9px 16px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 10px 20px -10px rgba(217, 119, 6, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-reupload:hover { transform: translateY(-2px); filter: brightness(1.08); }

        /* Panel draft wilker (inline style di HTML, dirapikan lewat selector) */
        div[style*="background: #fffbeb"] {
            border-radius: 22px !important;
            border: 1px solid rgba(245, 158, 11, 0.25) !important;
            border-left: 5px solid #f59e0b !important;
            padding: 24px 26px !important;
            box-shadow: var(--shadow-card) !important;
        }
        div[style*="background: #fffbeb"] > h3 { font-weight: 800; letter-spacing: -0.01em; }
        .draft-card-item {
            border-radius: 18px !important;
            padding: 20px !important;
            box-shadow: 0 10px 24px -16px rgba(180, 83, 9, 0.5);
            transition: transform 0.25s, box-shadow 0.25s;
        }
        .draft-card-item:hover { transform: translateY(-3px); box-shadow: 0 18px 30px -16px rgba(180, 83, 9, 0.55); }
        .draft-card-item > span:first-child { border-radius: 999px !important; padding: 5px 12px !important; }
        .draft-card-item h4 { font-weight: 800; letter-spacing: -0.01em; }
        .draft-card-item div[style*="dashed"] { border-radius: 12px !important; padding: 10px 12px !important; line-height: 1.5; }
        .draft-card-item span[style*="#ef4444"] { border-radius: 999px !important; padding: 2px 8px !important; }
        .draft-card-item a { border-radius: 12px !important; padding: 10px 16px !important; transition: transform 0.2s, filter 0.2s; }
        .draft-card-item a:hover { transform: translateY(-2px); filter: brightness(1.06); }

        /* Judul section */
        .section-title {
            color: var(--g-900);
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.01em;
            margin: 0 0 18px 0;
            padding-bottom: 0;
            border-bottom: none;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .section-title::after { content: ''; flex: 1; height: 1px; background: linear-gradient(90deg, rgba(6, 95, 70, 0.22), transparent); }

        .grid-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 22px; margin-bottom: 38px; }

        /* Kartu menu */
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
        .card-modul:hover { background-color: var(--hover-bg, #f0fdfa) !important; transform: translateY(-6px); box-shadow: var(--shadow-card-hover); }
        .card-modul img { width: 100px; height: 100px; object-fit: contain; margin-bottom: 14px; transition: transform 0.4s; }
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

        /* Info kantor */
        .info-kantor-card {
            background: white;
            padding: 28px 30px;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-left: 5px solid #065f46;
            box-shadow: var(--shadow-card);
            margin-top: 20px;
            transition: all 0.4s ease;
        }
        .info-kantor-card:hover { box-shadow: var(--shadow-card-hover); }
        .info-kantor-card h4 { color: var(--g-900); margin-top: 0; margin-bottom: 10px; font-size: 18px; font-weight: 800; letter-spacing: -0.01em; }
        .info-kantor-card p { color: #475569; font-size: 14px; line-height: 1.7; margin-bottom: 18px; max-width: 80ch; }
        .info-meta { display: flex; gap: 12px; font-size: 13px; color: #475569; flex-wrap: wrap; }
        .info-meta span { background: var(--g-50); border: 1px solid var(--line); padding: 8px 14px; border-radius: 999px; }
        .info-meta strong { color: var(--g-800); }

        /* ================================================= */
        /* CSS RESPONSIVE (MOBILE FRIENDLY)                  */
        /* ================================================= */
        @media (max-width: 768px) {
            .mobile-toggle-btn { display: inline-block; }
            .sidebar { position: fixed; top: 0; left: -300px; height: 100vh; z-index: 1001; width: 280px !important; }
            .sidebar.mobile-open { left: 0; }
            .sidebar .toggle-btn { top: 15px; right: 15px; background: #b91c1c; width: auto; height: auto; padding: 7px 12px; border-color: transparent; }
            .sidebar .toggle-btn::after { content: ' Tutup'; font-weight: 700; font-family: inherit; }
            .main-content { padding: 14px; }
            .top-header-flex { flex-direction: column; align-items: stretch; gap: 14px; padding: 14px; border-radius: 18px; }
            .top-header-left { flex-direction: row; justify-content: space-between; align-items: flex-start; }
            .top-header h1 { font-size: 19px; margin-top: 2px; }
            .top-header p { font-size: 13px; }
            .grid-container { grid-template-columns: 1fr; gap: 16px; }
            .notification-box, .info-kantor-card { padding: 18px; border-radius: 18px; }
            .card-modul { border-radius: 20px; }
            .notification-footer { flex-direction: column; align-items: stretch; gap: 10px; text-align: center; }
            .btn-reupload { justify-content: center; width: 100%; box-sizing: border-box; }
            .draft-card-item > div { flex-direction: column !important; align-items: stretch !important; gap: 10px !important; }
            .draft-card-item a { width: 100%; text-align: center; box-sizing: border-box; }
            .info-meta { flex-direction: column; gap: 10px; }
            .info-meta span { border-radius: 14px; }
            .btn-dark-mode { width: 100%; justify-content: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }

        /* DARK MODE */
        body.dark-mode {
            background-color: #0f172a !important;
            background-image:
                radial-gradient(900px 420px at 100% -10%, rgba(16, 185, 129, 0.10), transparent 60%),
                radial-gradient(700px 380px at 15% 110%, rgba(2, 132, 199, 0.08), transparent 60%);
            color: #f1f5f9 !important;
        }
        body.dark-mode .top-header-flex { background: rgba(30, 41, 59, 0.75); border-color: #334155; box-shadow: 0 10px 30px -14px rgba(0, 0, 0, 0.6); }
        body.dark-mode .top-header h1, body.dark-mode .section-title { color: #f8fafc !important; }
        body.dark-mode .top-header p { color: #94a3b8; }
        body.dark-mode .top-header p strong { color: #34d399; }
        body.dark-mode .section-title::after { background: linear-gradient(90deg, rgba(148, 163, 184, 0.35), transparent); }
        body.dark-mode .card-modul {
            background-color: #1e293b !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .info-kantor-card {
            background-color: #1e293b !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .card-modul h3, body.dark-mode .info-kantor-card h4 { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .info-kantor-card p, body.dark-mode .info-meta { color: #cbd5e1 !important; }
        body.dark-mode .info-meta span { background: rgba(255, 255, 255, 0.04); border-color: #334155; }
        body.dark-mode .info-meta strong { color: #34d399; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode .alert-success { background: rgba(16, 185, 129, 0.16); color: #a7f3d0; }
        body.dark-mode .alert-error { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
        body.dark-mode .notification-box { background: rgba(245, 158, 11, 0.12); border-color: rgba(245, 158, 11, 0.3); border-left-color: #f59e0b; }
        body.dark-mode .notification-box h4 { color: #fbbf24; }
        body.dark-mode .notification-box p { color: #fde68a; }
        body.dark-mode .notification-time { color: #fcd34d; }
        body.dark-mode .notification-footer { border-top-color: rgba(253, 230, 138, 0.25); }
        body.dark-mode div[style*="background: #fffbeb"] { background: rgba(245, 158, 11, 0.10) !important; }
        body.dark-mode div[style*="background: #fffbeb"] > h3 { color: #fbbf24 !important; }
        body.dark-mode div[style*="background: #fffbeb"] > p { color: #fde68a !important; }
        body.dark-mode .draft-card-item { background-color: #1e293b !important; border-color: #334155 !important; }
        body.dark-mode .draft-card-item h4 { color: #f1f5f9 !important; }
        body.dark-mode .draft-card-item div[style*="dashed"] { background: #0f172a !important; border-color: #334155 !important; color: #94a3b8 !important; }
    
        .draft-panel { background:#fffbeb; border:1px solid #fde4a1; border-left:5px solid #f59e0b; border-radius:20px; padding:22px; margin:0 0 26px; box-shadow:var(--shadow-card); }
        .draft-panel-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:16px; }
        .draft-panel-head h3 { color:#92400e; margin:0 0 5px; font-size:18px; font-weight:800; }
        .draft-panel-head p { margin:0; font-size:13px; color:#854d0e; line-height:1.5; }
        .draft-count { background:#fef3c7; color:#92400e; border:1px solid #fcd34d; padding:7px 12px; border-radius:10px; white-space:nowrap; font-weight:800; font-size:13px; }
        .draft-search { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
        .draft-search input { flex:1 1 250px; width:0; min-width:0; padding:11px 13px; border:1px solid #e7c47a; border-radius:10px; background:white; font:inherit; font-size:13px; color:#1e293b; }
        .draft-search button, .draft-secondary, .draft-pagination a, .draft-current { display:inline-flex; justify-content:center; align-items:center; padding:10px 12px; border-radius:10px; font-weight:700; font-size:12px; text-decoration:none; cursor:pointer; white-space:nowrap; }
        .draft-search button { border:1px solid #b45309; background:#b45309; color:white; font-family:inherit; }
        .draft-secondary, .draft-pagination a { background:white; color:#92400e; border:1px solid #e7c47a; }
        .draft-secondary:hover, .draft-pagination a:hover { background:#fef3c7; }

        .draft-search [hidden], .draft-live-status[hidden], #draft-selection-notice[hidden] { display:none; }
        .draft-live-status { margin:0 0 12px; font-size:13px; color:#854d0e; }
        .draft-live-status.is-error { color:#b91c1c; }
        body.dark-mode .draft-live-status { color:#fde68a; }
        body.dark-mode .draft-live-status.is-error { color:#fca5a5; }
        .draft-activity-box { --draft-row-height:64px; max-height:calc(5 * var(--draft-row-height) + 2px); box-sizing:border-box; overflow-y:auto; overflow-x:hidden; overscroll-behavior-y:contain; scrollbar-gutter:stable; background:#fff; border:1px solid #e7c47a; border-radius:12px; }
        .draft-activity-row { display:flex; align-items:center; gap:12px; height:var(--draft-row-height); min-height:var(--draft-row-height); box-sizing:border-box; padding:8px 14px; border-bottom:1px solid #f0e4cd; text-decoration:none; color:#263548; }
        .draft-activity-row:last-child { border-bottom-color:transparent; }
        .draft-activity-row:hover, .draft-activity-row:focus-visible { background:#fff5db; color:#92400e; }
        .draft-activity-row:focus-visible { outline:2px solid #b45309; outline-offset:-2px; }
        .draft-activity-copy { flex:1; min-width:0; display:flex; flex-direction:column; gap:4px; }
        .draft-activity-title,.draft-activity-detail { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .draft-activity-title { font-size:14px; line-height:19px; font-weight:700; }
        .draft-activity-detail { font-size:12px; line-height:17px; color:#64748b; }
        .draft-activity-arrow { color:#b45309; font-weight:700; flex-shrink:0; }
        .draft-activity-more { font:inherit; cursor:pointer; }
        .draft-activity-more[hidden] { display:none; }
        .draft-activity-more:disabled { opacity:.6; cursor:wait; }
        body.dark-mode .draft-activity-box { background:#1e293b; border-color:#80643a; }
        body.dark-mode .draft-activity-row { color:#f1f5f9; border-bottom-color:#334155; }
        body.dark-mode .draft-activity-row:hover, body.dark-mode .draft-activity-row:focus-visible { background:#3c3528; color:#fde68a; }
        body.dark-mode .draft-activity-detail { color:#aebdd0; }
        body.dark-mode .draft-activity-arrow { color:#fcd34d; }
        @media(max-width:600px) { .draft-activity-row { padding:8px 10px; gap:8px; } .draft-activity-title { font-size:13px; } }
        .draft-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:14px; }
        .draft-card-item { min-width:0; overflow-wrap:anywhere; }
        .draft-list-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:16px; color:#854d0e; font-size:12px; }
        .draft-pagination { display:flex; align-items:center; flex-wrap:wrap; gap:5px; }
        .draft-current { background:#b45309; color:white; border:1px solid #b45309; cursor:default; }
        .draft-empty { border:1px dashed #e7c47a; background:#fffdf6; color:#854d0e; padding:18px; border-radius:12px; text-align:center; font-size:13px; }
        .draft-back { display:inline-block; margin-top:16px; font-weight:700; color:#047857; font-size:13px; }
        .draft-sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        body.dark-mode .draft-panel { background:#243045; border-color:#6c552c; border-left-color:#f59e0b; }
        body.dark-mode .draft-panel-head h3, body.dark-mode .draft-panel-head p, body.dark-mode .draft-list-footer { color:#fde68a; }
        body.dark-mode .draft-search input, body.dark-mode .draft-secondary, body.dark-mode .draft-pagination a, body.dark-mode .draft-empty { background:#1e293b; color:#fef3c7; border-color:#80643a; }
        body.dark-mode .draft-back { color:#6ee7b7; }
        @media(max-width:600px) { .draft-panel { padding:14px; } .draft-search input { flex:1 1 100%; width:100%; } .draft-search button,.draft-search .draft-secondary { flex:1; } .draft-panel-head { flex-wrap:wrap; } }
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
                <a href="<?= BASE_URL ?>/dashboard-pegawai"<?= !$isDraftPage ? ' class="active"' : '' ?>>
                    <span class="nav-icon">🏠</span>
                    <span class="nav-text">Beranda Pegawai</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-input">
                    <span class="nav-icon">📤</span>
                    <span class="nav-text">Input Laporan</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-draft"<?= $isDraftPage ? ' class="active"' : '' ?>>
                    <span class="nav-icon">📝</span><span class="nav-text">Daftar Draft</span>
                </a>
                <a href="<?= BASE_URL ?>/pegawai-history">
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
        <div class="top-header-flex">
            <div class="top-header-left">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1><?= $isDraftPage ? "Daftar Draft Laporan" : "Dashboard Pegawai" ?></h1>
                    <p>Wilayah Kerja: <strong><?= htmlspecialchars($_SESSION['nama_wilayah'] ?? '-') ?></strong></p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <?php if (!empty($notifications)): ?>
            <?php foreach($notifications as $notif): ?>
                <div class="notification-box">
                    <h4>⚠️ Pemberitahuan Penting dari Administrator</h4>
                    <p><?= htmlspecialchars($notif->pesan) ?></p>
                    <div class="notification-footer">
                        <span class="notification-time">Waktu: <?= htmlspecialchars($notif->waktu) ?></span>
                        <?php if (!empty($notif->id_report)): ?>
                            <a href="<?= BASE_URL ?>/detail-report?id=<?= $notif->id_report ?>" class="btn-reupload">📤 Upload Ulang ke Detail Laporan</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- KOTAK DRAFT KOLABORASI TIM WILKER -->
        <section class="draft-panel" aria-labelledby="draft-heading">
            <div class="draft-panel-head">
                <div>
                    <h3 id="draft-heading">📝 <?= $isDraftPage ? 'Seluruh Draft Wilayah Kerja' : 'Aktivitas Draft Terbaru' ?></h3>
                    <p><?= $isDraftPage ? 'Ketik nama kapal, kategori, petugas, atau tanggal. Hasil muncul otomatis.' : 'Klik aktivitas untuk membuka draft. Ketik untuk mencari, atau gulir untuk melihat draft lainnya.' ?></p>
                </div>
                <span class="draft-count" id="draft-live-count"><?= number_format($draftTotal, 0, ',', '.') ?> <?= $draftKeyword !== '' ? 'hasil' : 'draft' ?></span>
            </div>
            <form class="draft-search" id="draft-search-form" action="<?= $h(BASE_URL . ($isDraftPage ? '/pegawai-draft' : '/dashboard-pegawai')) ?>" method="get" role="search">
                <label class="draft-sr-only" for="draft-q">Cari draft laporan</label>
                <input type="search" id="draft-q" name="q" maxlength="120" value="<?= $h($draftKeyword) ?>" autocomplete="off" placeholder="Ketik untuk mencari draft...">
                <button type="submit">🔍 Cari Draft</button>
                <a id="draft-search-reset" class="draft-secondary" href="<?= $h(BASE_URL . ($isDraftPage ? '/pegawai-draft' : '/dashboard-pegawai')) ?>"<?= $draftKeyword === '' && $selectedDraftId === null ? ' hidden' : '' ?>>Reset</a>
                <?php if (!$isDraftPage): ?><a class="draft-secondary" href="<?= $h(BASE_URL . '/pegawai-draft') ?>">Lihat Semua Draft →</a><?php endif; ?>
            </form>
            <?php if ($isDraftPage): ?>
                <div id="draft-selection-notice" class="draft-list-footer" style="margin:0 0 12px"<?= $selectedDraftId === null ? ' hidden' : '' ?>>
                    <span>Menampilkan draft yang dipilih dari beranda. Ketik kata kunci untuk mencari draft lain.</span>
                    <a class="draft-secondary" href="<?= $h(BASE_URL . '/pegawai-draft') ?>">Lihat Semua Draft →</a>
                </div>
            <?php endif; ?>
            <p id="draft-live-status" class="draft-live-status" role="status" aria-live="polite">Ketik untuk mencari draft secara otomatis.</p>
            <div id="draft-live-results" aria-busy="false" data-page="<?= $draftPage ?>" data-total="<?= $draftTotal ?>" data-has-more="<?= $draftPage < $draftPages ? '1' : '0' ?>">
                <?php require __DIR__ . '/pegawai_draft_results.php'; ?>
            </div>
            <?php if ($isDraftPage): ?><a class="draft-back" href="<?= $h(BASE_URL . '/dashboard-pegawai') ?>">← Kembali ke beranda</a><?php endif; ?>
        </section>

        <?php if (!$isDraftPage): ?>
        <h3 class="section-title">Menu Utama Pegawai (Aksi Cepat)</h3>
        <div class="grid-container">
            <a href="<?= BASE_URL ?>/pegawai-input" class="card-modul" style="border-top-color: #0d9488; --hover-bg: #f0fdfa;">
                <span class="subtitle" style="color: #0d9488;">Aksi Cepat</span>
                 <img src="<?= BASE_URL ?>/assets/img/logo_aksicepatinput.webp" alt="Logo Input" class="hero-logo">
                 <h3>Input Laporan Baru</h3>
                <p>Unggah dokumen permohonan dan hasil pemeriksaan alat angkat / kekarantinaan.</p>
            </a>

            <a href="<?= BASE_URL ?>/pegawai-history" class="card-modul" style="border-top-color: #10b981; --hover-bg: #dcfce7;">
                <span class="subtitle" style="color: #10b981;">Arsip</span>
                 <img src="<?= BASE_URL ?>/assets/img/logo_aksicepatriwayat.webp" alt="Logo Riwayat" class="hero-logo">
                 <h3>Riwayat Upload</h3>
                <p>Lihat status laporan yang telah dikirim, tambahkan file, atau pantau catatan dari admin.</p>
            </a>
        </div>

        <h3 class="section-title">Informasi Tentang Kantor</h3>
        <div class="info-kantor-card">
            <h4>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h4>
            <p>
                Instansi pemerintah yang bertanggung jawab dalam penyelenggaraan kekarantinaan kesehatan di wilayah kerja Pelabuhan/Bandara Banjarmasin dan sekitarnya. Bertugas melaksanakan pengawasan alat angkut, muatan, orang, serta penerbitan dokumen kesehatan seperti COP, PHQC, Sanitasi Kapal, dan SP3K secara profesional dan transparan.
            </p>
            <div class="info-meta">
                <span>📍 <strong>Wilayah Kerja:</strong> <?= htmlspecialchars($_SESSION['nama_wilayah'] ?? 'Banjarmasin') ?></span>
                <span>🌐 <strong>Sistem:</strong> SILANGKAR Terintegrasi Digital</span>
            </div>
        </div>
        <?php endif; ?>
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
<script>
(function () {
    'use strict';
    const form = document.getElementById('draft-search-form');
    const input = document.getElementById('draft-q');
    const reset = document.getElementById('draft-search-reset');
    const results = document.getElementById('draft-live-results');
    const count = document.getElementById('draft-live-count');
    const status = document.getElementById('draft-live-status');
    const selectedNotice = document.getElementById('draft-selection-notice');
    if (!form || !input || !reset || !results || !count || !status || !window.fetch || !window.URL) return;

    const isList = <?= $isDraftPage ? 'true' : 'false' ?>;
    const route = isList ? 'pegawai-draft' : 'dashboard-pegawai';
    let timer, controller, activityController, generation = 0, activityBusy = false, failed = false;
    let activeKeyword = input.value.trim();
    status.textContent = 'Live Search aktif — hasil muncul saat Anda mengetik.';
    form.dataset.liveSearch = 'v2';

    // Use the URL actually loaded in the browser, not a configured host that may differ behind a NAS proxy.
    function resultUrl(keyword, page) {
        const url = new URL(window.location.href);
        ['q','page','fragment','id_draft','_'].forEach(key => url.searchParams.delete(key));
        if (keyword) url.searchParams.set('q', keyword);
        if (page > 1) url.searchParams.set('page', String(page));
        return url;
    }
    function directUrl(keyword, page) {
        const url = resultUrl(keyword, page);
        const path = url.pathname.replace(/\/+$/, '');
        if (path.endsWith('/' + route)) url.pathname = path.slice(0, -route.length) + 'index.php';
        else if (!path.endsWith('/index.php')) return null;
        url.searchParams.set('url', route);
        return url;
    }
    function announce(message, error = false) {
        status.textContent = message; status.classList.toggle('is-error', error);
    }
    function busy(value) { results.setAttribute('aria-busy', String(value)); }
    function cancelled(signal) { return signal && signal.aborted; }
    function makeController() { return window.AbortController ? new AbortController() : null; }

    async function fetchResult(url, fragment, signal) {
        if (fragment) url.searchParams.set('fragment', '1');
        const response = await fetch(url.toString(), {
            credentials:'same-origin', cache:'no-store',
            headers:{'Accept': fragment ? 'application/json, text/html' : 'text/html', 'X-Requested-With':'XMLHttpRequest'},
            ...(signal ? {signal} : {})
        });
        if (response.status === 401 || response.status === 403) throw new Error('session');
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const raw = await response.text();
        if (cancelled(signal)) throw new Error('aborted');
        // Normal JSON response, or the actual rendered results if a proxy drops the fragment argument.
        try {
            const data = JSON.parse(raw.replace(/^\uFEFF/, ''));
            if (typeof data.html === 'string' && typeof data.count_label === 'string' &&
                typeof data.keyword === 'string' && Number.isInteger(data.page) && Number.isInteger(data.total)) return data;
        } catch (_) {}
        const doc = new DOMParser().parseFromString(raw, 'text/html');
        const box = doc.getElementById('draft-live-results');
        const label = doc.getElementById('draft-live-count');
        const field = doc.getElementById('draft-q');
        if (box && label && field) {
            const total = Number(box.dataset.total), page = Number(box.dataset.page);
            if (Number.isInteger(total) && Number.isInteger(page)) {
                return {html:box.innerHTML, count_label:label.textContent.trim(), keyword:field.value.trim(),
                    page, total, has_more:box.dataset.hasMore === '1'};
            }
        }
        if (response.redirected && doc.querySelector('input[name="password"]')) throw new Error('session');
        throw new Error('response');
    }

    async function request(keyword, page, signal) {
        const urls = [[resultUrl(keyword,page),true]];
        const direct = directUrl(keyword,page);
        if (direct && direct.pathname !== urls[0][0].pathname) urls.push([direct,true]);
        // The ordinary page is a final fallback; no navigation or loss of input focus is required.
        urls.push([resultUrl(keyword,page),false]);
        let error;
        for (const [url, fragment] of urls) {
            if (cancelled(signal)) throw new Error('aborted');
            try {
                const data = await fetchResult(url, fragment, signal);
                if (data.keyword !== keyword) throw new Error('response');
                return data;
            } catch (e) {
                if (cancelled(signal) || e.message === 'session') throw e;
                error = e;
            }
        }
        throw error || new Error('response');
    }

    function initActivity() {
        const box = results.querySelector('#draft-activity-box');
        const more = results.querySelector('#draft-activity-more');
        const note = results.querySelector('#draft-activity-status');
        if (!box || !note || !more) return;
        let page = Number(box.dataset.page) || 1;
        let hasMore = box.dataset.hasMore === '1';
        let scrollError = false;
        const seen = new Set(Array.from(box.querySelectorAll('[data-draft-id]'), a => a.dataset.draftId));
        more.hidden = !hasMore;
        async function loadMore() {
            if (!hasMore || activityBusy || results.getAttribute('aria-busy') === 'true') return;
            const id = generation, next = page + 1;
            activityBusy = true; scrollError = false; more.disabled = true;
            note.textContent = 'Memuat aktivitas lainnya…';
            activityController = makeController();
            const signal = activityController && activityController.signal;
            try {
                const data = await request(activeKeyword, next, signal);
                if (id !== generation || !box.isConnected) return;
                if (data.page === next) {
                    const template = document.createElement('template');
                    template.innerHTML = data.html;
                    template.content.querySelectorAll('.draft-activity-row[data-draft-id]').forEach(row => {
                        if (!seen.has(row.dataset.draftId)) { seen.add(row.dataset.draftId); box.appendChild(row); }
                    });
                    page = next;
                }
                hasMore = data.page === next && data.has_more === true;
                more.hidden = !hasMore;
                note.textContent = hasMore ? 'Gulir untuk melihat aktivitas lainnya.' : 'Semua aktivitas yang tersedia telah dimuat.';
            } catch (e) {
                if (id !== generation || cancelled(signal)) return;
                scrollError = true;
                note.textContent = 'Gagal memuat. Klik Muat lebih banyak untuk mencoba lagi.';
            } finally {
                if (id === generation) { activityBusy = false; activityController = null; more.disabled = false; }
            }
        }
        more.addEventListener('click', loadMore);
        box.addEventListener('scroll', () => {
            if (!scrollError && box.scrollHeight - box.scrollTop - box.clientHeight <= 64) loadMore();
        }, {passive:true});
    }

    function cancelPending() {
        clearTimeout(timer);
        if (controller) controller.abort();
        if (activityController) activityController.abort();
        // A cancelled load-more request may have disabled the old button.
        const more = results.querySelector('#draft-activity-more');
        if (more) more.disabled = false;
        controller = activityController = null; activityBusy = false;
        return ++generation;
    }
    async function search(keyword, page, id) {
        if (id !== generation) return;
        controller = makeController();
        const signal = controller && controller.signal;
        try {
            const data = await request(keyword, page, signal);
            if (id !== generation || cancelled(signal)) return;
            results.innerHTML = data.html;
            results.dataset.total = String(data.total);
            results.dataset.page = String(data.page);
            results.dataset.hasMore = data.has_more ? '1' : '0';
            count.textContent = data.count_label;
            activeKeyword = data.keyword; failed = false;
            if (selectedNotice) selectedNotice.hidden = true;
            announce(data.total ? data.count_label + ' ditemukan.' : 'Tidak ada draft yang cocok.');
            try { window.history.replaceState(null, '', resultUrl(data.keyword, isList ? data.page : 1)); } catch (_) {}
            initActivity();
        } catch (e) {
            if (id !== generation || cancelled(signal)) return;
            failed = true;
            announce(e.message === 'session' ? 'Sesi login berakhir. Muat ulang halaman untuk masuk kembali.'
                : 'Live Search belum dapat memuat. Klik Cari Draft untuk pencarian biasa.', true);
        } finally {
            if (id === generation) { controller = null; busy(false); }
        }
    }
    function schedule(immediate = false, page = 1) {
        const id = cancelPending();
        const keyword = input.value.trim();
        reset.hidden = !keyword; failed = false;
        busy(true); announce('Mencari draft…');
        if (immediate) search(keyword,page,id);
        else timer = setTimeout(() => search(keyword,page,id), 200);
    }
    input.addEventListener('input', e => { if (!e.isComposing) schedule(); });
    input.addEventListener('compositionend', () => schedule());
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (failed) { window.location.assign(resultUrl(input.value.trim(),1)); return; }
        schedule(true);
    });
    reset.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault(); input.value = ''; input.focus(); schedule(true);
    });
    results.addEventListener('click', event => {
        const link = event.target.closest('.draft-pagination a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const params = new URL(link.href, window.location.href).searchParams;
        if ((params.get('q') || '') !== input.value.trim()) { schedule(true); return; }
        schedule(true, Number(params.get('page')) || 1);
    });
    initActivity();
})();
</script>
</body>
</html>