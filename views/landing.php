<?php
// File: views/landing.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SILANGKAR - Sistem Informasi Pemeriksaan Alat Angkut & Dokumen Kekarantinaan</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/ikon_web.jpeg">
    <style>
        /* Modern System Font Stack */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body { 
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            margin: 0; 
            padding: 0; 
            color: #334155; 
            background-color: #f4f7f6; 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }
        
        /* --- LAYER ATAS: HERO SECTION PREMIUM --- */
        .hero { 
            background: linear-gradient(135deg, #022c22 0%, #065f46 50%, #047857 100%);
            color: white; 
            padding: 80px 20px 140px 20px; 
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Pendaran Cahaya (Glow) di Background Hijau */
        .hero::before, .hero::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            z-index: 0;
            pointer-events: none;
        }
        .hero::before {
            top: -100px; left: -100px;
            width: 400px; height: 400px;
            background: rgba(16, 185, 129, 0.25);
        }
        .hero::after {
            bottom: -50px; right: -50px;
            width: 500px; height: 500px;
            background: rgba(2, 44, 34, 0.5);
        }
        
        .hero-container { 
            max-width: 1200px; 
            width: 100%;
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            gap: 40px; 
            z-index: 2;
            position: relative;
        }

        /* --- LOGO DIPERBESAR & MELAYANG --- */
        .photo-frame {
            width: 250px; 
            height: 250px; 
            display: flex;
            align-items: center;
            justify-content: center;
            animation: floating 6s ease-in-out infinite;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .hero-container > .photo-frame:first-child { animation-delay: 0s; }
        .hero-container > .photo-frame:last-child { animation-delay: -3s; }

        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        .photo-frame:hover {
            animation-play-state: paused;
            transform: scale(1.08);
        }
        
        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 15px 25px rgba(0,0,0,0.35));
            transition: transform 0.4s;
        }
        
        /* --- KONTEN TEKS HERO --- */
        .hero-content { 
            flex: 1; 
            text-align: center; 
            z-index: 10;
        }
        
        /* EFEK GELOMBANG (WAVE TEXT ANIMATION) UNTUK JUDUL SILANGKAR */
        .wave-title {
            display: inline-block;
            margin: 0 0 15px 0;
            font-size: 56px; 
            letter-spacing: 4px; 
            font-weight: 800;
            text-shadow: 0 15px 35px rgba(0,0,0,0.25);
        }

        .wave-title span {
            display: inline-block;
            animation: waveEffect 1.4s ease-in-out infinite;
            animation-delay: calc(0.1s * var(--i));
            color: #ffffff;
        }

        @keyframes waveEffect {
            0%, 100% {
                transform: translateY(0);
                color: #ffffff;
                text-shadow: 0 5px 15px rgba(0,0,0,0.2);
            }
            50% {
                transform: translateY(-15px);
                color: #a7f3d0;
                text-shadow: 0 20px 30px rgba(167, 243, 208, 0.4);
            }
        }

        /* EFEK GELOMBANG UNTUK TEKS DESKRIPSI DI BAWAHNYA */
        .wave-subtitle {
            margin: 0 auto 35px auto; 
            font-size: 16px; 
            color: #d1fae5; 
            line-height: 1.8; 
            font-weight: 400;
            max-width: 600px;
            opacity: 0.95;
            animation: subtitleWave 3.5s ease-in-out infinite;
        }

        @keyframes subtitleWave {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }
        
        /* --- TOMBOL LOGIN PREMIUM --- */
        .btn-login { 
            background: #ffffff; 
            color: #064e3b; 
            padding: 16px 40px; 
            border-radius: 50px; 
            text-decoration: none; 
            font-weight: 700; 
            display: inline-flex; 
            align-items: center;
            gap: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            font-size: 15px; 
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2); 
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        .btn-login::before {
            content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(6, 95, 70, 0.1), transparent); transition: all 0.5s ease;
        }
        .btn-login:hover::before { left: 100%; }
        
        .btn-login:hover { 
            background: #f0fdf4; 
            color: #047857;
            box-shadow: 0 20px 40px rgba(6, 95, 70, 0.3);
            transform: translateY(-4px);
            border-color: #a7f3d0;
        }
        .btn-login svg { transition: transform 0.3s ease; }
        .btn-login:hover svg { transform: translateX(5px); }

        /* --- KARTU MENU (OVERLAPPING DESIGN) --- */
        .container { 
            max-width: 1000px; 
            margin: -70px auto 0 auto; 
            padding: 0 20px 60px 20px; 
            z-index: 10;
            position: relative;
        }
        
        .grid-cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); 
            gap: 35px; 
        }
        
        .card-menu { 
            background: rgba(255, 255, 255, 0.98); 
            backdrop-filter: blur(20px);
            border-radius: 24px; 
            padding: 45px 40px; 
            text-align: left;
            box-shadow: 0 20px 50px rgba(0,0,0,0.06); 
            border: 1px solid rgba(255,255,255,1);
            cursor: pointer; 
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); 
            text-decoration: none; 
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        
        .card-menu::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 5px;
            background: linear-gradient(to bottom, #0d9488, #14b8a6);
            transition: width 0.4s ease;
        }
        .card-menu:nth-child(2)::before {
            background: linear-gradient(to bottom, #10b981, #34d399);
        }
        
        .card-menu:hover { 
            transform: translateY(-12px); 
            box-shadow: 0 30px 60px rgba(13, 148, 136, 0.12); 
        }
        .card-menu:hover::before { width: 10px; }

        .card-header { display: flex; align-items: center; gap: 22px; margin-bottom: 25px; }
        
        .card-menu img { 
            width: 65px; height: 65px; object-fit: contain; background: #f1f5f9; padding: 14px;
            border-radius: 18px; box-shadow: 0 8px 16px rgba(0,0,0,0.04);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-menu:hover img {
            transform: scale(1.1) rotate(-8deg); background: #e0f2fe; box-shadow: 0 12px 20px rgba(14, 165, 233, 0.15);
        }
        
        .card-menu h3 { color: #0f172a; margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -0.5px; }
        .card-menu p { color: #475569; font-size: 15px; margin: 0 0 25px 0; line-height: 1.8; flex: 1; }

        .card-arrow { color: #0d9488; font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 8px; transition: gap 0.3s ease; }
        .card-menu:nth-child(2) .card-arrow { color: #10b981; }
        .card-menu:hover .card-arrow { gap: 18px; } 

        /* --- GALERI FOTO KAPAL (DENGAN ANIMASI BERGERAK) --- */
        .gallery-container {
            max-width: 1100px;
            margin: 0 auto 80px auto;
            padding: 0 20px;
        }
        
        .gallery-title { text-align: center; margin-bottom: 45px; }
        .gallery-title h2 { color: #064e3b; font-size: 30px; font-weight: 800; margin: 0 0 12px 0; letter-spacing: -0.5px; }
        .gallery-title p { color: #64748b; font-size: 16px; margin: 0; }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }

        @keyframes floatGallery {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .gallery-item {
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.06);
            border: 5px solid #ffffff; 
            aspect-ratio: 4/3;
            position: relative;
            animation: floatGallery 6s ease-in-out infinite;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .gallery-item:nth-child(1) { animation-delay: 0s; }
        .gallery-item:nth-child(2) { animation-delay: 1.5s; }
        .gallery-item:nth-child(3) { animation-delay: 3s; }
        .gallery-item:nth-child(4) { animation-delay: 4.5s; }
        
        .gallery-item::after {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.4) 0%, transparent 50%);
            opacity: 0; transition: opacity 0.4s ease;
        }

        .gallery-item:hover {
            animation-play-state: paused;
            transform: translateY(-15px) scale(1.03) !important;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            border-color: #a7f3d0;
            z-index: 2;
        }
        .gallery-item:hover::after { opacity: 1; }

        .gallery-item img {
            width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gallery-item:hover img { transform: scale(1.15); }

        /* --- Footer Minimalis --- */
        .footer-minimal {
            text-align: center; padding: 30px 20px; color: #94a3b8; font-size: 14px; border-top: 1px solid rgba(0,0,0,0.05);
        }

        /* --- RESPONSIVE MOBILE --- */
        @media (max-width: 900px) {
            .hero { padding: 50px 20px 100px 20px; }
            .hero-container { flex-direction: column; text-align: center; gap: 30px; }
            .hero-content { order: 1; }
            .wave-title { font-size: 38px; }
            .wave-subtitle { font-size: 15px; padding: 0 10px; }
            
            .photo-frame-wrapper { order: 2; display: flex; gap: 40px; justify-content: center; }
            .photo-frame { width: 140px; height: 140px; } 
            
            .container { margin-top: -40px; padding-bottom: 40px; }
            .card-menu { padding: 35px 25px; }
            .gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
        }
        @media (max-width: 500px) {
            .gallery-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- Layer Atas: Gradien Hijau Lurus (Horizontal) dengan Glow -->
    <div class="hero">
        <div class="hero-container">
            
            <!-- Tempat Foto Kiri (Logo BKK) - Diperbesar -->
            <div class="photo-frame hide-mobile">
                <img src="<?= BASE_URL ?>/assets/img/logo_bkk.webp" alt="Foto BKK">
            </div>

            <!-- Konten Teks Judul di Tengah dengan Efek Gelombang (Wave) -->
            <div class="hero-content">
                <h1 class="wave-title">
                    <span style="--i:1;">S</span>
                    <span style="--i:2;">I</span>
                    <span style="--i:3;">L</span>
                    <span style="--i:4;">A</span>
                    <span style="--i:5;">N</span>
                    <span style="--i:6;">G</span>
                    <span style="--i:7;">K</span>
                    <span style="--i:8;">A</span>
                    <span style="--i:9;">R</span>
                </h1>
                <p class="wave-subtitle">Sistem Informasi Pemeriksaan Alat Angkut dan Dokumen Kekarantinaan <br>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
                <a href="<?= BASE_URL ?>/login" class="btn-login">
                    Login Ke Sistem
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                </a>
            </div>

            <!-- Tempat Foto Kanan (Logo Karantina) - Diperbesar -->
            <div class="photo-frame hide-mobile">
                <img src="<?= BASE_URL ?>/assets/img/logo_karantina.webp" alt="Foto Karantina">
            </div>
            
            <!-- Khusus Tampilan Mobile -->
            <div class="photo-frame-wrapper" style="display: none;">
                <div class="photo-frame"><img src="<?= BASE_URL ?>/assets/img/logo_bkk.webp" alt="Foto BKK"></div>
                <div class="photo-frame"><img src="<?= BASE_URL ?>/assets/img/logo_karantina.webp" alt="Foto Karantina"></div>
            </div>

        </div>
    </div>

    <!-- Layer Bawah: Area Latar Putih (Untuk Kartu Modul) OVERLAPPING -->
    <div class="container">
        <div class="grid-cards">
            <!-- Kartu SOP -->
            <a href="<?= BASE_URL ?>/public-documents?jenis=SOP" class="card-menu">
                <div class="card-header">
                    <img src="<?= BASE_URL ?>/assets/img/logo_sop.webp" alt="Logo SOP">
                    <h3>Standar Operasional</h3>
                </div>
                <p>Akses arsip publik untuk melihat dan mengunduh rincian dokumen SOP pelayanan kekarantinaan kesehatan.</p>
                <div class="card-arrow">Buka Dokumen <span>&rarr;</span></div>
            </a>

            <!-- Kartu Surat Tugas -->
            <a href="<?= BASE_URL ?>/public-documents?jenis=<?= urlencode('Format Surat Tugas') ?>" class="card-menu">
                <div class="card-header">
                    <img src="<?= BASE_URL ?>/assets/img/logo_surattugas.webp" alt="Logo Surat Tugas">
                    <h3>Format Surat Tugas</h3>
                </div>
                <p>Akses arsip publik untuk melihat dan mengunduh template resmi pendukung operasional lapangan.</p>
                <div class="card-arrow">Buka Dokumen <span>&rarr;</span></div>
            </a>
        </div>
    </div>

    <!-- Layer Bawah: Area Galeri Foto Kapal (DENGAN ANIMASI) -->
    <div class="gallery-container">
        <div class="gallery-title">
            <h2>Galeri Pemeriksaan</h2>
            <p>Dokumentasi pengawasan dan operasional kekarantinaan kapal</p>
        </div>
        
        <div class="gallery-grid">
            <!-- Foto 1 -->
            <div class="gallery-item">
                <img src="<?= BASE_URL ?>/assets/img/kapal_muka.webp" alt="Foto Kapal 1">
            </div>
            
            <!-- Foto 2 -->
            <div class="gallery-item">
                <img src="<?= BASE_URL ?>/assets/img/kapal_bawahmuka.webp" alt="Foto Kapal 2">
            </div>
            
            <!-- Foto 3 -->
            <div class="gallery-item">
                <img src="<?= BASE_URL ?>/assets/img/kapal3.webp" alt="Foto Kapal 3">
            </div>
            
            <!-- Foto 4 -->
            <div class="gallery-item">
                <img src="<?= BASE_URL ?>/assets/img/kapal4.webp" alt="Foto Kapal 4">
            </div>
        </div>
    </div>
    
    <div class="footer-minimal">
        &copy; <?= date('Y'); ?> SILANGKAR - Di Buat Oleh Timker 2 - BKK Kelas 1 Banjarmasin<br>Code By  : Muhammad  Zailani
    </div>

    <script>
        // Mengatur tampilan foto untuk responsif HP
        function checkMobile() {
            const wrappers = document.querySelectorAll('.hide-mobile');
            const mobileWrapper = document.querySelector('.photo-frame-wrapper');
            if (window.innerWidth <= 900) {
                wrappers.forEach(el => el.style.display = 'none');
                mobileWrapper.style.display = 'flex';
            } else {
                wrappers.forEach(el => el.style.display = 'flex');
                mobileWrapper.style.display = 'none';
            }
        }
        window.addEventListener('resize', checkMobile);
        checkMobile();
    </script>
</body>
</html>