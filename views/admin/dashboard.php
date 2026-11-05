<?php
// File: views/admin/dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil data notifikasi unread untuk admin
global $pdo;
$admin_notifications = [];
if (isset($pdo) && isset($_SESSION['id_user'])) {
    $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? AND status = 'unread' ORDER BY waktu DESC");
    $stmtNotif->execute([$_SESSION['id_user']]);
    $admin_notifications = $stmtNotif->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - SILANGKAR</title>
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
            min-height: 100vh;
            overflow-x: hidden;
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

        /* ================================================= */
        /* AREA UTAMA                                        */
        /* ================================================= */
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

        .top-header h1 { color: var(--g-900); margin: 0 0 4px 0; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        .top-header p { color: #475569; margin: 0; font-size: 14px; line-height: 1.5; }

        /* Notifikasi sesi */
        .alert-success, .alert-error { padding: 14px 18px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; font-weight: 500; line-height: 1.5; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 5px solid #10b981; }
        .alert-error { background: #fee2e2; color: #b91c1c; border-left: 5px solid #ef4444; }

        /* Kartu backup */
        .card-backup {
            background-color: #ffffff;
            padding: 22px 26px;
            border-radius: 22px;
            border: 1px solid var(--line);
            border-left: 5px solid #0d9488;
            box-shadow: var(--shadow-card);
            margin-bottom: 26px;
            transition: all 0.4s ease;
        }
        .card-backup:hover { background-color: #ccfbf1 !important; transform: translateX(5px); box-shadow: 0 16px 34px -14px rgba(13, 148, 136, 0.35); }
        .btn-backup {
            background: #0d9488;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 10px 20px -10px rgba(13, 148, 136, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-backup:hover { transform: translateY(-2px); filter: brightness(1.08); }

        /* Kotak notifikasi unggahan ulang */
        .notification-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 5px solid #3b82f6;
            padding: 20px 24px;
            border-radius: 20px;
            margin-bottom: 26px;
            box-shadow: 0 14px 30px -18px rgba(59, 130, 246, 0.45);
        }
        .notification-box h4 { color: #1e40af; margin: 0 0 8px 0; font-size: 16px; font-weight: 800; }
        .notification-box p { color: #1e3a8a; margin: 0 0 12px 0; font-size: 14px; line-height: 1.6; }
        .notification-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; border-top: 1px solid #bfdbfe; padding-top: 14px; flex-wrap: wrap; gap: 10px; }
        .notification-time { font-size: 12px; font-weight: 500; color: #1d4ed8; }
        .btn-check-file {
            background: #2563eb;
            color: white;
            padding: 9px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 10px 20px -10px rgba(37, 99, 235, 0.9);
            transition: transform 0.2s, filter 0.2s;
        }
        .btn-check-file:hover { transform: translateY(-2px); filter: brightness(1.08); }

        /* Tombol & panel draft (inline style di HTML, dirapikan lewat selector atribut) */
        button[onclick*="draftModal"],
        a[href*="admin-all-drafts"] {
            border-radius: 14px !important;
            padding: 13px 22px !important;
            font-family: inherit;
            box-shadow: 0 14px 26px -14px rgba(0, 0, 0, 0.45) !important;
            transition: transform 0.2s, filter 0.2s !important;
        }
        button[onclick*="draftModal"]:hover,
        a[href*="admin-all-drafts"]:hover { transform: translateY(-2px); filter: brightness(1.07); }

        div[style*="background: #fffbeb"] {
            border-radius: 22px !important;
            border: 1px solid rgba(245, 158, 11, 0.25) !important;
            border-left: 5px solid #f59e0b !important;
            padding: 24px 26px !important;
            box-shadow: var(--shadow-card) !important;
        }
        div[style*="#fde68a"] {
            border-radius: 18px !important;
            padding: 20px !important;
            box-shadow: 0 10px 24px -16px rgba(180, 83, 9, 0.5);
            transition: transform 0.25s, box-shadow 0.25s;
        }
        div[style*="#fde68a"]:hover { transform: translateY(-3px); box-shadow: 0 18px 30px -16px rgba(180, 83, 9, 0.55); }
        div[style*="#fde68a"] > span { border-radius: 999px !important; padding: 5px 12px !important; }
        div[style*="#fde68a"] div[style*="dashed"] { border-radius: 12px !important; padding: 10px 12px !important; }
        div[style*="#fde68a"] a { border-radius: 10px !important; padding: 9px 14px !important; transition: transform 0.2s, filter 0.2s; }
        div[style*="#fde68a"] a:hover { transform: translateY(-1px); filter: brightness(1.05); }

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

        /* Kartu modul */
        .card-modul {
            background-color: #ffffff;
            border-radius: 24px;
            border: 1px solid var(--line);
            border-top: 4px solid #065f46;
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
        .card-modul p { color: #475569; font-size: 12px; margin: 0; line-height: 1.55; }
        .subtitle {
            font-size: 12px;
            font-weight: 700;
            text-transform: none;
            letter-spacing: 0.01em;
            margin-bottom: 12px;
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(6, 95, 70, 0.08);
            background: color-mix(in srgb, currentColor 12%, transparent);
        }

        /* Toast */
        .toast-notification {
            position: fixed;
            top: 25px;
            right: -400px;
            width: 330px;
            background: #ffffff;
            border-left: 6px solid #0d9488;
            box-shadow: 0 20px 44px -14px rgba(6, 78, 59, 0.35);
            border-radius: 18px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 16px 18px;
            transition: right 0.6s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 10000;
        }
        .toast-notification.show { right: 25px; }
        .toast-icon { font-size: 28px; }
        .toast-content h4 { margin: 0 0 5px 0; color: var(--g-900); font-size: 15px; font-weight: 800; }
        .toast-content p { margin: 0; color: #475569; font-size: 12px; line-height: 1.5; }

        /* Modal draft (inline style di HTML, dirapikan lewat selector) */
        #draftModal { background: rgba(6, 78, 59, 0.55) !important; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); }
        #draftModal > div { border-radius: 26px !important; padding: 30px !important; box-shadow: 0 40px 80px -30px rgba(0, 0, 0, 0.55); max-height: 92vh; overflow-y: auto; }
        #draftModal h3 { border-bottom: 1px solid var(--line) !important; padding-bottom: 14px !important; font-size: 19px; font-weight: 800; letter-spacing: -0.01em; }
        #draftModal label { font-size: 13px !important; color: #334155; }
        #draftModal select,
        #draftModal input[type="text"] {
            border-radius: 12px !important;
            padding: 12px 14px !important;
            border: 1px solid #cbd5e1 !important;
            background: #f8fafc;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        #draftModal select:focus,
        #draftModal input[type="text"]:focus { outline: none; background: #ffffff; border-color: #10b981 !important; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18); }
        #draftModal button[type="submit"] {
            border-radius: 14px !important;
            padding: 14px !important;
            font-family: inherit;
            background: linear-gradient(135deg, #047857, #059669) !important;
            box-shadow: 0 14px 26px -12px rgba(4, 120, 87, 0.8);
            transition: transform 0.2s, filter 0.2s;
        }
        #draftModal button[type="submit"]:hover { transform: translateY(-2px); filter: brightness(1.07); }
        #draftModal button[onclick*="none"] { width: 34px; height: 34px; border-radius: 10px !important; display: inline-flex; align-items: center; justify-content: center; transition: background 0.2s; }
        #draftModal button[onclick*="none"]:hover { background: #f1f5f9 !important; }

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
            .btn-dark-mode { width: 100%; justify-content: center; }
            .notification-footer { flex-direction: column; align-items: stretch; text-align: center; }
            .btn-check-file { justify-content: center; width: 100%; }
            .btn-backup { justify-content: center; width: 100%; box-sizing: border-box; display: flex; }
            .toast-notification { top: 15px; width: calc(100% - 30px); }
            .toast-notification.show { right: 15px; }
            .card-backup, .notification-box { border-radius: 18px; padding: 18px; }
            .card-modul { border-radius: 20px; }
            button[onclick*="draftModal"], a[href*="admin-all-drafts"] { width: 100%; justify-content: center; text-align: center; }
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
        body.dark-mode .section-title::after { background: linear-gradient(90deg, rgba(148, 163, 184, 0.35), transparent); }
        body.dark-mode .card-backup {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-top-color: #334155 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .card-modul {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-right-color: #334155 !important;
            border-bottom-color: #334155 !important;
            border-left-color: #334155 !important;
            box-shadow: 0 14px 34px -14px rgba(0, 0, 0, 0.6);
        }
        body.dark-mode .card-modul h3 { color: #34d399 !important; }
        body.dark-mode .card-modul p, body.dark-mode .card-backup p { color: #cbd5e1 !important; }
        body.dark-mode .btn-dark-mode { background: #34d399 !important; color: #064e3b !important; box-shadow: 0 8px 18px -8px rgba(52, 211, 153, 0.5); }
        body.dark-mode .notification-box { background: #1e3a8a !important; border-color: rgba(147, 197, 253, 0.25); border-left-color: #3b82f6 !important; }
        body.dark-mode .notification-box h4 { color: #93c5fd !important; }
        body.dark-mode .notification-box p { color: #bfdbfe !important; }
        body.dark-mode .notification-time { color: #93c5fd !important; }
        body.dark-mode .notification-footer { border-top-color: rgba(147, 197, 253, 0.25); }
        body.dark-mode .toast-notification { background: #1e293b; border-color: #34d399; color: #f1f5f9; box-shadow: 0 20px 44px -14px rgba(0, 0, 0, 0.7); }
        body.dark-mode .toast-content h4 { color: #34d399; }
        body.dark-mode .toast-content p { color: #cbd5e1; }
        body.dark-mode .alert-success { background: rgba(16, 185, 129, 0.16); color: #a7f3d0; }
        body.dark-mode .alert-error { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }
    </style>
</head>
<body>

    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div id="topRightToast" class="toast-notification">
        <div class="toast-icon">🚀</div>
        <div class="toast-content">
            <h4 id="toastTitle">Pemberitahuan Baru</h4>
            <p id="toastDesc">Sedang memuat data terbaru...</p>
        </div>
    </div>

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
            <div class="top-header-left">
                <button class="mobile-toggle-btn" onclick="toggleSidebar()">☰ Menu</button>
                <div class="top-header">
                    <h1>Panel Administrator</h1>
                    <p>Pilih kategori modul laporan dan dokumen administrasi di bawah ini.</p>
                </div>
            </div>
            <button onclick="toggleDarkMode()" id="darkModeBtn" class="btn-dark-mode">🌙 Mode Gelap</button>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="card-backup">
            <h3 style="color: #0f766e; margin-top: 0; display: flex; align-items: center; gap: 8px; font-size: 16px;">
                🛡 Sistem Backup & Keamanan Data
            </h3>
            <p style="font-size: 13px; margin-bottom: 12px; line-height: 1.5;">
                Sistem secara otomatis membuat cadangan lengkap database dan dokumen fisik setiap hari di background. Anda juga dapat mengunduh salinan backup terbaru secara manual kapan saja.
            </p>
            <a href="<?= BASE_URL ?>/admin-backup" class="btn-backup">
                📥 Download Backup Sistem (Manual)
            </a>
        </div>

        <?php if (!empty($admin_notifications)): ?>
            <?php foreach($admin_notifications as $notif): ?>
                <div class="notification-box">
                    <h4>🔔 Pemberitahuan: Unggahan Ulang Berkas Pegawai</h4>
                    <p><?= htmlspecialchars($notif->pesan) ?></p>
                    <div class="notification-footer">
                        <span class="notification-time">Waktu: <?= htmlspecialchars($notif->waktu) ?></span>
                        <?php if (!empty($notif->id_report)): ?>
                            <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $notif->id_report ?>" class="btn-check-file">🔍 Periksa & Lihat Berkas Baru</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div style="margin-bottom: 30px; display: flex; gap: 15px; flex-wrap: wrap;">
            <button onclick="document.getElementById('draftModal').style.display='flex'" style="background: #f59e0b; color: white; padding: 12px 20px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 14px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: 0.3s;">
                ➕ Buat Draft Penugasan (Lempar ke Wilker)
            </button>
            
            <a href="<?= BASE_URL ?>/admin-all-drafts" style="background: #0284c7; color: white; padding: 12px 20px; border: none; border-radius: 8px; font-weight: bold; text-decoration: none; font-size: 14px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: 0.3s; display: inline-flex; align-items: center;">
                🗂️ Lihat Seluruh Riwayat Penugasan Saya
            </a>
        </div>

        <?php if (!empty($admin_drafts)): ?>
        <div style="background: #fffbeb; border-left: 5px solid #f59e0b; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
            <h3 style="color: #b45309; margin-top: 0; display: flex; align-items: center; gap: 8px; font-size: 18px;">
                📝 Draft Penugasan yang Anda Buat (Menunggu Wilayah Kerja)
            </h3>
            <p style="color: #92400e; font-size: 14px; margin-bottom: 15px;">Daftar draft penugasan yang telah Anda kirimkan ke Wilayah Kerja. Anda dapat melihat isi/berkas yang masuk atau menghapusnya:</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                <?php foreach($admin_drafts as $draft): ?>
                <div style="background: white; border: 1px solid #fde68a; padding: 18px; border-radius: 8px; position: relative;">
                    <span style="background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold;"><?= htmlspecialchars($draft->kategori_laporan) ?> - <?= htmlspecialchars($draft->sub_kategori) ?></span>
                    
                    <h4 style="margin: 12px 0 5px 0; color: #1e293b; font-size: 16px;"><?= htmlspecialchars($draft->nama_kapal ?: '(Nama Kapal Belum Diisi)') ?></h4>
                    
                    <div style="font-size: 12px; color: #64748b; margin-bottom: 15px; background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px dashed #cbd5e1;">
                        <span style="display:block; margin-bottom: 4px;">🏢 <strong>Wilayah Tujuan:</strong> <?= htmlspecialchars($draft->nama_wilayah ?? 'Kantor Induk') ?></span>
                        <span style="display:block;">⏰ Dibuat: <?= htmlspecialchars($draft->waktu_upload) ?></span>
                    </div>
                    
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <a href="<?= BASE_URL ?>/admin-detail-report?id=<?= $draft->id_report ?>" style="background: #0284c7; color: white; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center; flex: 1;">👁️ Lihat Isi Draft</a>
                        <a href="<?= BASE_URL ?>/admin-delete-report?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin menghapus draft penugasan ini?');" style="background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center;">🗑️ Hapus</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <h3 class="section-title">Modul Laporan Pemeriksaan</h3>
        <div class="grid-container">

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('COP') ?>" class="card-modul" style="border-top-color: #0284c7; --hover-bg: #e0f2fe;">
                <span class="subtitle" style="color: #0284c7;">Laporan Pemeriksaan</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_cop.webp" alt="COP">
                <h3>COP</h3>
                <p>Certificate of Pratique<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('PHQC 14+') ?>" class="card-modul" style="border-top-color: #4f46e5; --hover-bg: #e0e7ff;">
                <span class="subtitle" style="color: #4f46e5;">Laporan Pemeriksaan</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_phqc14+.webp" alt="PHQC 14+">
                <h3>PHQC 14+</h3>
                <p>Port Health Quarantine Clearance<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SSCEC') ?>" class="card-modul" style="border-top-color: #0891b2; --hover-bg: #cffafe;">
                <span class="subtitle" style="color: #0891b2;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sscec.webp" alt="SSCEC">
                <h3>SSCEC</h3>
                <p>Ship Sanitation Control Exemption<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SSCC') ?>" class="card-modul" style="border-top-color: #0891b2; --hover-bg: #cffafe;">
                <span class="subtitle" style="color: #0891b2;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sscc.webp" alt="SSCC">
                <h3>SSCC</h3>
                <p>Ship Sanitation Control Certificate<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('SP3K') ?>" class="card-modul" style="border-top-color: #16a34a; --hover-bg: #dcfce7;">
                <span class="subtitle" style="color: #16a34a;">Laporan Pemeriksaan</span>
               <img src="<?= BASE_URL ?>/assets/img/logo_sp3k.webp" alt="SP3K">
                <h3>SP3K</h3>
                <p>Sertifikat Pengawasan Obat-Obatan Dan Alat Kesehatan Kapal<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <!-- OMKABA -->
            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('OMKABA') ?>" class="card-modul" style="border-top-color: #f97316; --hover-bg: #ffedd5;">
                <span class="subtitle" style="color: #f97316;">Laporan Pemeriksaan</span>
                 <img src="<?= BASE_URL ?>/assets/img/logo_omkaba.webp" alt="OMKABA">
                <h3>OMKABA</h3>
                <p>Pengawasan Obat, Makanan, Kosmetik, Alat Kesehatan, dan Bahan Adiktif<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <!-- GENDEC Ditaruh Terakhir / Paling Kanan -->
            <a href="<?= BASE_URL ?>/admin-category?kategori=<?= urlencode('GENDEC') ?>" class="card-modul" style="border-top-color: #3b82f6; --hover-bg: #eff6ff;">
                <span class="subtitle" style="color: #3b82f6;">Laporan Pemeriksaan</span>
                <img src="<?= BASE_URL ?>/assets/img/logo_gendec.webp" alt="GENDEC">
                <h3>GENDEC</h3>
                <p>General Declaration<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

        </div>

        <h3 class="section-title">Dokumen & Standar Operasional</h3>
        <div class="grid-container">
            <a href="<?= BASE_URL ?>/admin-documents?jenis=<?= urlencode('Format Surat Tugas') ?>" class="card-modul" style="border-top-color: #d97706; --hover-bg: #fef3c7;">
                <span class="subtitle" style="color: #d97706;">Dokumen Resmi</span>
                <img src="https://cdn-icons-png.flaticon.com/512/2921/2921226.png" alt="Format Surat Tugas">
                <h3>SURAT TUGAS</h3>
                <p>Template & Format Surat Tugas Pemeriksaan<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>

            <a href="<?= BASE_URL ?>/admin-documents?jenis=<?= urlencode('SOP') ?>" class="card-modul" style="border-top-color: #ea580c; --hover-bg: #ffedd5;">
                <span class="subtitle" style="color: #ea580c;">Panduan Kerja</span>
                <img src="https://cdn-icons-png.flaticon.com/512/1041/1041916.png" alt="SOP">
                <h3>SOP</h3>
                <p>Standar Operasional Prosedur Pelayanan<br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
            </a>
        </div>
    </div>

    <!-- MODAL DRAFT ADMIN -->
    <div id="draftModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; justify-content: center; align-items: center;">
        <div style="background: white; width: 90%; max-width: 500px; padding: 25px; border-radius: 12px; position: relative;">
            <button onclick="document.getElementById('draftModal').style.display='none'" style="position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 20px; cursor: pointer; color: #64748b;">✖</button>
            <h3 style="margin-top: 0; color: #064e3b; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Buat Draft Penugasan Baru</h3>
            
            <form action="<?= BASE_URL ?>/admin-create-draft" method="POST">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Pilih Wilayah Kerja Tujuan:</label>
                    <select name="id_wilayah" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <option value="">-- Pilih Wilayah --</option>
                        <?php if(!empty($wilayahList)): foreach($wilayahList as $wil): ?>
                            <option value="<?= $wil['id_wilayah'] ?>"><?= htmlspecialchars($wil['nama_wilayah']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Kategori Laporan:</label>
                    <select name="kategori_laporan" id="selectKategoriLaporan" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <!-- GENDEC dipindah ke paling bawah di opsi pilihan -->
                        <option value="COP">COP</option>
                        <option value="PHQC 14+">PHQC 14+</option>
                        <option value="SSCEC">SSCEC</option>
                        <option value="SSCC">SSCC</option>
                        <option value="SP3K">SP3K</option>
                        <option value="OMKABA">OMKABA</option>
                        <option value="GENDEC">GENDEC</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Jenis Kedatangan (Sub Kategori):</label>
                    <select name="sub_kategori" id="selectSubKategori" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                        <option value="Dalam Kota">NON RPL (Dalam Kota)</option>
                        <option value="Luar Kota">RPL (Luar Kota)</option>
                        <option value="Tidak Ada" style="display:none;">Tidak Ada (Khusus GENDEC & OMKABA)</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; color: #334155;">Nama Kapal (Opsional/Bisa diisi nanti):</label>
                    <input type="text" name="nama_kapal" placeholder="Masukkan nama kapal jika sudah ada" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #000;">
                </div>
                
                <button type="submit" style="width: 100%; background: #047857; color: white; padding: 12px; border: none; border-radius: 8px; font-weight: bold; font-size: 15px; cursor: pointer;">Kirim Penugasan Draft 🚀</button>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Logika Dropdown GENDEC & OMKABA (tanpa sub kategori)
        document.getElementById('selectKategoriLaporan').addEventListener('change', function() {
            const subSelect = document.getElementById('selectSubKategori');
            if (this.value === 'GENDEC' || this.value === 'OMKABA') {
                subSelect.value = 'Tidak Ada';
                Array.from(subSelect.options).forEach(opt => opt.disabled = true);
                subSelect.querySelector('option[value="Tidak Ada"]').disabled = false;
                subSelect.querySelector('option[value="Tidak Ada"]').style.display = 'block';
            } else {
                if (subSelect.value === 'Tidak Ada') subSelect.value = 'Dalam Kota';
                Array.from(subSelect.options).forEach(opt => opt.disabled = false);
                subSelect.querySelector('option[value="Tidak Ada"]').disabled = true;
                subSelect.querySelector('option[value="Tidak Ada"]').style.display = 'none';
            }
        });
        
        // Trigger perubahan awal saat form dibuka
        document.getElementById('selectKategoriLaporan').dispatchEvent(new Event('change'));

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

        function checkNewUploads() {
            fetch('<?= BASE_URL ?>/api/check-notifications', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Cache-Control': 'no-cache' }
            })
            .then(response => {
                if(response.ok) return response.json();
                throw new Error('Network error');
            })
            .then(data => {
                if (data && data.has_new) {
                    showTopRightToast(
                        data.title || '🔔 Dokumen Baru Masuk!', 
                        data.message || 'Ada pengguna yang baru saja mengunggah file laporan.'
                    );
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 5000); 
                }
            })
            .catch(error => {
                // Ignore silent network errors on polling
            });
        }

        function showTopRightToast(title, message) {
            document.getElementById('toastTitle').innerText = title;
            document.getElementById('toastDesc').innerText = message;
            
            const toast = document.getElementById('topRightToast');
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 5000);
        }

        setInterval(checkNewUploads, 10000);
    </script>
</body>
</html>