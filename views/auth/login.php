<?php
// File: views/auth/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kumpulan sekitar 500 kosakata bahasa Banjar tanpa duplikat untuk Captcha
$kata_banjar = [
    'ACAK',
    'ACIL',
    'ADING',
    'ALUH',
    'AMPUN',
    'AMUN',
    'ANANG',
    'ANUM',
    'ASAK',
    'BABAK',
    'BABAMBEN',
    'BABAR',
    'BABARAS',
    'BABATIS',
    'BADADAI',
    'BADAHAK',
    'BADANGSANAK',
    'BAGADANG',
    'BAGARAK',
    'BAGAWI',
    'BAGIMIT',
    'BAGINCU',
    'BAGIUR',
    'BAGULING',
    'BAHARI',
    'BAHIMAT',
    'BAISUKAN',
    'BAJAJAK',
    'BAJUANG',
    'BAKUNYUNG',
    'BAKUT',
    'BALABAR',
    'BALAMUT',
    'BALANGKAH',
    'BALARIAN',
    'BALUCUT',
    'BAMAM',
    'BAMASAK',
    'BANAR',
    'BANGAT',
    'BANIH',
    'BAPADAH',
    'BAPAKAH',
    'BAPAKUL',
    'BAPANDIR',
    'BAPAPAI',
    'BAPUTAR',
    'BARABUT',
    'BARANAK',
    'BARATAAN',
    'BASAMBAT',
    'BASASAK',
    'BASUSUN',
    'BATAGUR',
    'BATAMPURUNG',
    'BATAPIH',
    'BATATUKAR',
    'BATIMBUN',
    'BAUR',
    'BINJAI',
    'BUBUHAN',
    'BUJUR',
    'BUNGAS',
    'BUNGUL',
    'CANGKAL',
    'DANGKOL',
    'DANGSANAK',
    'GABUT',
    'GAGAH',
    'GALAM',
    'GANAL',
    'GANCANG',
    'GASAN',
    'GATEL',
    'GAYAM',
    'GIGIHAN',
    'GUNTUR',
    'HALILIPAN',
    'HALUS',
    'HAMBAWANG',
    'HANDAK',
    'HANYAR',
    'HARAT',
    'HARUAN',
    'HUMA',
    'IKAM',
    'ILUNG',
    'INGGIH',
    'ISUK',
    'JUKUNG',
    'JULAK',
    'KADA',
    'KAINA',
    'KAKAMBU',
    'KAKANAKAN',
    'KAKANYANGAN',
    'KALIMBUAI',
    'KALULUT',
    'KALUWING',
    'KAMARI',
    'KAMINTING',
    'KANCING',
    'KAPOT',
    'KARAWIT',
    'KASAI',
    'KASTELA',
    'KASTURI',
    'KELOTOK',
    'KUINI',
    'KUITAN',
    'LAIS',
    'LAKASI',
    'LALAP',
    'LANGKAR',
    'LAWAN',
    'LIHUM',
    'LIHUNG',
    'MAHADANG',
    'MAMAKAN',
    'MAMANDANG',
    'MAMBARA',
    'MAMBARI',
    'MAMBAWA',
    'MAMBULIK',
    'MANDAI',
    'MANJAJAK',
    'MANUKAR',
    'MANYAMBAT',
    'MANYARAH',
    'MANYURU',
    'MARAS',
    'MARISTA',
    'NANG',
    'NGALIH',
    'NGIDAM',
    'NGINTU',
    'NGUPI',
    'NYAMAN',
    'NYARU',
    'NYAWA',
    'NYUMPUT',
    'PAHUMAAN',
    'PAKASAM',
    'PALUI',
    'PAMBAKAL',
    'PANDER',
    'PAPUYU',
    'PAYA',
    'PIAN',
    'PINA',
    'PUHUN',
    'PURUN',
    'PUYU',
    'RAMANIA',
    'RANCAK',
    'RUMBIA',
    'SABAK',
    'SAMALAM',
    'SIRING',
    'TAMBANGAN',
    'TATANG',
    'TAWAK',
    'TIMPAKUL',
    'TITIAN',
    'TIWADAK',
    'TUHA',
    'ULUN',
    'UPIH',
    'UTUH',
    'WADI',
    'WALUT',
    'WAYAH',
    'WINIH'
];

// Jika ada permintaan refresh captcha via AJAX/JS
if (isset($_GET['refresh_captcha'])) {
    $_SESSION['captcha'] = $kata_banjar[array_rand($kata_banjar)];
    echo $_SESSION['captcha'];
    exit;
}

if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = $kata_banjar[array_rand($kata_banjar)];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SILANGKAR</title>
    <!-- Memuat font kursif/bersambung untuk Captcha -->
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        body { 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
            position: relative; 
        }

        .bg-image {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover; 
            z-index: -2; 
        }
        
        .bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(6, 95, 70, 0.85), rgba(4, 120, 87, 0.85)); 
            z-index: -1; 
        }
        
        .login-wrapper { width: 100%; max-width: 1050px; background: white; border-radius: 20px; box-shadow: 0 25px 50px rgba(0,0,0,0.3); display: flex; flex-direction: row !important; flex-wrap: nowrap !important; overflow: hidden; position: relative; z-index: 10; }

        .left-panel { flex: 1; width: 50%; min-width: 0; background: linear-gradient(135deg, #065f46, #047857); color: white; padding: 45px 40px; display: flex; flex-direction: column; justify-content: space-between; position: relative; z-index: 1; }
        
        .left-panel::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: radial-gradient(rgba(255,255,255,0.1) 2px, transparent 2px);
            background-size: 30px 30px;
            opacity: 0.5;
            z-index: -1;
        }

        .left-badge { display: inline-block; background: rgba(255, 255, 255, 0.15); padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 25px; backdrop-filter: blur(5px); }
        
        .left-title { 
            font-size: 30px; 
            font-weight: bold; 
            line-height: 1.3; 
            margin-bottom: 15px; 
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .left-desc { font-size: 14px; color: #d1fae5; line-height: 1.6; margin-bottom: 30px; }
        .badge-features { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 40px; }
        .feature-pill { background: rgba(255, 255, 255, 0.12); padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 500; backdrop-filter: blur(5px); }
        .left-stats { display: flex; gap: 30px; border-top: 1px solid rgba(255, 255, 255, 0.15); padding-top: 20px; }
        .stat-item h3 { font-size: 22px; font-weight: bold; margin-bottom: 2px; }
        .stat-item p { font-size: 12px; color: #a7f3d0; }
        .left-footer { font-size: 12px; color: #a7f3d0; margin-top: 20px; }

        .right-panel { flex: 1; width: 50%; min-width: 0; padding: 45px 40px; display: flex; flex-direction: column; justify-content: center; background: #ffffff; }
        
        .form-logo { text-align: center; margin-bottom: 15px; }
        .form-logo img { 
            width: 150px; 
            height: 150px; 
            object-fit: contain; 
            filter: drop-shadow(0 5px 8px rgba(0,0,0,0.15)); 
            animation: floatingLogo 4s ease-in-out infinite;
            transition: transform 0.3s; 
        }
        
        @keyframes floatingLogo {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .form-logo img:hover { transform: scale(1.08); animation-play-state: paused; }
        
        .form-header { text-align: center; margin-bottom: 25px; }
        
        .typing-welcome-wrapper {
            display: inline-block;
            text-align: left;
        }

        .form-header h2.typing-welcome { 
            color: #064e3b; 
            font-size: 24px; 
            font-weight: bold; 
            margin-bottom: 5px; 
            overflow: hidden;
            white-space: nowrap;
            border-right: 3px solid #0d9488;
            width: 0;
            display: inline-block;
            animation: typingWelcome 5s infinite steps(14, end), blink-caret 0.75s step-end infinite;
        }

        @keyframes typingWelcome {
            0% { width: 0; border-color: #0d9488; }
            45% { width: 14ch; border-color: #0d9488; }
            50% { border-color: transparent; }
            85% { width: 14ch; border-color: transparent; }
            95% { width: 0; border-color: transparent; }
            100% { width: 0; border-color: #0d9488; }
        }

        @keyframes blink-caret {
            from, to { border-color: transparent; }
            50% { border-color: #0d9488; }
        }

        .form-header p { color: #64748b; font-size: 14px; }
        
        .alert-error { background: #fee2e2; color: #b91c1c; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; border-left: 4px solid #ef4444; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; border-left: 4px solid #10b981; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px; }
        .input-wrapper { position: relative; }
        .form-control { width: 100%; padding: 12px 15px 12px 42px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; outline: none; transition: border-color 0.2s, box-shadow 0.2s; background: #f8fafc; }
        .form-control:focus { border-color: #0d9488; box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15); background: #ffffff; }
        .input-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 16px; }
        
        .captcha-container { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
        .captcha-box { flex: 1; background: #f0fdfa; border: 2px dashed #0d9488; padding: 10px; text-align: center; border-radius: 8px; transition: transform 0.2s; }
        .captcha-box:hover { transform: scale(1.02); }
        .captcha-text { font-family: 'Dancing Script', cursive; font-size: 34px; font-weight: 700; color: #064e3b; letter-spacing: 4px; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); transform: skew(-15deg); display: inline-block; user-select: none; }
        
        .btn-refresh-captcha { background: #0d9488; color: white; border: none; padding: 0 15px; height: 57px; border-radius: 8px; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; transition: background 0.2s, transform 0.2s; box-shadow: 0 4px 10px rgba(13, 148, 136, 0.2); }
        .btn-refresh-captcha:hover { background: #0f766e; transform: rotate(45deg); }

        .form-actions { display: flex; justify-content: space-between; align-items: center; font-size: 13px; margin-bottom: 25px; }
        .remember-me { display: flex; align-items: center; gap: 6px; color: #475569; cursor: pointer; }
        .forgot-link { color: #0d9488; text-decoration: none; font-weight: 600; transition: color 0.2s; }
        .forgot-link:hover { color: #0f766e; text-decoration: underline; }

        .btn-submit { width: 100%; background: linear-gradient(135deg, #065f46, #047857); color: white; border: none; padding: 13px; border-radius: 10px; font-size: 15px; font-weight: bold; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s, background 0.2s; box-shadow: 0 4px 12px rgba(4, 120, 87, 0.25); }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(4, 120, 87, 0.35); background: linear-gradient(135deg, #047857, #059669); }
        .btn-submit:active { transform: translateY(0); }

        .form-footer { text-align: center; margin-top: 25px; font-size: 13px; color: #64748b; }
        .form-footer a { color: #0d9488; font-weight: 600; text-decoration: none; transition: color 0.2s; }
        .form-footer a:hover { color: #0f766e; text-decoration: underline; }

        /* --- OVERLAY ANIMASI TRANSISI LOGIN BERHASIL (DIPERBESAR & DI TENGAH) --- */
        #login-transition-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(6, 95, 70, 0.97);
            z-index: 99999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            text-align: center;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        /* 1. Animasi dari Kecil ke Besar (Pop-in) */
        @keyframes scaleUpLogoCenter {
            0% { transform: scale(0.1) rotate(0deg); opacity: 0; }
            70% { transform: scale(1.1) rotate(0deg); opacity: 1; }
            100% { transform: scale(1) rotate(0deg); opacity: 1; }
        }

        /* 2. Animasi Berputar Terus Menerus setelah Besar */
        @keyframes spinLogoCenter {
            0% { transform: scale(1) rotate(0deg); }
            100% { transform: scale(1) rotate(360deg); }
        }

        .anim-logo-sequence {
            width: 200px; /* Diperbesar agar jelas */
            height: 200px; /* Diperbesar agar jelas */
            object-fit: contain;
            margin: 0 auto 20px auto;
            display: block;
            filter: drop-shadow(0 10px 25px rgba(0,0,0,0.4));
            animation: scaleUpLogoCenter 0.9s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards, 
                       spinLogoCenter 2.5s linear 0.9s infinite;
        }

        @media (max-width: 768px) { 
            .login-wrapper { flex-direction: column !important; max-width: 450px; } 
            .left-panel, .right-panel { width: 100% !important; padding: 30px 20px; } 
            .form-header h2.typing-welcome { white-space: normal; width: auto !important; animation: none !important; border-right: none !important; }
        }
    </style>
</head>
<body>

    <img src="<?= BASE_URL ?>/assets/img/kapal_login3.webp" alt="Background Kapal" class="bg-image">
    <div class="bg-overlay"></div>

    <div class="login-wrapper">
        <div class="left-panel">
            <div>
                <div class="left-badge">Sistem Informasi SILANGKAR</div>
                <div class="left-title">
                    Pemeriksaan Alat &amp; Dokumen Kekarantinaan
                </div>
                <p class="left-desc">Membangun pengawasan dan pelayanan kekarantinaan kesehatan yang profesional, transparan, dan terintegrasi digital.</p>
                <div class="badge-features">
                    <div class="feature-pill">🛡️ Validasi SOP</div>
                    <div class="feature-pill">📊 Laporan Cepat</div>
                </div>
            </div>
            <div>
                <div class="left-stats">
                    <div class="stat-item"><h3>Kelas I</h3><p>Banjarmasin</p></div>
                    <div class="stat-item"><h3>100%</h3><p>Digitalisasi</p></div>
                </div>
                <div class="left-footer">&copy; 2026 Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</div>
            </div>
        </div>

        <div class="right-panel">
            <div class="form-logo"><img src="<?= BASE_URL ?>/assets/img/logo_bkk.webp" alt="Logo Kantor"></div>
            <div class="form-header">
                <div class="typing-welcome-wrapper">
                    <h2 class="typing-welcome">Selamat Datang</h2>
                </div>
                <p>Login untuk mengakses sistem SILANGKAR</p>
            </div>

            <?php if(isset($_SESSION['error'])): ?><div class="alert-error"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>
            <?php if(isset($_SESSION['success'])): ?><div class="alert-success"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div><?php endif; ?>

            <form id="loginForm" action="<?= BASE_URL ?>/login" method="POST">
                <?= csrf_input() ?>
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••••••" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Buktikan Anda Manusia (Ketik Ulang Kata Ini)</label>
                    <div class="captcha-container">
                        <div class="captcha-box">
                            <span id="captchaText" class="captcha-text"><?= $_SESSION['captcha'] ?></span>
                        </div>
                        <button type="button" class="btn-refresh-captcha" onclick="refreshCaptcha()" title="Muat ulang kata captcha">🔄</button>
                    </div>
                    <div class="input-wrapper">
                        <span class="input-icon">✏️</span>
                        <input type="text" name="captcha" class="form-control" placeholder="Ketik captcha di sini..." required autocomplete="off">
                    </div>
                </div>

                <div class="form-actions">
                    <label class="remember-me"><input type="checkbox" name="remember"> Ingat Saya</label>
                    <a href="<?= BASE_URL ?>/home" class="forgot-link">&larr; Beranda Utama</a>
                </div>

                <button type="submit" class="btn-submit">Login ke Sistem</button>
            </form>

            <div class="form-footer">
                Belum punya akun? <a href="<?= BASE_URL ?>/register">Buat Akun</a>
            </div>
        </div>
    </div>

    <!-- OVERLAY ANIMASI SUKSES LOGIN (POSISI DI TENGAH & UKURAN BESAR) -->
    <div id="login-transition-overlay">
        <div style="width: 100%; max-width: 500px; padding: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
            <img src="<?= BASE_URL ?>/assets/img/logo_bkkside2.webp" alt="Logo SILANGKAR" class="anim-logo-sequence">
            <h2 style="font-size: 28px; color: #ecfdf5; margin: 0 0 10px 0; font-weight: bold; letter-spacing: 0.5px;">Login Berhasil!</h2>
            <p style="font-size: 15px; color: #a7f3d0; margin: 0;">Mengarahkan ke Beranda SILANGKAR...</p>
        </div>
    </div>

    <script>
        function refreshCaptcha() {
            fetch(window.location.href + (window.location.href.includes('?') ? '&' : '?') + 'refresh_captcha=1')
                .then(response => response.text())
                .then(newCaptcha => {
                    document.getElementById('captchaText').innerText = newCaptcha.trim();
                })
                .catch(error => console.error('Gagal memperbarui captcha:', error));
        }

        // Script Animasi Transisi & Penundaan Submit (2.5 Detik agar animasi puas terlihat)
        document.addEventListener("DOMContentLoaded", function() {
            const loginForm = document.getElementById("loginForm");
            const overlay = document.getElementById("login-transition-overlay");

            if (loginForm) {
                loginForm.addEventListener("submit", function(e) {
                    e.preventDefault(); // Tahan pengiriman form sementara

                    // Tampilkan overlay animasi
                    overlay.style.display = "flex";
                    setTimeout(() => {
                        overlay.style.opacity = "1";
                    }, 10);

                    // Lanjutkan submit form setelah 2.5 detik (memberi waktu animasi kecil ke besar lalu berputar)
                    setTimeout(() => {
                        HTMLFormElement.prototype.submit.call(loginForm);
                    }, 2500);
                });
            }
        });
    </script>
</body>
</html>